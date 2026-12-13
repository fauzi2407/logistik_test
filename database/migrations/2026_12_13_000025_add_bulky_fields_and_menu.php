<?php

use App\Models\Menu;
use App\Models\Role;
use App\Models\RoleMenuPermission;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            if (!Schema::hasColumn('shipments', 'is_bulky')) {
                $table->boolean('is_bulky')->default(false)->index()->after('service_type');
            }
            if (!Schema::hasColumn('shipments', 'item_description')) {
                $table->string('item_description')->nullable()->after('is_bulky');
            }
            if (!Schema::hasColumn('shipments', 'qty_koli')) {
                $table->unsignedInteger('qty_koli')->default(1)->after('item_description');
            }
            if (!Schema::hasColumn('shipments', 'length_cm')) {
                $table->decimal('length_cm', 10, 2)->nullable()->after('dimensions');
            }
            if (!Schema::hasColumn('shipments', 'width_cm')) {
                $table->decimal('width_cm', 10, 2)->nullable()->after('length_cm');
            }
            if (!Schema::hasColumn('shipments', 'height_cm')) {
                $table->decimal('height_cm', 10, 2)->nullable()->after('width_cm');
            }
            if (!Schema::hasColumn('shipments', 'volume_cbm')) {
                $table->decimal('volume_cbm', 10, 4)->nullable()->after('height_cm');
            }
            if (!Schema::hasColumn('shipments', 'volumetric_weight_kg')) {
                $table->decimal('volumetric_weight_kg', 10, 2)->nullable()->after('volume_cbm');
            }
            if (!Schema::hasColumn('shipments', 'negotiated_price')) {
                $table->decimal('negotiated_price', 14, 2)->nullable()->after('declared_value');
            }
            if (!Schema::hasColumn('shipments', 'extra_fee')) {
                $table->decimal('extra_fee', 14, 2)->default(0)->after('negotiated_price');
            }
            if (!Schema::hasColumn('shipments', 'negotiation_notes')) {
                $table->text('negotiation_notes')->nullable()->after('extra_fee');
            }
        });

        // Register Pengiriman Bulky menu & role permissions
        if (Schema::hasTable('menus') && Schema::hasTable('roles') && Schema::hasTable('role_menu_permissions')) {
            $menu = Menu::firstOrCreate(
                ['route' => 'bulky-shipments.index'],
                [
                    'title' => 'Pengiriman Bulky (Nego)',
                    'route' => 'bulky-shipments.index',
                    'icon' => 'fa-solid fa-boxes-packing',
                    'sort_order' => 6,
                    'is_active' => true,
                ]
            );

            $adminRole = Role::where('slug', 'admin')->first();
            $staffRole = Role::where('slug', 'staff')->first();

            if ($adminRole) {
                RoleMenuPermission::firstOrCreate(
                    ['role_id' => $adminRole->id, 'menu_id' => $menu->id],
                    [
                        'can_view' => true,
                        'can_create' => true,
                        'can_edit' => true,
                        'can_delete' => true,
                        'can_view_salary' => true,
                        'can_edit_salary' => true,
                    ]
                );
            }

            if ($staffRole) {
                RoleMenuPermission::firstOrCreate(
                    ['role_id' => $staffRole->id, 'menu_id' => $menu->id],
                    [
                        'can_view' => true,
                        'can_create' => true,
                        'can_edit' => true,
                        'can_delete' => false,
                        'can_view_salary' => false,
                        'can_edit_salary' => false,
                    ]
                );
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('menus')) {
            $menu = Menu::where('route', 'bulky-shipments.index')->first();
            if ($menu) {
                RoleMenuPermission::where('menu_id', $menu->id)->delete();
                $menu->delete();
            }
        }

        Schema::table('shipments', function (Blueprint $table) {
            $columns = [
                'is_bulky',
                'item_description',
                'qty_koli',
                'length_cm',
                'width_cm',
                'height_cm',
                'volume_cbm',
                'volumetric_weight_kg',
                'negotiated_price',
                'extra_fee',
                'negotiation_notes',
            ];

            $existing = array_filter($columns, fn($col) => Schema::hasColumn('shipments', $col));
            if (!empty($existing)) {
                $table->dropColumn($existing);
            }
        });
    }
};
