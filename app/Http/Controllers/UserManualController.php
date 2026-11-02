<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\Role;
use App\Models\RoleMenuPermission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class UserManualController extends Controller
{
    public function index()
    {
        // Pastikan menu Buku Manual Penggunaan tercatat di tabel menus & role_menu_permissions
        try {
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
        } catch (\Throwable $e) {
            // Abaikan jika tabel belum dimigrasi
        }

        return view('manual.index');
    }
}

