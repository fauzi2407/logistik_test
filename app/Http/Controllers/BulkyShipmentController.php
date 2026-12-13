<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\AppSetting;
use App\Models\BranchHub;
use App\Models\Courier;
use App\Models\Customer;
use App\Models\DeliveryOrder;
use App\Models\DeliveryOrderItem;
use App\Models\Invoice;
use App\Models\Shipment;
use App\Models\ShipmentTrackingLog;
use App\Models\Vehicle;
use App\Support\TableExporter;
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
            $nextSeq = ((int) end($parts)) + 1;
        }

        do {
            $candidate = $prefix . str_pad($nextSeq, 4, '0', STR_PAD_LEFT);
            $exists = Shipment::where('tracking_number', $candidate)->exists();
            $nextSeq++;
        } while ($exists);

        return $candidate;
    }

    private function generateDoNumber(): string
    {
        $prefix = 'DO-BLK-' . date('Ymd') . '-';
        $latest = DeliveryOrder::where('do_number', 'like', $prefix . '%')
            ->orderBy('id', 'desc')
            ->value('do_number');

        $nextSeq = 1;
        if ($latest) {
            $parts = explode('-', $latest);
            $nextSeq = ((int) end($parts)) + 1;
        }

        do {
            $candidate = $prefix . str_pad($nextSeq, 4, '0', STR_PAD_LEFT);
            $exists = DeliveryOrder::where('do_number', $candidate)->exists();
            $nextSeq++;
        } while ($exists);

        return $candidate;
    }

    private function generateInvoiceNumber(): string
    {
        $prefix = 'INV-' . date('Ym') . '-';
        $latest = Invoice::where('invoice_number', 'like', $prefix . '%')
            ->orderBy('id', 'desc')
            ->value('invoice_number');

        $nextSeq = 1;
        if ($latest) {
            $parts = explode('-', $latest);
            $nextSeq = ((int) end($parts)) + 1;
        }

        do {
            $candidate = $prefix . str_pad($nextSeq, 4, '0', STR_PAD_LEFT);
            $exists = Invoice::where('invoice_number', $candidate)->exists();
            $nextSeq++;
        } while ($exists);

        return $candidate;
    }

    private function createDeliveryOrderForBulky(Shipment $shipment, ?string $poRef = null, ?string $orderDate = null): DeliveryOrder
    {
        $doNumber = $this->generateDoNumber();
        $date = $orderDate ?: ($shipment->created_at ? $shipment->created_at->format('Y-m-d') : date('Y-m-d'));

        $doNotes = 'Pengiriman Bulky B2B (Harga Nego: Rp ' . number_format($shipment->total_amount, 0, ',', '.') . ')';
        if ($shipment->negotiation_notes) {
            $doNotes .= ' — ' . $shipment->negotiation_notes;
        }

        $do = DeliveryOrder::create([
            'do_number' => $doNumber,
            'customer_id' => $shipment->customer_id,
            'origin_hub_id' => $shipment->origin_hub_id,
            'order_date' => $date,
            'delivery_date' => $date,
            'sender_name' => $shipment->sender_name,
            'sender_phone' => $shipment->sender_phone,
            'sender_address' => $shipment->sender_address,
            'sender_city' => $shipment->sender_city,
            'recipient_name' => $shipment->recipient_name,
            'recipient_phone' => $shipment->recipient_phone,
            'recipient_address' => $shipment->recipient_address,
            'recipient_city' => $shipment->recipient_city,
            'status' => $shipment->payment_status === 'Paid' ? 'completed' : 'approved',
            'notes' => $doNotes,
        ]);

        DeliveryOrderItem::create([
            'delivery_order_id' => $do->id,
            'recipient_name' => $shipment->recipient_name,
            'recipient_phone' => $shipment->recipient_phone,
            'recipient_province' => $shipment->recipient_province,
            'recipient_city' => $shipment->recipient_city,
            'recipient_district' => $shipment->recipient_district,
            'recipient_subdistrict' => $shipment->recipient_subdistrict,
            'recipient_postal_code' => $shipment->recipient_postal_code,
            'recipient_address' => $shipment->recipient_address,
            'account_ref' => $poRef ?: $shipment->tracking_number,
            'tracking_number' => $shipment->tracking_number,
            'item_name' => $shipment->item_description ?: 'Barang Bulky',
            'qty' => (int) ($shipment->qty_koli ?: 1),
            'unit' => 'Koli',
            'weight_kg' => (float) $shipment->weight_kg,
        ]);

        $shipment->update(['delivery_order_id' => $do->id]);

        return $do;
    }

    private function createInvoiceForBulky(
        Shipment $shipment,
        DeliveryOrder $do,
        ?string $invoiceDate = null,
        ?string $dueDate = null,
        float $taxAmount = 0
    ): Invoice {
        $invNumber = $this->generateInvoiceNumber();
        $invDate = $invoiceDate ?: date('Y-m-d');
        $invDue = $dueDate ?: date('Y-m-d', strtotime($invDate . ' +14 days'));

        $subtotal = (float) $shipment->total_amount;
        $tax = max(0, $taxAmount);
        $grandTotal = $subtotal + $tax;

        $bankName = AppSetting::get('bank_name', 'Bank BCA');
        $bankNo = AppSetting::get('bank_account_number', '8877-6655-44');
        $bankHolder = AppSetting::get('bank_account_name', AppSetting::get('app_name', 'ANTARAN WARGA EKSPRESS'));

        $notes = "Tagihan Pengiriman Bulky B2B (Harga Nego) — {$shipment->item_description} ({$shipment->qty_koli} Koli, {$shipment->weight_kg} kg, {$shipment->dimensions}).";
        if ($shipment->negotiation_notes) {
            $notes .= " Catatan Nego: {$shipment->negotiation_notes}.";
        }
        $notes .= " Pembayaran transfer ke {$bankName} No. Rek: {$bankNo} a/n {$bankHolder}.";

        $isPaid = $shipment->payment_status === 'Paid';

        $invoice = Invoice::create([
            'invoice_number' => $invNumber,
            'customer_id' => $shipment->customer_id,
            'delivery_order_id' => $do->id,
            'invoice_date' => $invDate,
            'due_date' => $invDue,
            'subtotal' => $subtotal,
            'tax_amount' => $tax,
            'discount_amount' => 0,
            'total_amount' => $grandTotal,
            'status' => $isPaid ? 'paid' : 'unpaid',
            'payment_date' => $isPaid ? now() : null,
            'payment_method' => $shipment->payment_method,
            'notes' => $notes,
        ]);

        $customer = $shipment->customer ?: Customer::find($shipment->customer_id);
        if ($customer) {
            AppNotification::sendToCustomer($customer, [
                'type' => 'invoice',
                'title' => 'Invoice Bulky B2B Diterbitkan',
                'message' => "Invoice {$invNumber} untuk Pengiriman Bulky {$shipment->tracking_number} sebesar Rp " . number_format($grandTotal, 0, ',', '.') . ' telah diterbitkan.',
                'icon' => 'fa-file-invoice-dollar',
                'color' => 'amber',
                'url' => route('invoices.show', $invoice->id),
                'data' => ['invoice_id' => $invoice->id, 'invoice_number' => $invNumber],
            ]);
        }

        return $invoice;
    }

    public function index(Request $request)
    {
        $search = $request->input('search');
        $status = $request->input('status');
        $paymentStatus = $request->input('payment_status');
        $courierId = $request->input('courier_id');
        $perPage = TableExporter::perPage($request, 15);

        $loggedInCustomer = $this->getLoggedInCustomer();
        $loggedInCourier = Auth::user() && Auth::user()->role === 'courier'
            ? Courier::resolveForUser(Auth::user())
            : null;

        $query = Shipment::bulky()
            ->with(['customer', 'courier', 'vehicle', 'originHub', 'destinationHub', 'deliveryOrder.invoice', 'latestLog'])
            ->when($loggedInCustomer, fn($q) => $q->where('customer_id', $loggedInCustomer->id))
            ->when($loggedInCourier, fn($q) => $q->where('courier_id', $loggedInCourier->id))
            ->when($search, function ($q, $search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('tracking_number', 'like', "%{$search}%")
                        ->orWhere('item_description', 'like', "%{$search}%")
                        ->orWhere('sender_name', 'like', "%{$search}%")
                        ->orWhere('recipient_name', 'like', "%{$search}%")
                        ->orWhere('recipient_city', 'like', "%{$search}%")
                        ->orWhere('negotiation_notes', 'like', "%{$search}%")
                        ->orWhereHas('deliveryOrder', function ($doq) use ($search) {
                            $doq->where('do_number', 'like', "%{$search}%")
                                ->orWhereHas('invoice', fn($iq) => $iq->where('invoice_number', 'like', "%{$search}%"));
                        });
                });
            })
            ->when($status, fn($q) => $q->where('status', $status))
            ->when($paymentStatus, fn($q) => $q->where('payment_status', $paymentStatus))
            ->when($courierId, fn($q) => $q->where('courier_id', $courierId));

        $exportFormat = $request->input('export');
        if ($exportFormat && in_array(strtolower(trim((string) $exportFormat)), ['excel', 'pdf'], true)) {
            $rows = [];
            foreach ((clone $query)->latest()->get() as $idx => $s) {
                $courierVehicle = trim(implode(' / ', array_filter([
                    $s->courier ? $s->courier->name : null,
                    $s->vehicle ? $s->vehicle->plate_number : null,
                ]))) ?: '-';

                $rows[] = [
                    $idx + 1,
                    $s->tracking_number,
                    $s->deliveryOrder ? $s->deliveryOrder->do_number : '-',
                    ($s->deliveryOrder && $s->deliveryOrder->invoice) ? $s->deliveryOrder->invoice->invoice_number : '-',
                    $s->created_at ? $s->created_at->format('d/m/Y') : '-',
                    $s->item_description ?? 'Barang Bulky',
                    $s->sender_name . ' (' . $s->sender_city . ')',
                    $s->recipient_name . ' (' . $s->recipient_city . ')',
                    ($s->qty_koli ?? 1) . ' Koli',
                    number_format((float) $s->weight_kg, 1, ',', '.') . ' kg',
                    $s->dimensions ?? '-',
                    $s->volume_cbm ? number_format((float) $s->volume_cbm, 3, ',', '.') . ' m3' : '-',
                    'Rp ' . number_format((float) ($s->negotiated_price ?? $s->shipping_fee), 0, ',', '.'),
                    'Rp ' . number_format((float) $s->total_amount, 0, ',', '.'),
                    trim(($s->payment_method ?? '-') . ' / ' . ($s->payment_status ?? 'Pending')),
                    $courierVehicle,
                    strtoupper(str_replace('_', ' ', (string) $s->status)),
                ];
            }

            if ($export = TableExporter::handle(
                $exportFormat,
                'Daftar Pengiriman Bulky (Harga Nego)',
                ['No', 'No. Resi Bulky', 'No. SJ/DO', 'No. Invoice', 'Tanggal', 'Barang', 'Pengirim / Asal', 'Penerima / Tujuan', 'Koli', 'Berat', 'Dimensi', 'Volume', 'Harga Nego', 'Total Biaya', 'Pembayaran', 'Kurir / Armada', 'Status'],
                $rows,
                'pengiriman_bulky',
                [
                    'Pencarian' => $search,
                    'Status' => $status ? strtoupper(str_replace('_', ' ', $status)) : null,
                    'Pembayaran' => $paymentStatus,
                ],
                'landscape'
            )) {
                return $export;
            }
        }

        $baseStatsQuery = Shipment::bulky()
            ->when($loggedInCustomer, fn($q) => $q->where('customer_id', $loggedInCustomer->id))
            ->when($loggedInCourier, fn($q) => $q->where('courier_id', $loggedInCourier->id));

        $statTotal = (clone $baseStatsQuery)->count();
        $statInTransit = (clone $baseStatsQuery)->whereIn('status', ['pending', 'picked_up', 'in_sorting_hub', 'in_transit', 'out_for_delivery'])->count();
        $statTotalWeight = (float) (clone $baseStatsQuery)->sum('weight_kg');
        $statTotalCbm = (float) (clone $baseStatsQuery)->sum('volume_cbm');
        $statTotalRevenue = (float) (clone $baseStatsQuery)->sum('total_amount');

        $shipments = $query->latest()->paginate($perPage)->withQueryString();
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
            'po_reference' => 'nullable|string|max:100',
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
            'auto_create_invoice' => 'nullable|boolean',
            'invoice_due_date' => 'nullable|date',
            'include_ppn' => 'nullable|boolean',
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

        // Otomatis terbitkan Surat Jalan (DO/SJ) B2B
        $do = $this->createDeliveryOrderForBulky($shipment, $validated['po_reference'] ?? null);

        // Otomatis terbitkan Invoice B2B jika dicentang
        $invoice = null;
        if (!$isCustomer && $request->boolean('auto_create_invoice', true)) {
            $taxAmount = $request->boolean('include_ppn') ? round($totalAmount * 0.11) : 0;
            $invoice = $this->createInvoiceForBulky(
                $shipment,
                $do,
                date('Y-m-d'),
                $validated['invoice_due_date'] ?? date('Y-m-d', strtotime('+14 days')),
                $taxAmount
            );
        }

        ShipmentTrackingLog::create([
            'shipment_id' => $shipment->id,
            'status' => 'picked_up',
            'location' => $validated['sender_city'],
            'description' => "Pengiriman Bulky B2B ({$validated['item_description']}, {$validated['qty_koli']} koli, {$validated['weight_kg']} kg, {$metrics['dimensions']}) diterbitkan dengan SJ {$do->do_number}" . ($invoice ? " & Invoice {$invoice->invoice_number}" : '') . ' (Harga Nego Rp ' . number_format($totalAmount, 0, ',', '.') . ').',
            'updated_by_user_id' => Auth::id(),
        ]);

        AppNotification::sendToCustomer($customer, [
            'type' => 'shipment',
            'title' => 'Pengiriman Bulky & Surat Jalan Diterbitkan',
            'message' => "Resi Bulky {$trackingNumber} & SJ {$do->do_number} ({$validated['item_description']}) berhasil dibuat dengan harga nego Rp " . number_format($totalAmount, 0, ',', '.') . '.',
            'icon' => 'fa-boxes-packing',
            'color' => 'amber',
            'url' => route('bulky-shipments.show', $shipment->id),
            'data' => ['shipment_id' => $shipment->id, 'tracking_number' => $trackingNumber, 'do_id' => $do->id],
        ]);

        $msg = "Pengiriman Bulky {$trackingNumber} & Surat Jalan {$do->do_number} berhasil diterbitkan!";
        if ($invoice) {
            $msg .= " Invoice B2B {$invoice->invoice_number} juga telah diterbitkan.";
        }

        return redirect()
            ->route('bulky-shipments.show', $shipment->id)
            ->with('success', $msg);
    }

    public function show($id)
    {
        $shipment = Shipment::bulky()
            ->with(['customer', 'courier', 'vehicle', 'originHub', 'destinationHub', 'currentHub', 'deliveryOrder.invoice', 'deliveryOrder.items', 'trackingLogs.updatedBy'])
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
            ->with(['customer', 'courier', 'vehicle', 'originHub', 'destinationHub', 'deliveryOrder.items', 'deliveryOrder.invoice'])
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
        $shipment = Shipment::bulky()->with(['deliveryOrder.items', 'deliveryOrder.invoice'])->findOrFail($id);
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
            'po_reference' => 'nullable|string|max:100',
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

        // Sinkronkan Surat Jalan (DO/SJ) yang tertaut, atau buat jika belum ada
        if ($shipment->deliveryOrder) {
            $do = $shipment->deliveryOrder;
            $do->update([
                'customer_id' => $shipment->customer_id,
                'origin_hub_id' => $shipment->origin_hub_id,
                'sender_name' => $shipment->sender_name,
                'sender_phone' => $shipment->sender_phone,
                'sender_address' => $shipment->sender_address,
                'sender_city' => $shipment->sender_city,
                'recipient_name' => $shipment->recipient_name,
                'recipient_phone' => $shipment->recipient_phone,
                'recipient_address' => $shipment->recipient_address,
                'recipient_city' => $shipment->recipient_city,
            ]);

            $doItem = DeliveryOrderItem::where('delivery_order_id', $do->id)
                ->where('tracking_number', $shipment->tracking_number)
                ->first();
            if ($doItem) {
                $doItem->update([
                    'recipient_name' => $shipment->recipient_name,
                    'recipient_phone' => $shipment->recipient_phone,
                    'recipient_province' => $shipment->recipient_province,
                    'recipient_city' => $shipment->recipient_city,
                    'recipient_district' => $shipment->recipient_district,
                    'recipient_subdistrict' => $shipment->recipient_subdistrict,
                    'recipient_postal_code' => $shipment->recipient_postal_code,
                    'recipient_address' => $shipment->recipient_address,
                    'account_ref' => !empty($validated['po_reference']) ? $validated['po_reference'] : $doItem->account_ref,
                    'item_name' => $shipment->item_description,
                    'qty' => (int) $shipment->qty_koli,
                    'weight_kg' => (float) $shipment->weight_kg,
                ]);
            }

            // Sinkronkan nominal Invoice B2B jika belum lunas
            if ($do->invoice && $do->invoice->status === 'unpaid') {
                $inv = $do->invoice;
                $newTotal = max(0, $totalAmount + (float) $inv->tax_amount - (float) $inv->discount_amount);
                $invUpdate = [
                    'customer_id' => $shipment->customer_id,
                    'subtotal' => $totalAmount,
                    'total_amount' => $newTotal,
                    'payment_method' => $shipment->payment_method,
                ];
                if ($paymentStatus === 'Paid') {
                    $invUpdate['status'] = 'paid';
                    $invUpdate['payment_date'] = now();
                }
                $inv->update($invUpdate);
            }
        } else {
            $this->createDeliveryOrderForBulky($shipment, $validated['po_reference'] ?? null);
        }

        return redirect()
            ->route('bulky-shipments.show', $shipment->id)
            ->with('success', 'Data Pengiriman Bulky, Surat Jalan, & Tagihan Nego berhasil diperbarui.');
    }

    public function generateDeliveryOrder($id)
    {
        $shipment = Shipment::bulky()->with('deliveryOrder')->findOrFail($id);

        if ($shipment->deliveryOrder) {
            return redirect()
                ->route('bulky-shipments.show', $shipment->id)
                ->with('success', "Surat Jalan {$shipment->deliveryOrder->do_number} sudah tersedia.");
        }

        $do = $this->createDeliveryOrderForBulky($shipment);

        return redirect()
            ->route('bulky-shipments.show', $shipment->id)
            ->with('success', "Surat Jalan (SJ) B2B {$do->do_number} berhasil diterbitkan.");
    }

    public function generateInvoice(Request $request, $id)
    {
        $shipment = Shipment::bulky()->with('deliveryOrder.invoice')->findOrFail($id);

        $do = $shipment->deliveryOrder;
        if (!$do) {
            $do = $this->createDeliveryOrderForBulky($shipment);
        }

        if ($do->invoice) {
            return redirect()
                ->route('invoices.show', $do->invoice->id)
                ->with('success', "Invoice {$do->invoice->invoice_number} sudah tersedia untuk pengiriman bulky ini.");
        }

        $dueDate = $request->input('due_date', date('Y-m-d', strtotime('+14 days')));
        $taxAmount = $request->boolean('include_ppn') ? round((float) $shipment->total_amount * 0.11) : 0;

        $invoice = $this->createInvoiceForBulky($shipment, $do, date('Y-m-d'), $dueDate, $taxAmount);

        return redirect()
            ->route('invoices.show', $invoice->id)
            ->with('success', "Invoice B2B {$invoice->invoice_number} berhasil diterbitkan dari Pengiriman Bulky {$shipment->tracking_number}.");
    }

    public function destroy($id)
    {
        $shipment = Shipment::bulky()->with('deliveryOrder.invoice')->findOrFail($id);

        if ($shipment->deliveryOrder && $shipment->deliveryOrder->invoice && $shipment->deliveryOrder->invoice->status === 'paid') {
            return redirect()
                ->route('bulky-shipments.index')
                ->with('error', 'Gagal: Pengiriman bulky ini tidak dapat dihapus karena Invoice terkait sudah berstatus LUNAS.');
        }

        $trackingNumber = $shipment->tracking_number;
        $do = $shipment->deliveryOrder;

        $shipment->trackingLogs()->delete();
        $shipment->delete();

        if ($do && $do->shipments()->count() === 0) {
            if ($do->invoice) {
                $do->invoice->delete();
            }
            $do->items()->delete();
            $do->delete();
        }

        return redirect()
            ->route('bulky-shipments.index')
            ->with('success', "Data Pengiriman Bulky {$trackingNumber} berhasil dihapus.");
    }

    public function print($id)
    {
        $shipment = Shipment::bulky()
            ->with(['customer', 'courier', 'vehicle', 'originHub', 'destinationHub', 'deliveryOrder.invoice', 'deliveryOrder.items'])
            ->findOrFail($id);

        $loggedInCustomer = $this->getLoggedInCustomer();
        if ($loggedInCustomer && $shipment->customer_id != $loggedInCustomer->id) {
            abort(403, 'Akses ditolak: Anda tidak dapat mencetak dokumen bulky milik customer lain.');
        }

        return view('bulky_shipments.print', compact('shipment'));
    }
}
