@extends('layouts.app')

@section('title', 'Detail Pengiriman Bulky - ' . $shipment->tracking_number)

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <!-- Header -->
    <div class="p-6 rounded-2xl bg-white border border-slate-200/80 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-black uppercase tracking-wider">
                    <i class="fa-solid fa-boxes-packing mr-1"></i> BULKY • HARGA NEGO
                </span>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase {{ $shipment->payment_status === 'Paid' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                    {{ $shipment->payment_status }} ({{ $shipment->payment_method }})
                </span>
            </div>
            <h2 class="text-2xl font-black text-slate-900 tracking-tight font-mono">{{ $shipment->tracking_number }}</h2>
            <div class="text-xs text-slate-500 mt-1">
                Barang: <strong class="text-slate-800">{{ $shipment->item_description ?? '-' }}</strong> •
                Berat Aktual: <strong class="text-indigo-700">{{ number_format($shipment->weight_kg, 1, ',', '.') }} kg</strong> •
                Koli: <strong class="text-slate-800">{{ $shipment->qty_koli ?? 1 }}</strong>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('bulky-shipments.index') }}" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition">
                <i class="fa-solid fa-arrow-left mr-1"></i> Daftar Bulky
            </a>
            @if(Auth::user()->hasPermission('bulky-shipments.index', 'edit'))
                <a href="{{ route('bulky-shipments.edit', $shipment->id) }}" class="px-3.5 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-bold text-xs transition">
                    <i class="fa-solid fa-pen-to-square mr-1"></i> Edit
                </a>
            @endif
            <a href="{{ route('bulky-shipments.print', $shipment->id) }}" target="_blank" class="px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs transition">
                <i class="fa-solid fa-print mr-1"></i> Cetak Surat Jalan Bulky
            </a>
            <a href="{{ route('shipments.print-label', $shipment->id) }}" target="_blank" class="px-3.5 py-2 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 font-bold text-xs transition">
                <i class="fa-solid fa-qrcode mr-1"></i> Label QR
            </a>
            @if(Auth::user()->role !== 'customer')
                <button onclick="document.getElementById('updateStatusModal').classList.remove('hidden')" class="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-md shadow-indigo-600/30 transition">
                    <i class="fa-solid fa-route mr-1"></i> Update Status
                </button>
            @endif
        </div>
    </div>

    <!-- Status & Total Banner -->
    <div class="p-5 rounded-2xl bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 text-white shadow-md flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center space-x-3">
            <div class="w-11 h-11 rounded-xl bg-amber-500 flex items-center justify-center text-white font-bold text-lg">
                <i class="fa-solid fa-truck-moving"></i>
            </div>
            <div>
                <div class="text-[10px] text-amber-300 font-bold uppercase tracking-wider">Status Pengiriman Bulky</div>
                <div class="text-lg font-black uppercase text-white">{{ str_replace('_', ' ', $shipment->status) }}</div>
                <div class="text-xs text-slate-300 mt-0.5">
                    Hub: <strong>{{ $shipment->originHub ? $shipment->originHub->name : '-' }}</strong> &rarr; <strong>{{ $shipment->destinationHub ? $shipment->destinationHub->name : '-' }}</strong>
                    @if($shipment->courier)
                        • Kurir: <strong class="text-amber-300">{{ $shipment->courier->name }}</strong>
                    @endif
                    @if($shipment->vehicle)
                        • Armada: <strong class="text-emerald-300">{{ $shipment->vehicle->plate_number }}</strong>
                    @endif
                </div>
            </div>
        </div>
        <div class="sm:text-right">
            <div class="text-[10px] text-amber-300 uppercase font-bold tracking-wider">Total Harga Nego (Non-Pricelist)</div>
            <div class="text-2xl font-black text-emerald-400 font-mono">Rp {{ number_format($shipment->total_amount, 0, ',', '.') }}</div>
        </div>
    </div>

    <!-- Dokumen B2B: Surat Jalan (DO/SJ) & Invoice Penagihan -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <!-- Surat Jalan (DO/SJ) Card -->
        <div class="bg-white p-5 rounded-2xl border border-indigo-200 shadow-sm flex flex-col justify-between gap-3">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <div class="text-[10px] font-black text-indigo-600 uppercase tracking-wider flex items-center gap-1">
                        <i class="fa-solid fa-file-contract"></i> Surat Jalan B2B (DO / SJ)
                    </div>
                    @if($shipment->deliveryOrder)
                        <div class="text-base font-black font-mono text-slate-900 mt-1">{{ $shipment->deliveryOrder->do_number }}</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">
                            Tgl SJ: {{ $shipment->deliveryOrder->order_date ? $shipment->deliveryOrder->order_date->format('d M Y') : '-' }}
                            @if($shipment->deliveryOrder->items->first() && $shipment->deliveryOrder->items->first()->account_ref)
                                • Ref PO: <strong class="font-mono text-slate-700">{{ $shipment->deliveryOrder->items->first()->account_ref }}</strong>
                            @endif
                        </div>
                    @else
                        <div class="text-sm font-bold text-amber-700 mt-1">Belum memiliki Surat Jalan (SJ)</div>
                        <p class="text-[11px] text-slate-500 mt-0.5">Klik tombol di bawah untuk menerbitkan SJ B2B resmi.</p>
                    @endif
                </div>
                @if($shipment->deliveryOrder)
                    {!! $shipment->deliveryOrder->status_badge !!}
                @endif
            </div>
            <div class="flex flex-wrap gap-2 pt-2 border-t border-slate-100">
                @if($shipment->deliveryOrder)
                    <a href="{{ route('delivery-orders.show', $shipment->deliveryOrder->id) }}" class="px-3 py-1.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-bold text-xs transition">
                        <i class="fa-solid fa-eye mr-1"></i> Lihat Detail SJ
                    </a>
                    <a href="{{ route('delivery-orders.print', $shipment->deliveryOrder->id) }}" target="_blank" class="px-3 py-1.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs transition">
                        <i class="fa-solid fa-print mr-1"></i> Cetak Surat Jalan (SJ)
                    </a>
                @elseif(Auth::user()->role !== 'customer')
                    <form action="{{ route('bulky-shipments.generate-do', $shipment->id) }}" method="POST">
                        @csrf
                        <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs transition">
                            <i class="fa-solid fa-bolt mr-1"></i> Terbitkan Surat Jalan (SJ)
                        </button>
                    </form>
                @endif
            </div>
        </div>

        <!-- Invoice B2B Card -->
        @php $bulkyInvoice = $shipment->deliveryOrder ? $shipment->deliveryOrder->invoice : null; @endphp
        <div class="bg-white p-5 rounded-2xl border border-emerald-200 shadow-sm flex flex-col justify-between gap-3">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <div class="text-[10px] font-black text-emerald-700 uppercase tracking-wider flex items-center gap-1">
                        <i class="fa-solid fa-file-invoice-dollar"></i> Invoice Penagihan B2B
                    </div>
                    @if($bulkyInvoice)
                        <div class="text-base font-black font-mono text-slate-900 mt-1">{{ $bulkyInvoice->invoice_number }}</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">
                            Tagihan: <strong class="text-emerald-700">Rp {{ number_format($bulkyInvoice->total_amount, 0, ',', '.') }}</strong> •
                            Jatuh Tempo: <strong class="text-rose-600">{{ $bulkyInvoice->due_date->format('d M Y') }}</strong>
                        </div>
                    @else
                        <div class="text-sm font-bold text-amber-700 mt-1">Invoice B2B Belum Diterbitkan</div>
                        <p class="text-[11px] text-slate-500 mt-0.5">Terbitkan invoice resmi berbasis kesepakatan harga nego.</p>
                    @endif
                </div>
                @if($bulkyInvoice)
                    {!! $bulkyInvoice->status_badge !!}
                @endif
            </div>
            <div class="flex flex-wrap gap-2 pt-2 border-t border-slate-100">
                @if($bulkyInvoice)
                    <a href="{{ route('invoices.show', $bulkyInvoice->id) }}" class="px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 font-bold text-xs transition">
                        <i class="fa-solid fa-eye mr-1"></i> Lihat & Update Pembayaran
                    </a>
                    <a href="{{ route('invoices.print', $bulkyInvoice->id) }}" target="_blank" class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs transition">
                        <i class="fa-solid fa-print mr-1"></i> Cetak Invoice
                    </a>
                @elseif(Auth::user()->role !== 'customer')
                    <form action="{{ route('bulky-shipments.generate-invoice', $shipment->id) }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs transition">
                            <i class="fa-solid fa-bolt mr-1"></i> Terbitkan Invoice Cepat
                        </button>
                    </form>
                    @if($shipment->deliveryOrder)
                        <a href="{{ route('invoices.create', ['do_id' => $shipment->deliveryOrder->id]) }}" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition">
                            <i class="fa-solid fa-sliders mr-1"></i> Custom Invoice (PPN/Diskon)
                        </a>
                    @endif
                @endif
            </div>
        </div>
    </div>

    <!-- Spesifikasi Barang & Rincian Harga Nego -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <!-- Dimensi & Berat -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm space-y-4">
            <h3 class="text-xs font-extrabold text-slate-900 uppercase tracking-wider border-b border-slate-100 pb-2">
                <i class="fa-solid fa-cube text-amber-500 mr-1.5"></i> Spesifikasi Barang & Dimensi Besar
            </h3>
            <div class="space-y-2 text-xs">
                <div class="flex justify-between">
                    <span class="text-slate-500">Deskripsi Barang</span>
                    <span class="font-extrabold text-slate-900 text-right">{{ $shipment->item_description ?? '-' }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Jumlah Koli / Unit</span>
                    <span class="font-bold text-slate-800">{{ $shipment->qty_koli ?? 1 }} Koli</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Berat Aktual Total</span>
                    <span class="font-black text-indigo-700">{{ number_format($shipment->weight_kg, 2, ',', '.') }} kg</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Dimensi (P × L × T)</span>
                    <span class="font-mono font-bold text-slate-800">{{ $shipment->dimensions ?? '-' }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Total Volume (CBM)</span>
                    <span class="font-mono font-bold text-indigo-700">{{ $shipment->volume_cbm ? number_format($shipment->volume_cbm, 4, ',', '.') . ' m³' : '-' }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Berat Volumetrik Referensi</span>
                    <span class="font-mono font-bold text-amber-700">{{ $shipment->volumetric_weight_kg ? number_format($shipment->volumetric_weight_kg, 2, ',', '.') . ' kg' : '-' }}</span>
                </div>
            </div>
        </div>

        <!-- Rincian Harga Nego -->
        <div class="bg-white p-6 rounded-2xl border-2 border-amber-200 shadow-sm space-y-4">
            <h3 class="text-xs font-extrabold text-amber-900 uppercase tracking-wider border-b border-amber-100 pb-2 flex items-center justify-between">
                <span><i class="fa-solid fa-handshake text-amber-600 mr-1.5"></i> Rincian Harga Nego</span>
                <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 text-[9px] font-black">NON-PRICELIST</span>
            </h3>
            <div class="space-y-2 text-xs">
                <div class="flex justify-between">
                    <span class="text-slate-500">Harga Nego Disepakati</span>
                    <span class="font-bold text-slate-900">Rp {{ number_format($shipment->negotiated_price ?? $shipment->shipping_fee, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Biaya Tambahan (Packing/Bongkar)</span>
                    <span class="font-bold text-slate-800">Rp {{ number_format($shipment->extra_fee ?? 0, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500">Biaya Asuransi</span>
                    <span class="font-bold text-slate-800">Rp {{ number_format($shipment->insurance_fee ?? 0, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between pt-2 border-t border-slate-100 text-sm">
                    <span class="font-extrabold text-slate-900">Total Tagihan Nego</span>
                    <span class="font-black text-emerald-600 font-mono">Rp {{ number_format($shipment->total_amount, 0, ',', '.') }}</span>
                </div>
                @if($shipment->negotiation_notes)
                    <div class="mt-3 p-3 rounded-xl bg-amber-50 border border-amber-200 text-[11px] text-amber-900">
                        <div class="font-extrabold uppercase text-[10px] text-amber-700 mb-0.5">Catatan Kesepakatan Nego:</div>
                        {{ $shipment->negotiation_notes }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Pengirim & Penerima -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm space-y-1.5">
            <h3 class="text-xs font-extrabold text-slate-400 uppercase tracking-wider"><i class="fa-solid fa-upload text-indigo-600 mr-1.5"></i> Pengirim</h3>
            <div class="text-base font-bold text-slate-900">{{ $shipment->sender_name }}</div>
            <div class="text-xs text-slate-600"><i class="fa-solid fa-phone text-slate-400 mr-1"></i> {{ $shipment->sender_phone }}</div>
            <div class="text-xs text-slate-500">{{ $shipment->sender_address }}, {{ implode(', ', array_filter([$shipment->sender_subdistrict, $shipment->sender_district, $shipment->sender_city, $shipment->sender_province])) }} {{ $shipment->sender_postal_code }}</div>
        </div>

        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm space-y-1.5">
            <h3 class="text-xs font-extrabold text-slate-400 uppercase tracking-wider"><i class="fa-solid fa-location-dot text-emerald-600 mr-1.5"></i> Penerima</h3>
            <div class="text-base font-bold text-slate-900">{{ $shipment->recipient_name }}</div>
            <div class="text-xs text-slate-600"><i class="fa-solid fa-phone text-slate-400 mr-1"></i> {{ $shipment->recipient_phone }}</div>
            <div class="text-xs text-slate-500">{{ $shipment->recipient_address }}, {{ implode(', ', array_filter([$shipment->recipient_subdistrict, $shipment->recipient_district, $shipment->recipient_city, $shipment->recipient_province])) }} {{ $shipment->recipient_postal_code }}</div>
        </div>
    </div>

    <!-- ePOD Proof (If Delivered) -->
    @if($shipment->status === 'delivered')
        <div class="p-6 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 space-y-3">
            <div class="flex items-center space-x-2 text-sm font-extrabold uppercase text-emerald-700">
                <i class="fa-solid fa-circle-check text-emerald-600 text-lg"></i>
                <span>Bukti Penerimaan Paket (ePOD Verified)</span>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs font-semibold">
                <div>
                    <p><span class="text-slate-500">Nama Penerima:</span> <strong>{{ $shipment->pod_receiver_name }}</strong> ({{ $shipment->pod_receiver_relation }})</p>
                    <p><span class="text-slate-500">Waktu Diterima:</span> {{ $shipment->pod_delivered_at ? $shipment->pod_delivered_at->format('d M Y H:i WIB') : '-' }}</p>
                    <p><span class="text-slate-500">Catatan Penerima:</span> {{ $shipment->pod_notes ?? '-' }}</p>
                </div>
                <div>
                    @if($shipment->pod_signature)
                        <div class="bg-white p-2 rounded-xl border border-emerald-300 w-44 h-20 flex items-center justify-center">
                            <img src="{{ $shipment->pod_signature }}" alt="Tanda Tangan ePOD" class="max-h-full max-w-full">
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif

    <!-- Tracking History -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6">
        <h3 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider mb-6">
            <i class="fa-solid fa-clock-rotate-left text-indigo-600 mr-2"></i> Riwayat Progress Transit Bulky
        </h3>
        <div class="relative pl-6 space-y-6 before:absolute before:left-2 before:top-2 before:bottom-2 before:w-0.5 before:bg-slate-200">
            @foreach($shipment->trackingLogs as $log)
                <div class="relative">
                    <div class="absolute -left-[23px] top-1 w-3.5 h-3.5 rounded-full bg-amber-500 border-2 border-white shadow"></div>
                    <div class="text-xs text-amber-600 font-mono font-bold">{{ \Carbon\Carbon::parse($log->created_at)->format('d M Y, H:i') }} WIB</div>
                    <div class="text-sm font-bold text-slate-900 mt-0.5">{{ $log->description }}</div>
                    <div class="text-xs text-slate-500 mt-0.5"><i class="fa-solid fa-map-pin mr-1 text-slate-400"></i> {{ $log->location }}</div>
                </div>
            @endforeach
        </div>
    </div>
</div>

<!-- Update Status Modal -->
<div id="updateStatusModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 space-y-4 shadow-2xl">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="font-extrabold text-slate-900 text-sm">Update Status Transit Bulky</h3>
            <button onclick="document.getElementById('updateStatusModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>
        <form action="{{ route('shipments.update-status', $shipment->id) }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Status Terbaru *</label>
                <select name="status" required class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-bold text-slate-800">
                    <option value="picked_up" {{ $shipment->status == 'picked_up' ? 'selected' : '' }}>Picked Up</option>
                    <option value="in_sorting_hub" {{ $shipment->status == 'in_sorting_hub' ? 'selected' : '' }}>In Sorting Hub</option>
                    <option value="in_transit" {{ $shipment->status == 'in_transit' ? 'selected' : '' }}>In Transit (Linehaul)</option>
                    <option value="out_for_delivery" {{ $shipment->status == 'out_for_delivery' ? 'selected' : '' }}>Out for Delivery</option>
                    <option value="delivered" {{ $shipment->status == 'delivered' ? 'selected' : '' }}>Delivered (Terkirim)</option>
                    <option value="failed" {{ $shipment->status == 'failed' ? 'selected' : '' }}>Failed / Hold</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Posisi Hub (Opsional)</label>
                <select name="hub_id" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-800">
                    <option value="">-- Tidak Berubah --</option>
                    @foreach($hubs as $h)
                        <option value="{{ $h->id }}" {{ $shipment->current_hub_id == $h->id ? 'selected' : '' }}>{{ $h->name }} ({{ $h->city }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Lokasi *</label>
                <input type="text" name="location" value="{{ $shipment->currentHub ? $shipment->currentHub->name : $shipment->sender_city }}" required class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-800">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Keterangan *</label>
                <textarea name="description" rows="2" required placeholder="Contoh: Barang bulky telah dimuat ke truk menuju kota tujuan..." class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-800"></textarea>
            </div>
            <div class="pt-2 flex justify-end space-x-2 border-t border-slate-100">
                <button type="button" onclick="document.getElementById('updateStatusModal').classList.add('hidden')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 font-bold text-xs">Batal</button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs">Simpan Status</button>
            </div>
        </form>
    </div>
</div>
@endsection
