<?php

use App\Models\Menu;
use App\Models\Role;
use App\Models\RoleMenuPermission;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('menus')) {
            $menu = Menu::firstOrCreate(
                ['route' => 'manual.index'],
                [
                    'title' => 'Buku Manual Penggunaan',
                    'route' => 'manual.index',
                    'icon' => 'fa-solid fa-book-open',
                    'sort_order' => 24,
                    'is_active' => true,
                ]
            );

            if (Schema::hasTable('roles') && Schema::hasTable('role_menu_permissions')) {
                $roles = Role::all();
                foreach ($roles as $role) {
                    RoleMenuPermission::firstOrCreate(
                        ['role_id' => $role->id, 'menu_id' => $menu->id],
                        [
                            'can_view' => true,
                            'can_create' => false,
                            'can_edit' => false,
                            'can_delete' => false,
                            'can_view_salary' => true,
                            'can_edit_salary' => false,
                        ]
                    );
                }
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('menus')) {
            $menu = Menu::where('route', 'manual.index')->first();
            if ($menu) {
                RoleMenuPermission::where('menu_id', $menu->id)->delete();
                $menu->delete();
            }
        }
    }
};

