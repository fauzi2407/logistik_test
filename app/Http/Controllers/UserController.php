<?php

namespace App\Http\Controllers;

use App\Models\Courier;
use App\Models\User;
use App\Support\TableExporter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        // Enforce Admin Access
        if (Auth::user()->role !== 'admin') {
            abort(403, 'Akses khusus Administrator.');
        }

        $search = $request->input('search');
        $role = $request->input('role');
        $perPage = TableExporter::perPage($request, 15);

        $query = User::query()
            ->when($search, function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->when($role, function ($q) use ($role) {
                $q->where('role', $role);
            })
            ->orderBy('name');

        if ($request->filled('export')) {
            $exportItems = (clone $query)->get();
            $roleLabels = [
                'admin' => 'Administrator',
                'staff' => 'Staf Operasional',
                'courier' => 'Kurir / Driver',
                'customer' => 'Customer',
            ];
            $rows = [];
            foreach ($exportItems as $i => $u) {
                $rows[] = [
                    $i + 1,
                    '#' . $u->id,
                    $u->name,
                    $u->email,
                    $u->phone ?? '-',
                    $roleLabels[$u->role] ?? ucfirst((string) $u->role),
                    $u->created_at ? $u->created_at->format('d/m/Y H:i') : '-',
                ];
            }

            if ($export = TableExporter::handle(
                $request->input('export'),
                'Manajemen Pengguna Aplikasi',
                ['No', 'ID', 'Nama Lengkap', 'Email', 'No. HP / WA', 'Peran (Role)', 'Tanggal Dibuat'],
                $rows,
                'manajemen_pengguna',
                ['Pencarian' => $search, 'Peran' => $role ? ($roleLabels[$role] ?? $role) : '']
            )) {
                return $export;
            }
        }

        $users = $query->paginate($perPage)->withQueryString();

        return view('users.index', compact('users', 'search', 'role'));
    }

    public function store(Request $request)
    {
        if (Auth::user()->role !== 'admin') {
            abort(403, 'Akses khusus Administrator.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email',
            'phone' => 'required|string|max:30',
            'role' => 'required|in:admin,staff,courier,customer',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => strtolower(trim($validated['email'])),
            'phone' => $validated['phone'],
            'role' => $validated['role'],
            'password' => Hash::make($validated['password']),
        ]);

        if ($user->role === 'courier') {
            $courier = Courier::resolveForUser($user);
            if ($courier) {
                $courier->update([
                    'name' => $user->name,
                    'phone' => $user->phone,
                ]);
            }
        }

        return redirect()->route('users.index')->with('success', 'Pengguna baru berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        if (Auth::user()->role !== 'admin') {
            abort(403, 'Akses khusus Administrator.');
        }

        $user = User::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'phone' => 'required|string|max:30',
            'role' => 'required|in:admin,staff,courier,customer',
            'password' => 'nullable|string|min:6|confirmed',
        ]);

        $data = [
            'name' => $validated['name'],
            'email' => strtolower(trim($validated['email'])),
            'phone' => $validated['phone'],
            'role' => $validated['role'],
        ];

        if (!empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);

        if ($user->role === 'courier') {
            $courier = Courier::resolveForUser($user);
            if ($courier) {
                $courier->update([
                    'name' => $user->name,
                    'phone' => $user->phone,
                ]);
            }
        }

        return redirect()->route('users.index')->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function destroy($id)
    {
        if (Auth::user()->role !== 'admin') {
            abort(403, 'Akses khusus Administrator.');
        }

        $user = User::findOrFail($id);

        // Prevent self-deletion
        if (Auth::id() === $user->id) {
            return redirect()->route('users.index')->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $user->delete();

        return redirect()->route('users.index')->with('success', 'Pengguna berhasil dihapus.');
    }
}
