<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Customer;
use App\Models\DeliveryOrder;
use App\Models\Invoice;
use App\Support\TableExporter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $loggedInCustomer = $user->isCustomer() ? $user->customerProfile : null;

        $search = $request->input('search');
        $status = $request->input('status');
        $perPage = TableExporter::perPage($request, 15);

        $query = Invoice::with(['customer', 'deliveryOrder'])
            ->when($loggedInCustomer, function ($q) use ($loggedInCustomer) {
                $q->where('customer_id', $loggedInCustomer->id);
            })
            ->when($search, function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('invoice_number', 'like', "%{$search}%")
                        ->orWhereHas('customer', function ($cq) use ($search) {
                            $cq->where('name', 'like', "%{$search}%")->orWhere('company_name', 'like', "%{$search}%");
                        })
                        ->orWhereHas('deliveryOrder', function ($doq) use ($search) {
                            $doq->where('do_number', 'like', "%{$search}%");
                        });
                });
            })
            ->when($status, function ($q) use ($status) {
                $q->where('status', $status);
            })
            ->orderBy('id', 'desc');

        $exportFormat = $request->input('export');
        if ($exportFormat && in_array(strtolower(trim((string) $exportFormat)), ['excel', 'pdf'], true)) {
            $rows = [];
            foreach ((clone $query)->get() as $idx => $inv) {
                $customerName = $inv->customer ? ($inv->customer->company_name ?: $inv->customer->name) : 'Customer Umum';
                $rows[] = [
                    $idx + 1,
                    $inv->invoice_number,
                    $customerName,
                    $inv->deliveryOrder ? $inv->deliveryOrder->do_number : '-',
                    $inv->invoice_date ? $inv->invoice_date->format('d/m/Y') : '-',
                    $inv->due_date ? $inv->due_date->format('d/m/Y') : '-',
                    'Rp ' . number_format((float) $inv->subtotal, 0, ',', '.'),
                    'Rp ' . number_format((float) $inv->tax_amount, 0, ',', '.'),
                    'Rp ' . number_format((float) $inv->discount_amount, 0, ',', '.'),
                    'Rp ' . number_format((float) $inv->total_amount, 0, ',', '.'),
                    strtoupper((string) $inv->status),
                    $inv->payment_method ?? '-',
                    $inv->payment_date ? \Carbon\Carbon::parse($inv->payment_date)->format('d/m/Y') : '-',
                ];
            }

            if ($export = TableExporter::handle(
                $exportFormat,
                'Daftar Invoice & Penagihan Pengiriman',
                ['No', 'No. Invoice', 'Customer', 'No. DO', 'Tgl Invoice', 'Jatuh Tempo', 'Subtotal', 'Pajak', 'Diskon', 'Total Tagihan', 'Status', 'Metode Bayar', 'Tgl Bayar'],
                $rows,
                'daftar_invoice',
                [
                    'Pencarian' => $search,
                    'Status' => $status ? strtoupper($status) : null,
                ],
                'landscape'
            )) {
                return $export;
            }
        }

        $invoices = $query->paginate($perPage)->withQueryString();

        // Calculate Widgets Statistics
        $statQuery = Invoice::query()
            ->when($loggedInCustomer, function ($q) use ($loggedInCustomer) {
                $q->where('customer_id', $loggedInCustomer->id);
            });

        $totalInvoiceCount = (clone $statQuery)->count();
        $totalUnpaidAmount = (clone $statQuery)->where('status', 'unpaid')->sum('total_amount');
        $totalPaidAmount = (clone $statQuery)->where('status', 'paid')->sum('total_amount');

        return view('invoices.index', compact(
            'invoices',
            'search',
            'status',
            'totalInvoiceCount',
            'totalUnpaidAmount',
            'totalPaidAmount'
        ));
    }

    public function create(Request $request)
    {
        $user = Auth::user();
        if ($user->isCustomer()) {
            abort(403, 'Akses ditolak: Penerbitan invoice hanya dapat dilakukan oleh Staf Operasional atau Admin.');
        }

        $doId = $request->input('do_id');
        $selectedDo = $doId ? DeliveryOrder::with(['customer', 'items.shipment', 'shipments'])->find($doId) : null;
        $customerId = $request->input('customer_id') ?: ($selectedDo ? $selectedDo->customer_id : old('customer_id'));

        $customers = Customer::orderBy('name')->get();

        // Hanya DO yang belum selesai (bukan completed/komplit/cancelled/draft)
        // dan belum memiliki tagihan invoice aktif (unpaid atau paid)
        $deliveryOrders = DeliveryOrder::with(['customer', 'shipments', 'items.shipment'])
            ->whereNotIn('status', ['draft', 'cancelled', 'completed', 'komplit'])
            ->where(function ($q) use ($selectedDo) {
                $q->whereDoesntHave('invoice', function ($iq) {
                    $iq->whereIn('status', ['unpaid', 'paid']);
                });
                if ($selectedDo) {
                    $q->orWhere('id', $selectedDo->id);
                }
            })
            ->orderBy('id', 'desc')
            ->get();

        return view('invoices.create', compact('customers', 'deliveryOrders', 'selectedDo', 'customerId'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        if ($user->isCustomer()) {
            abort(403, 'Akses ditolak: Penerbitan invoice hanya dapat dilakukan oleh Staf Operasional atau Admin.');
        }

        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'delivery_order_id' => 'nullable|exists:delivery_orders,id',
            'invoice_date' => 'required|date',
            'due_date' => 'required|date|after_or_equal:invoice_date',
            'subtotal' => 'required|numeric|min:0',
            'tax_amount' => 'nullable|numeric|min:0',
            'discount_amount' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        if (!empty($validated['delivery_order_id'])) {
            $do = DeliveryOrder::find($validated['delivery_order_id']);
            if ($do) {
                if ($do->customer_id != $validated['customer_id']) {
                    return back()->withInput()->withErrors(['delivery_order_id' => 'Delivery Order yang dipilih tidak sesuai dengan customer yang dipilih.']);
                }
                if (in_array($do->status, ['completed', 'komplit'])) {
                    return back()->withInput()->withErrors(['delivery_order_id' => 'Delivery Order yang dipilih sudah berstatus komplit/selesai.']);
                }
            }
        }

        $subtotal = (float) $validated['subtotal'];
        $tax = (float) ($validated['tax_amount'] ?? 0);
        $discount = (float) ($validated['discount_amount'] ?? 0);
        $total = max(0, $subtotal + $tax - $discount);

        $invNumber = 'INV-' . date('Ym') . '-' . str_pad(Invoice::count() + 1, 4, '0', STR_PAD_LEFT);

        $invoice = Invoice::create([
            'invoice_number' => $invNumber,
            'customer_id' => $validated['customer_id'],
            'delivery_order_id' => $validated['delivery_order_id'] ?? null,
            'invoice_date' => $validated['invoice_date'],
            'due_date' => $validated['due_date'],
            'subtotal' => $subtotal,
            'tax_amount' => $tax,
            'discount_amount' => $discount,
            'total_amount' => $total,
            'status' => 'unpaid',
            'notes' => $validated['notes'] ?? null,
        ]);

        $customer = Customer::find($validated['customer_id']);
        $formattedTotal = 'Rp ' . number_format($total, 0, ',', '.');
        AppNotification::sendToCustomer($customer, [
            'type' => 'invoice',
            'title' => 'Invoice Tagihan Baru',
            'message' => "Invoice {$invNumber} sebesar {$formattedTotal} telah diterbitkan. Batas jatuh tempo: " . date('d/m/Y', strtotime($validated['due_date'])) . ".",
            'icon' => 'fa-file-invoice-dollar',
            'color' => 'amber',
            'url' => route('invoices.show', $invoice->id),
            'data' => ['invoice_id' => $invoice->id, 'invoice_number' => $invNumber],
        ]);

        return redirect()->route('invoices.show', $invoice->id)->with('success', 'Invoice penagihan biaya pengiriman berhasil diterbitkan.');
    }

    public function show($id)
    {
        $user = Auth::user();
        $loggedInCustomer = $user->isCustomer() ? $user->customerProfile : null;

        $invoice = Invoice::with(['customer', 'deliveryOrder.items.shipment', 'deliveryOrder.shipments'])->findOrFail($id);

        if ($loggedInCustomer && $invoice->customer_id != $loggedInCustomer->id) {
            abort(403, 'Akses ditolak: Anda hanya dapat melihat invoice Anda sendiri.');
        }

        return view('invoices.show', compact('invoice'));
    }

    public function updateStatus(Request $request, $id)
    {
        $user = Auth::user();
        if ($user->isCustomer()) {
            abort(403, 'Akses ditolak: Pembaharuan status pembayaran invoice hanya dapat dilakukan oleh Admin / Staf.');
        }

        $invoice = Invoice::findOrFail($id);

        $validated = $request->validate([
            'status' => 'required|in:unpaid,paid,cancelled',
            'payment_method' => 'nullable|string|max:100',
            'payment_date' => 'nullable|date',
        ]);

        $data = [
            'status' => $validated['status'],
            'payment_method' => $validated['payment_method'] ?? $invoice->payment_method,
        ];

        if ($validated['status'] === 'paid') {
            $data['payment_date'] = $validated['payment_date'] ?? now();
        } elseif ($validated['status'] === 'unpaid') {
            $data['payment_date'] = null;
        }

        $invoice->update($data);

        // Automatically update associated Delivery Order status to completed if paid
        if ($validated['status'] === 'paid' && $invoice->delivery_order_id) {
            $invoice->deliveryOrder()->update(['status' => 'completed']);
        } elseif (in_array($validated['status'], ['unpaid', 'cancelled']) && $invoice->delivery_order_id) {
            $do = $invoice->deliveryOrder;
            if ($do && in_array($do->status, ['completed', 'komplit'])) {
                $do->update(['status' => 'approved']);
            }
        }

        // Notify Customer (and Admin receives copy)
        if ($validated['status'] === 'paid') {
            $formattedTotal = 'Rp ' . number_format($invoice->total_amount, 0, ',', '.');
            AppNotification::sendToCustomer($invoice->customer, [
                'type' => 'invoice',
                'title' => 'Pembayaran Invoice LUNAS',
                'message' => "Pembayaran untuk Invoice {$invoice->invoice_number} sebesar {$formattedTotal} telah diverifikasi LUNAS.",
                'icon' => 'fa-circle-check',
                'color' => 'emerald',
                'url' => route('invoices.show', $invoice->id),
                'data' => ['invoice_id' => $invoice->id, 'invoice_number' => $invoice->invoice_number],
            ]);
        }

        return redirect()->route('invoices.show', $invoice->id)->with('success', 'Status pembayaran invoice berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $user = Auth::user();
        if ($user->isCustomer()) {
            abort(403, 'Akses ditolak: Menghapus invoice hanya dapat dilakukan oleh Admin.');
        }

        $invoice = Invoice::findOrFail($id);
        $invoice->delete();

        return redirect()->route('invoices.index')->with('success', 'Invoice penagihan berhasil dihapus.');
    }

    public function print($id)
    {
        $user = Auth::user();
        $loggedInCustomer = $user->isCustomer() ? $user->customerProfile : null;

        $invoice = Invoice::with(['customer', 'deliveryOrder.items.shipment', 'deliveryOrder.shipments'])->findOrFail($id);

        if ($loggedInCustomer && $invoice->customer_id != $loggedInCustomer->id) {
            abort(403, 'Akses ditolak.');
        }

        return view('invoices.print', compact('invoice'));
    }
}
