<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\Role;
use App\Models\RoleMenuPermission;
use App\Support\TableExporter;
use Illuminate\Http\Request;

class MenuController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');
        $isActive = $request->input('is_active');
        $perPage = TableExporter::perPage($request, 15);

        $query = Menu::with('parent')
            ->when($search, function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('title', 'like', "%{$search}%")
                        ->orWhere('route', 'like', "%{$search}%")
                        ->orWhere('icon', 'like', "%{$search}%");
                });
            })
            ->when($isActive !== null && $isActive !== '', function ($q) use ($isActive) {
                $q->where('is_active', (bool) ((int) $isActive));
            })
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'asc');

        if ($request->filled('export')) {
            $exportItems = (clone $query)->get();
            $rows = [];
            foreach ($exportItems as $i => $m) {
                $rows[] = [
                    $i + 1,
                    '#' . $m->sort_order,
                    $m->title,
                    $m->route ?: '-',
                    $m->icon ?: '-',
                    $m->parent ? $m->parent->title : '-',
                    $m->is_active ? 'Aktif' : 'Non-Aktif',
                ];
            }

            if ($export = TableExporter::handle(
                $request->input('export'),
                'Manajemen Menu & Navigasi Aplikasi',
                ['No', 'Urutan', 'Judul Menu', 'Route Name', 'Icon', 'Parent Menu', 'Status'],
                $rows,
                'manajemen_menu',
                [
                    'Pencarian' => $search,
                    'Status' => $isActive === '1' ? 'Aktif' : ($isActive === '0' ? 'Non-Aktif' : ''),
                ]
            )) {
                return $export;
            }
        }

        $menus = $query->paginate($perPage)->withQueryString();
        $parentMenus = Menu::whereNull('parent_id')->orderBy('title')->get();
        $allParentMenus = $parentMenus;

        return view('menus.index', compact('menus', 'parentMenus', 'allParentMenus', 'search', 'isActive'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'route' => 'nullable|string|max:255',
            'icon' => 'nullable|string|max:100',
            'parent_id' => 'nullable|exists:menus,id',
            'sort_order' => 'required|integer|min:0',
            'is_active' => 'required|boolean',
        ]);

        $menu = Menu::create([
            'title' => $validated['title'],
            'route' => $validated['route'] ?? null,
            'icon' => $validated['icon'] ?: 'fa-solid fa-circle',
            'parent_id' => $validated['parent_id'] ?? null,
            'sort_order' => $validated['sort_order'],
            'is_active' => $validated['is_active'],
        ]);

        // Auto-assign permissions to existing roles
        $roles = Role::all();
        foreach ($roles as $role) {
            RoleMenuPermission::create([
                'role_id' => $role->id,
                'menu_id' => $menu->id,
                'can_view' => true,
                'can_create' => true,
                'can_edit' => true,
                'can_delete' => true,
            ]);
        }

        return redirect()->route('menus.index')->with('success', "Menu '{$menu->title}' berhasil ditambahkan.");
    }

    public function update(Request $request, $id)
    {
        $menu = Menu::findOrFail($id);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'route' => 'nullable|string|max:255',
            'icon' => 'nullable|string|max:100',
            'parent_id' => 'nullable|exists:menus,id',
            'sort_order' => 'required|integer|min:0',
            'is_active' => 'required|boolean',
        ]);

        $menu->update([
            'title' => $validated['title'],
            'route' => $validated['route'] ?? null,
            'icon' => $validated['icon'] ?: 'fa-solid fa-circle',
            'parent_id' => $validated['parent_id'] ?? null,
            'sort_order' => $validated['sort_order'],
            'is_active' => $validated['is_active'],
        ]);

        return redirect()->route('menus.index')->with('success', "Menu '{$menu->title}' berhasil diperbarui.");
    }

    public function destroy($id)
    {
        $menu = Menu::findOrFail($id);
        $menu->delete();

        return redirect()->route('menus.index')->with('success', "Menu '{$menu->title}' berhasil dihapus.");
    }
}
