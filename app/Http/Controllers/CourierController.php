<?php

namespace App\Http\Controllers;

use App\Models\BranchHub;
use App\Models\Courier;
use App\Models\User;
use App\Models\Vehicle;
use App\Support\TableExporter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class CourierController extends Controller
{
    public function index(Request $request)
    {
        // Auto-link any unlinked couriers whose phone or name matches an unlinked courier user account
        foreach (Courier::whereNull('user_id')->get() as $unlinked) {
            Courier::resolveUserForCourier($unlinked);
        }

        $search = $request->input('search');
        $status = $request->input('status');
        $branchHubId = $request->input('branch_hub_id');
        $perPage = TableExporter::perPage($request, 15);

        $query = Courier::with(['branchHub', 'vehicle', 'user'])
            ->when($search, function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('courier_code', 'like', "%{$search}%")
                        ->orWhere('ktp_number', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhereHas('user', function ($uq) use ($search) {
                            $uq->where('email', 'like', "%{$search}%");
                        });
                });
            })
            ->when($status, function ($q) use ($status) {
                $q->where('status', $status);
            })
            ->when($branchHubId, function ($q) use ($branchHubId) {
                $q->where('branch_hub_id', $branchHubId);
            })
            ->latest();

        if ($request->filled('export')) {
            $exportItems = (clone $query)->get();
            $canViewSalary = Auth::user() && Auth::user()->hasPermission('couriers.index', 'view_salary');
            $selectedHub = $branchHubId ? BranchHub::find($branchHubId) : null;
            $rows = [];
            foreach ($exportItems as $i => $cr) {
                $regionParts = array_filter([$cr->subdistrict, $cr->district, $cr->city, $cr->province]);
                $fullAddress = trim(($cr->address ? $cr->address . ' ' : '') . (!empty($regionParts) ? implode(', ', $regionParts) : '') . ($cr->postal_code ? ' (' . $cr->postal_code . ')' : ''));
                $rows[] = [
                    $i + 1,
                    $cr->courier_code,
                    $cr->name,
                    $cr->user ? $cr->user->email : 'Belum terhubung',
                    $cr->phone,
                    $cr->emergency_phone ?? '-',
                    $cr->ktp_number ?? '-',
                    $cr->license_number ?? '-',
                    $cr->birth_date ? \Carbon\Carbon::parse($cr->birth_date)->format('d/m/Y') : '-',
                    $fullAddress ?: '-',
                    $cr->vehicle ? $cr->vehicle->plate_number . ' (' . $cr->vehicle->vehicle_type . ')' : 'Tanpa Armada',
                    $cr->branchHub ? $cr->branchHub->name : 'Tanpa Hub',
                    $canViewSalary ? 'Rp ' . number_format((float) ($cr->basic_salary ?? 0), 0, ',', '.') : 'Rahasia',
                    $canViewSalary ? 'Rp ' . number_format((float) ($cr->commission_per_delivery ?? 0), 0, ',', '.') : 'Rahasia',
                    strtoupper(str_replace('_', ' ', (string) $cr->status)),
                ];
            }

            if ($export = TableExporter::handle(
                $request->input('export'),
                'Master Data Kurir / Driver',
                ['No', 'Kode Kurir', 'Nama Kurir', 'Akun Login', 'No. HP', 'Kontak Darurat', 'NIK KTP', 'No. SIM', 'Tgl Lahir', 'Alamat', 'Armada', 'Hub Cabang', 'Gaji Pokok', 'Komisi/Paket', 'Status'],
                $rows,
                'master_kurir',
                [
                    'Pencarian' => $search,
                    'Status' => $status ? strtoupper(str_replace('_', ' ', $status)) : '',
                    'Hub Cabang' => $selectedHub ? $selectedHub->name : '',
                ]
            )) {
                return $export;
            }
        }

        $couriers = $query->paginate($perPage)->withQueryString();

        $hubs = BranchHub::orderBy('name')->get();
        $vehicles = Vehicle::where('status', '!=', 'maintenance')->orderBy('plate_number')->get();
        $courierUsers = User::where('role', 'courier')->orderBy('name')->get();
        $linkedUserIds = Courier::whereNotNull('user_id')->pluck('user_id')->all();

        return view('couriers.index', compact('couriers', 'hubs', 'vehicles', 'courierUsers', 'linkedUserIds', 'search', 'status', 'branchHubId'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id' => ['nullable', 'exists:users,id', Rule::unique('couriers', 'user_id')],
            'login_email' => 'nullable|email|max:255|unique:users,email',
            'login_password' => 'nullable|string|min:6|required_with:login_email',
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:30',
            'ktp_number' => 'nullable|string|max:50',
            'birth_date' => 'nullable|date',
            'province' => 'nullable|string|max:100',
            'city' => 'nullable|string|max:100',
            'district' => 'nullable|string|max:100',
            'subdistrict' => 'nullable|string|max:100',
            'postal_code' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'emergency_phone' => 'nullable|string|max:30',
            'basic_salary' => 'nullable|numeric|min:0',
            'commission_per_delivery' => 'required|numeric|min:0',
            'license_number' => 'nullable|string|max:50',
            'vehicle_id' => 'nullable|exists:vehicles,id',
            'branch_hub_id' => 'nullable|exists:branch_hubs,id',
            'status' => 'required|in:available,on_duty,off',
            'ktp_photo' => 'nullable|image|max:5120',
            'ijazah_photo' => 'nullable|image|max:5120',
            'latest_photo' => 'nullable|image|max:5120',
            'vehicle_photo' => 'nullable|image|max:5120',
            'stnk_photo' => 'nullable|image|max:5120',
            'sim_photo' => 'nullable|image|max:5120',
        ]);

        $courierCode = 'KUR-' . str_pad(Courier::count() + 1, 3, '0', STR_PAD_LEFT);

        $userId = $validated['user_id'] ?? null;
        if (!$userId && !empty($validated['login_email'])) {
            $newUser = User::create([
                'name' => $validated['name'],
                'email' => strtolower(trim($validated['login_email'])),
                'phone' => $validated['phone'],
                'role' => 'courier',
                'password' => Hash::make($validated['login_password']),
            ]);
            $userId = $newUser->id;
        }

        $photoData = [];
        $photoFields = ['ktp_photo', 'ijazah_photo', 'latest_photo', 'vehicle_photo', 'stnk_photo', 'sim_photo'];
        foreach ($photoFields as $field) {
            if ($request->hasFile($field)) {
                $photoData[$field] = $request->file($field)->store('courier_documents', 'public');
            }
        }

        $courier = Courier::create(array_merge([
            'user_id' => $userId,
            'courier_code' => $courierCode,
            'name' => $validated['name'],
            'phone' => $validated['phone'],
            'ktp_number' => $validated['ktp_number'] ?? null,
            'birth_date' => $validated['birth_date'] ?? null,
            'province' => $validated['province'] ?? null,
            'city' => $validated['city'] ?? null,
            'district' => $validated['district'] ?? null,
            'subdistrict' => $validated['subdistrict'] ?? null,
            'postal_code' => $validated['postal_code'] ?? null,
            'address' => $validated['address'] ?? null,
            'emergency_phone' => $validated['emergency_phone'] ?? null,
            'basic_salary' => $validated['basic_salary'] ?? 0,
            'commission_per_delivery' => $validated['commission_per_delivery'],
            'license_number' => $validated['license_number'] ?? null,
            'vehicle_id' => $validated['vehicle_id'] ?? null,
            'branch_hub_id' => $validated['branch_hub_id'] ?? null,
            'status' => $validated['status'],
        ], $photoData));

        if (!$courier->user_id) {
            Courier::resolveUserForCourier($courier);
        }

        // Samakan nomor HP & nama di akun login user dengan data kurir
        if ($courier->user_id) {
            User::where('id', $courier->user_id)->update([
                'name' => $courier->name,
                'phone' => $courier->phone,
            ]);
        }

        return redirect()->route('couriers.index')->with('success', 'Data Kurir baru berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $courier = Courier::findOrFail($id);

        $validated = $request->validate([
            'user_id' => ['nullable', 'exists:users,id', Rule::unique('couriers', 'user_id')->ignore($courier->id)],
            'login_email' => 'nullable|email|max:255|unique:users,email',
            'login_password' => 'nullable|string|min:6|required_with:login_email',
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:30',
            'ktp_number' => 'nullable|string|max:50',
            'birth_date' => 'nullable|date',
            'province' => 'nullable|string|max:100',
            'city' => 'nullable|string|max:100',
            'district' => 'nullable|string|max:100',
            'subdistrict' => 'nullable|string|max:100',
            'postal_code' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'emergency_phone' => 'nullable|string|max:30',
            'basic_salary' => 'nullable|numeric|min:0',
            'commission_per_delivery' => 'required|numeric|min:0',
            'license_number' => 'nullable|string|max:50',
            'vehicle_id' => 'nullable|exists:vehicles,id',
            'branch_hub_id' => 'nullable|exists:branch_hubs,id',
            'status' => 'required|in:available,on_duty,off',
            'ktp_photo' => 'nullable|image|max:5120',
            'ijazah_photo' => 'nullable|image|max:5120',
            'latest_photo' => 'nullable|image|max:5120',
            'vehicle_photo' => 'nullable|image|max:5120',
            'stnk_photo' => 'nullable|image|max:5120',
            'sim_photo' => 'nullable|image|max:5120',
        ]);

        $userId = array_key_exists('user_id', $validated) ? $validated['user_id'] : $courier->user_id;
        if (!$userId && !empty($validated['login_email'])) {
            $newUser = User::create([
                'name' => $validated['name'],
                'email' => strtolower(trim($validated['login_email'])),
                'phone' => $validated['phone'],
                'role' => 'courier',
                'password' => Hash::make($validated['login_password']),
            ]);
            $userId = $newUser->id;
        }

        $photoData = [];
        $photoFields = ['ktp_photo', 'ijazah_photo', 'latest_photo', 'vehicle_photo', 'stnk_photo', 'sim_photo'];
        foreach ($photoFields as $field) {
            if ($request->hasFile($field)) {
                if ($courier->$field && Storage::disk('public')->exists($courier->$field)) {
                    Storage::disk('public')->delete($courier->$field);
                }
                $photoData[$field] = $request->file($field)->store('courier_documents', 'public');
            }
        }

        $courier->update(array_merge([
            'user_id' => $userId,
            'name' => $validated['name'],
            'phone' => $validated['phone'],
            'ktp_number' => $validated['ktp_number'] ?? null,
            'birth_date' => $validated['birth_date'] ?? null,
            'province' => $validated['province'] ?? null,
            'city' => $validated['city'] ?? null,
            'district' => $validated['district'] ?? null,
            'subdistrict' => $validated['subdistrict'] ?? null,
            'postal_code' => $validated['postal_code'] ?? null,
            'address' => $validated['address'] ?? null,
            'emergency_phone' => $validated['emergency_phone'] ?? null,
            'basic_salary' => $validated['basic_salary'] ?? 0,
            'commission_per_delivery' => $validated['commission_per_delivery'],
            'license_number' => $validated['license_number'] ?? null,
            'vehicle_id' => $validated['vehicle_id'] ?? null,
            'branch_hub_id' => $validated['branch_hub_id'] ?? null,
            'status' => $validated['status'],
        ], $photoData));

        // Samakan nomor HP & nama di akun login user dengan data kurir
        if ($courier->user_id) {
            User::where('id', $courier->user_id)->update([
                'name' => $courier->name,
                'phone' => $courier->phone,
            ]);
        }

        return redirect()->route('couriers.index')->with('success', 'Data Kurir berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $courier = Courier::findOrFail($id);
        $courier->delete();

        return redirect()->route('couriers.index')->with('success', 'Data Kurir berhasil dihapus.');
    }
}
