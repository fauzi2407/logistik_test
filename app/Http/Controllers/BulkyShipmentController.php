<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\BranchHub;
use App\Models\Courier;
use App\Models\Customer;
use App\Models\Shipment;
use App\Models\ShipmentTrackingLog;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BulkyShipmentController extends Controller
{
    private function getLoggedInCustomer()
    {
        $user = Auth::user();
        if ($user && $user->role === 'customer') {
            return Customer::where('email', $user->email)->orWhere('user_id', $user->id)->first();
        }
        return null;
    }

    private function generateTrackingNumber(): string
    {
        $prefix = 'BLK-' . date('Ymd') . '-';
        $latest = Shipment::where('tracking_number', 'like', $prefix . '%')
            ->orderBy('id', 'desc')
            ->value('tracking_number');

        $nextSeq = 1;
        if ($latest) {
            $parts = explode('-', $latest);
            $lastNum = (int) end($parts);
            $nextSeq = $lastNum + 1;
        }

        do {
            $candidate = $prefix . str_pad($nextSeq, 4, '0', STR_PAD_LEFT);
            $exists = Shipment::where('tracking_number', $candidate)->exists();
            $nextSeq++;
        } while ($exists);

        return $candidate;
    }

    public function index(Request $request)
    {
        $search = $request->input('search');
        $status = $request->input('status');
        $paymentStatus = $request->input('payment_status');
        $courierId = $request->input('courier_id');

        $loggedInCustomer = $this->getLoggedInCustomer();
        $loggedInCourier = Auth::user() && Auth::user()->role === 'courier'
            ? Courier::resolveForUser(Auth::user())
            : null;

        $query = Shipment::bulky()
            ->with(['customer', 'courier', 'vehicle', 'originHub', 'destinationHub', 'latestLog'])
            ->when($loggedInCustomer, fn($q) => $q->where('customer_id', $loggedInCustomer->id))
            ->when($loggedInCourier, fn($q) => $q->where('courier_id', $loggedInCourier->id))
            ->when($search, function ($q, $search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('tracking_number', 'like', "%{$search}%")
                        ->orWhere('item_description', 'like', "%{$search}%")
                        ->orWhere('sender_name', 'like', "%{$search}%")
                        ->orWhere('recipient_name', 'like', "%{$search}%")
                        ->orWhere('recipient_city', 'like', "%{$search}%")
                        ->orWhere('negotiation_notes', 'like', "%{$search}%");
                });
            })
            ->when($status, fn($q) => $q->where('status', $status))
            ->when($paymentStatus, fn($q) => $q->where('payment_status', $paymentStatus))
            ->when($courierId, fn($q) => $q->where('courier_id', $courierId));

        $baseStatsQuery = Shipment::bulky()
            ->when($loggedInCustomer, fn($q) => $q->where('customer_id', $loggedInCustomer->id))
            ->when($loggedInCourier, fn($q) => $q->where('courier_id', $loggedInCourier->id));

        $statTotal = (clone $baseStatsQuery)->count();
        $statInTransit = (clone $baseStatsQuery)->whereIn('status', ['pending', 'picked_up', 'in_sorting_hub', 'in_transit', 'out_for_delivery'])->count();
        $statTotalWeight = (float) (clone $baseStatsQuery)->sum('weight_kg');
        $statTotalCbm = (float) (clone $baseStatsQuery)->sum('volume_cbm');
        $statTotalRevenue = (float) (clone $baseStatsQuery)->sum('total_amount');

        $shipments = $query->latest()->paginate(15)->withQueryString();
        $couriers = Courier::orderBy('name')->get();

        return view('bulky_shipments.index', compact(
            'shipments',
            'search',
            'status',
            'paymentStatus',
            'courierId',
            'couriers',
            'statTotal',
            'statInTransit',
            'statTotalWeight',
            'statTotalCbm',
            'statTotalRevenue',
            'loggedInCustomer',
            'loggedInCourier'
        ));
    }

    public function create()
    {
        $loggedInCustomer = $this->getLoggedInCustomer();
        $customers = $loggedInCustomer
            ? Customer::where('id', $loggedInCustomer->id)->get()
            : Customer::orderBy('name')->get();
        $hubs = BranchHub::orderBy('name')->get();
        $couriers = Courier::where('status', '!=', 'off')->orderBy('name')->get();
        $vehicles = Vehicle::where('status', '!=', 'maintenance')->orderBy('plate_number')->get();

        return view('bulky_shipments.create', compact('customers', 'hubs', 'couriers', 'vehicles'));
    }

    public function store(Request $request)
    {
        $loggedInCustomer = $this->getLoggedInCustomer();
        $isCustomer = Auth::user() && Auth::user()->role === 'customer';

        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'origin_hub_id' => 'required|exists:branch_hubs,id',
            'destination_hub_id' => 'required|exists:branch_hubs,id',
            'courier_id' => 'nullable|exists:couriers,id',
            'vehicle_id' => 'nullable|exists:vehicles,id',
            'sender_name' => 'required|string|max:255',
            'sender_phone' => 'required|string|max:30',
            'sender_province' => 'nullable|string|max:100',
            'sender_city' => 'required|string|max:100',
            'sender_district' => 'nullable|string|max:100',
            'sender_subdistrict' => 'nullable|string|max:100',
            'sender_postal_code' => 'nullable|string|max:20',
            'sender_address' => 'required|string',
            'recipient_name' => 'required|string|max:255',
            'recipient_phone' => 'required|string|max:30',
            'recipient_province' => 'nullable|string|max:100',
            'recipient_city' => 'required|string|max:100',
            'recipient_district' => 'nullable|string|max:100',
            'recipient_subdistrict' => 'nullable|string|max:100',
            'recipient_postal_code' => 'nullable|string|max:20',
            'recipient_address' => 'required|string',
            'item_description' => 'required|string|max:255',
            'qty_koli' => 'required|integer|min:1|max:99999',
            'weight_kg' => 'required|numeric|min:0.1',
            'length_cm' => 'required|numeric|min:1',
            'width_cm' => 'required|numeric|min:1',
            'height_cm' => 'required|numeric|min:1',
            'declared_value' => 'nullable|numeric|min:0',
            'negotiated_price' => 'required|numeric|min:0',
            'extra_fee' => 'nullable|numeric|min:0',
            'insurance_fee' => 'nullable|numeric|min:0',
            'negotiation_notes' => 'nullable|string',
            'payment_method' => 'required|string|in:Cash,Transfer,COD,TOP',
            'payment_status' => 'nullable|string|in:Pending,Paid',
        ]);

        if ($loggedInCustomer) {
            $validated['customer_id'] = $loggedInCustomer->id;
        }

        $customer = Customer::findOrFail($validated['customer_id']);

        $metrics = Shipment::calculateBulkyMetrics(
            (float) $validated['length_cm'],
            (float) $validated['width_cm'],
            (float) $validated['height_cm'],
            (int) $validated['qty_koli']
        );

        // Harga Nego: TIDAK mengikuti pricelist
        $negotiatedPrice = (float) $validated['negotiated_price'];
        $extraFee = (float) ($validated['extra_fee'] ?? 0);
        $insuranceFee = (float) ($validated['insurance_fee'] ?? 0);
        $shippingFee = $negotiatedPrice + $extraFee;
        $totalAmount = $shippingFee + $insuranceFee;

        $trackingNumber = $this->generateTrackingNumber();
        $paymentStatus = $isCustomer
            ? 'Pending'
            : ($validated['payment_status'] ?? ($validated['payment_method'] === 'Cash' ? 'Paid' : 'Pending'));

        $shipment = Shipment::create([
            'tracking_number' => $trackingNumber,
            'customer_id' => $customer->id,
            'courier_id' => $validated['courier_id'] ?? null,
            'vehicle_id' => $validated['vehicle_id'] ?? null,
            'origin_hub_id' => $validated['origin_hub_id'],
            'destination_hub_id' => $validated['destination_hub_id'],
            'current_hub_id' => $validated['origin_hub_id'],
            'sender_name' => $validated['sender_name'],
            'sender_phone' => $validated['sender_phone'],
            'sender_province' => $validated['sender_province'] ?? null,
            'sender_city' => $validated['sender_city'],
            'sender_district' => $validated['sender_district'] ?? null,
            'sender_subdistrict' => $validated['sender_subdistrict'] ?? null,
            'sender_postal_code' => $validated['sender_postal_code'] ?? null,
            'sender_address' => $validated['sender_address'],
            'recipient_name' => $validated['recipient_name'],
            'recipient_phone' => $validated['recipient_phone'],
            'recipient_province' => $validated['recipient_province'] ?? null,
            'recipient_city' => $validated['recipient_city'],
            'recipient_district' => $validated['recipient_district'] ?? null,
            'recipient_subdistrict' => $validated['recipient_subdistrict'] ?? null,
            'recipient_postal_code' => $validated['recipient_postal_code'] ?? null,
            'recipient_address' => $validated['recipient_address'],
            'service_type' => 'Bulky',
            'is_bulky' => true,
            'item_description' => $validated['item_description'],
            'qty_koli' => (int) $validated['qty_koli'],
            'weight_kg' => (float) $validated['weight_kg'],
            'dimensions' => $metrics['dimensions'],
            'length_cm' => (float) $validated['length_cm'],
            'width_cm' => (float) $validated['width_cm'],
            'height_cm' => (float) $validated['height_cm'],
            'volume_cbm' => $metrics['volume_cbm'],
            'volumetric_weight_kg' => $metrics['volumetric_weight_kg'],
            'declared_value' => (float) ($validated['declared_value'] ?? 0),
            'negotiated_price' => $negotiatedPrice,
            'extra_fee' => $extraFee,
            'negotiation_notes' => $validated['negotiation_notes'] ?? null,
            'shipping_fee' => $shippingFee,
            'insurance_fee' => $insuranceFee,
            'total_amount' => $totalAmount,
            'payment_method' => $validated['payment_method'],
            'payment_status' => $paymentStatus,
            'status' => 'picked_up',
        ]);

        ShipmentTrackingLog::create([
            'shipment_id' => $shipment->id,
            'status' => 'picked_up',
            'location' => $validated['sender_city'],
            'description' => "Pengiriman Bulky ({$validated['item_description']}, {$validated['qty_koli']} koli, {$validated['weight_kg']} kg, {$metrics['dimensions']}) diterbitkan dengan harga nego Rp " . number_format($totalAmount, 0, ',', '.') . '.',
            'updated_by_user_id' => Auth::id(),
        ]);

        AppNotification::sendToCustomer($customer, [
            'type' => 'shipment',
            'title' => 'Resi Pengiriman Bulky Diterbitkan',
            'message' => "Resi Bulky {$trackingNumber} ({$validated['item_description']}) berhasil dibuat dengan kesepakatan harga nego Rp " . number_format($totalAmount, 0, ',', '.') . '.',
            'icon' => 'fa-boxes-packing',
            'color' => 'amber',
            'url' => route('bulky-shipments.show', $shipment->id),
            'data' => ['shipment_id' => $shipment->id, 'tracking_number' => $trackingNumber],
        ]);

        return redirect()
            ->route('bulky-shipments.show', $shipment->id)
            ->with('success', "Pengiriman Bulky {$trackingNumber} berhasil diterbitkan! Harga Nego Total: Rp " . number_format($totalAmount, 0, ',', '.'));
    }

    public function show($id)
    {
        $shipment = Shipment::bulky()
            ->with(['customer', 'courier', 'vehicle', 'originHub', 'destinationHub', 'currentHub', 'trackingLogs.updatedBy'])
            ->findOrFail($id);

        $loggedInCustomer = $this->getLoggedInCustomer();
        if ($loggedInCustomer && $shipment->customer_id != $loggedInCustomer->id) {
            abort(403, 'Akses ditolak: Anda tidak dapat melihat pengiriman bulky milik customer lain.');
        }

        $hubs = BranchHub::orderBy('name')->get();
        $couriers = Courier::where('status', '!=', 'off')->orderBy('name')->get();

        return view('bulky_shipments.show', compact('shipment', 'hubs', 'couriers'));
    }

    public function edit($id)
    {
        $shipment = Shipment::bulky()
            ->with(['customer', 'courier', 'vehicle', 'originHub', 'destinationHub'])
            ->findOrFail($id);

        $loggedInCustomer = $this->getLoggedInCustomer();
        if ($loggedInCustomer && $shipment->customer_id != $loggedInCustomer->id) {
            abort(403, 'Akses ditolak: Anda tidak dapat mengedit pengiriman bulky milik customer lain.');
        }

        $customers = $loggedInCustomer
            ? Customer::where('id', $loggedInCustomer->id)->get()
            : Customer::orderBy('name')->get();
        $hubs = BranchHub::orderBy('name')->get();
        $couriers = Courier::where('status', '!=', 'off')->orderBy('name')->get();
        $vehicles = Vehicle::where('status', '!=', 'maintenance')->orderBy('plate_number')->get();

        return view('bulky_shipments.edit', compact('shipment', 'customers', 'hubs', 'couriers', 'vehicles'));
    }

    public function update(Request $request, $id)
    {
        $shipment = Shipment::bulky()->findOrFail($id);
        $loggedInCustomer = $this->getLoggedInCustomer();
        $isCustomer = Auth::user() && Auth::user()->role === 'customer';

        if ($loggedInCustomer && $shipment->customer_id != $loggedInCustomer->id) {
            abort(403, 'Akses ditolak: Anda tidak dapat mengubah pengiriman bulky milik customer lain.');
        }

        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'origin_hub_id' => 'required|exists:branch_hubs,id',
            'destination_hub_id' => 'required|exists:branch_hubs,id',
            'courier_id' => 'nullable|exists:couriers,id',
            'vehicle_id' => 'nullable|exists:vehicles,id',
            'sender_name' => 'required|string|max:255',
            'sender_phone' => 'required|string|max:30',
            'sender_province' => 'nullable|string|max:100',
            'sender_city' => 'required|string|max:100',
            'sender_district' => 'nullable|string|max:100',
            'sender_subdistrict' => 'nullable|string|max:100',
            'sender_postal_code' => 'nullable|string|max:20',
            'sender_address' => 'required|string',
            'recipient_name' => 'required|string|max:255',
            'recipient_phone' => 'required|string|max:30',
            'recipient_province' => 'nullable|string|max:100',
            'recipient_city' => 'required|string|max:100',
            'recipient_district' => 'nullable|string|max:100',
            'recipient_subdistrict' => 'nullable|string|max:100',
            'recipient_postal_code' => 'nullable|string|max:20',
            'recipient_address' => 'required|string',
            'item_description' => 'required|string|max:255',
            'qty_koli' => 'required|integer|min:1|max:99999',
            'weight_kg' => 'required|numeric|min:0.1',
            'length_cm' => 'required|numeric|min:1',
            'width_cm' => 'required|numeric|min:1',
            'height_cm' => 'required|numeric|min:1',
            'declared_value' => 'nullable|numeric|min:0',
            'negotiated_price' => 'required|numeric|min:0',
            'extra_fee' => 'nullable|numeric|min:0',
            'insurance_fee' => 'nullable|numeric|min:0',
            'negotiation_notes' => 'nullable|string',
            'payment_method' => 'required|string|in:Cash,Transfer,COD,TOP',
            'payment_status' => $isCustomer ? 'nullable|string|in:Pending,Paid' : 'required|string|in:Pending,Paid',
            'status' => $isCustomer ? 'nullable|string' : 'required|string',
        ]);

        if ($loggedInCustomer) {
            $validated['customer_id'] = $loggedInCustomer->id;
        }

        $metrics = Shipment::calculateBulkyMetrics(
            (float) $validated['length_cm'],
            (float) $validated['width_cm'],
            (float) $validated['height_cm'],
            (int) $validated['qty_koli']
        );

        $negotiatedPrice = (float) $validated['negotiated_price'];
        $extraFee = (float) ($validated['extra_fee'] ?? 0);
        $insuranceFee = (float) ($validated['insurance_fee'] ?? 0);
        $shippingFee = $negotiatedPrice + $extraFee;
        $totalAmount = $shippingFee + $insuranceFee;

        $paymentStatus = $isCustomer ? ($shipment->payment_status ?? 'Pending') : ($validated['payment_status'] ?? $shipment->payment_status);
        $status = $isCustomer ? ($shipment->status ?? 'picked_up') : ($validated['status'] ?? $shipment->status);

        $shipment->update([
            'customer_id' => $validated['customer_id'],
            'courier_id' => $validated['courier_id'] ?? null,
            'vehicle_id' => $validated['vehicle_id'] ?? null,
            'origin_hub_id' => $validated['origin_hub_id'],
            'destination_hub_id' => $validated['destination_hub_id'],
            'sender_name' => $validated['sender_name'],
            'sender_phone' => $validated['sender_phone'],
            'sender_province' => $validated['sender_province'] ?? null,
            'sender_city' => $validated['sender_city'],
            'sender_district' => $validated['sender_district'] ?? null,
            'sender_subdistrict' => $validated['sender_subdistrict'] ?? null,
            'sender_postal_code' => $validated['sender_postal_code'] ?? null,
            'sender_address' => $validated['sender_address'],
            'recipient_name' => $validated['recipient_name'],
            'recipient_phone' => $validated['recipient_phone'],
            'recipient_province' => $validated['recipient_province'] ?? null,
            'recipient_city' => $validated['recipient_city'],
            'recipient_district' => $validated['recipient_district'] ?? null,
            'recipient_subdistrict' => $validated['recipient_subdistrict'] ?? null,
            'recipient_postal_code' => $validated['recipient_postal_code'] ?? null,
            'recipient_address' => $validated['recipient_address'],
            'service_type' => 'Bulky',
            'is_bulky' => true,
            'item_description' => $validated['item_description'],
            'qty_koli' => (int) $validated['qty_koli'],
            'weight_kg' => (float) $validated['weight_kg'],
            'dimensions' => $metrics['dimensions'],
            'length_cm' => (float) $validated['length_cm'],
            'width_cm' => (float) $validated['width_cm'],
            'height_cm' => (float) $validated['height_cm'],
            'volume_cbm' => $metrics['volume_cbm'],
            'volumetric_weight_kg' => $metrics['volumetric_weight_kg'],
            'declared_value' => (float) ($validated['declared_value'] ?? 0),
            'negotiated_price' => $negotiatedPrice,
            'extra_fee' => $extraFee,
            'negotiation_notes' => $validated['negotiation_notes'] ?? null,
            'shipping_fee' => $shippingFee,
            'insurance_fee' => $insuranceFee,
            'total_amount' => $totalAmount,
            'payment_method' => $validated['payment_method'],
            'payment_status' => $paymentStatus,
            'status' => $status,
        ]);

        return redirect()
            ->route('bulky-shipments.show', $shipment->id)
            ->with('success', 'Data Pengiriman Bulky (Harga Nego) berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $shipment = Shipment::bulky()->findOrFail($id);
        $trackingNumber = $shipment->tracking_number;
        $shipment->trackingLogs()->delete();
        $shipment->delete();

        return redirect()
            ->route('bulky-shipments.index')
            ->with('success', "Data Pengiriman Bulky {$trackingNumber} berhasil dihapus.");
    }

    public function print($id)
    {
        $shipment = Shipment::bulky()
            ->with(['customer', 'courier', 'vehicle', 'originHub', 'destinationHub'])
            ->findOrFail($id);

        $loggedInCustomer = $this->getLoggedInCustomer();
        if ($loggedInCustomer && $shipment->customer_id != $loggedInCustomer->id) {
            abort(403, 'Akses ditolak: Anda tidak dapat mencetak dokumen bulky milik customer lain.');
        }

        return view('bulky_shipments.print', compact('shipment'));
    }
}
