<?php

namespace App\Http\Controllers;

use App\Models\Vendor;
use App\Support\TableExporter;
use Illuminate\Http\Request;

class VendorController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');
        $status = $request->input('status');
        $perPage = TableExporter::perPage($request, 15);

        $query = Vendor::query();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('vendor_code', 'like', "%{$search}%")
                  ->orWhere('contact_person', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($status) {
            $query->where('status', $status);
        }

        $query->orderBy('name');

        $exportFormat = $request->input('export');
        if ($exportFormat && in_array(strtolower(trim((string) $exportFormat)), ['excel', 'pdf'], true)) {
            $rows = [];
            foreach ((clone $query)->get() as $idx => $v) {
                $rows[] = [
                    $idx + 1,
                    $v->vendor_code ?? '-',
                    $v->name,
                    $v->contact_person ?: '-',
                    $v->phone ?: '-',
                    $v->email ?: '-',
                    $v->address ?: '-',
                    $v->bank_name ?: '-',
                    $v->bank_account_number ?: '-',
                    $v->status === 'active' ? 'AKTIF' : 'NON-AKTIF',
                ];
            }

            if ($export = TableExporter::handle(
                $exportFormat,
                'Master Data Vendor / Supplier',
                ['No', 'Kode Vendor', 'Nama Perusahaan / Supplier', 'Contact Person (PIC)', 'Telepon', 'Email', 'Alamat', 'Bank', 'No. Rekening', 'Status'],
                $rows,
                'daftar_vendor',
                [
                    'Pencarian' => $search,
                    'Status' => $status ? strtoupper($status) : null,
                ],
                'landscape'
            )) {
                return $export;
            }
        }

        $vendors = $query->paginate($perPage)->withQueryString();

        return view('vendors.index', compact('vendors', 'search', 'status'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'contact_person' => 'nullable|string|max:255',
            'bank_name' => 'nullable|string|max:100',
            'bank_account_number' => 'nullable|string|max:100',
            'status' => 'required|in:active,inactive',
        ]);

        $vendorCode = 'VND-' . str_pad(Vendor::count() + 1, 4, '0', STR_PAD_LEFT);
        $validated['vendor_code'] = $vendorCode;

        Vendor::create($validated);

        return redirect()->route('vendors.index')->with('success', "Vendor/Supplier {$validated['name']} ({$vendorCode}) berhasil ditambahkan.");
    }

    public function update(Request $request, $id)
    {
        $vendor = Vendor::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'contact_person' => 'nullable|string|max:255',
            'bank_name' => 'nullable|string|max:100',
            'bank_account_number' => 'nullable|string|max:100',
            'status' => 'required|in:active,inactive',
        ]);

        $vendor->update($validated);

        return redirect()->route('vendors.index')->with('success', "Data Vendor {$vendor->name} berhasil diperbarui.");
    }

    public function destroy($id)
    {
        $vendor = Vendor::findOrFail($id);
        
        if ($vendor->purchases()->exists()) {
            return redirect()->back()->with('error', "Vendor {$vendor->name} tidak dapat dihapus karena memiliki riwayat transaksi Purchase Order.");
        }

        $vendor->delete();
        return redirect()->route('vendors.index')->with('success', "Vendor {$vendor->name} berhasil dihapus.");
    }
}
