@extends('layouts.app')

@section('title', 'Pengiriman Bulky (Harga Nego)')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="p-6 rounded-2xl bg-white border border-slate-200/80 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="inline-flex items-center space-x-2 px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-black uppercase tracking-wider mb-1">
                <i class="fa-solid fa-handshake"></i>
                <span>Non-Pricelist • Harga Nego</span>
            </div>
            <h2 class="text-xl font-extrabold text-slate-900 tracking-tight">Pengiriman Bulky (Berat & Dimensi Besar)</h2>
            <p class="text-xs text-slate-500 mt-0.5">Kelola pengiriman kargo/barang berdimensi & berbobot besar dengan tarif hasil kesepakatan (harga nego) di luar pricelist reguler.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            @include('partials.export_buttons')
            @if(Auth::user()->hasPermission('bulky-shipments.index', 'create'))
                <a href="{{ route('bulky-shipments.create') }}" class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-bold text-xs shadow-md shadow-amber-500/30 transition flex items-center justify-center space-x-1.5 shrink-0">
                    <i class="fa-solid fa-boxes-packing"></i>
                    <span>+ Buat Pengiriman Bulky</span>
                </a>
            @endif
        </div>
    </div>

    <!-- KPI Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="p-5 rounded-2xl bg-white border border-slate-200/80 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Total Order Bulky</span>
                <span class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center"><i class="fa-solid fa-boxes-packing"></i></span>
            </div>
            <div class="text-2xl font-black text-slate-900 mt-2">{{ number_format($statTotal) }}</div>
            <div class="text-[11px] text-slate-400 mt-0.5">Resi pengiriman bulky tercatat</div>
        </div>

        <div class="p-5 rounded-2xl bg-white border border-slate-200/80 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Total Berat & Volume</span>
                <span class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center"><i class="fa-solid fa-weight-hanging"></i></span>
            </div>
            <div class="text-2xl font-black text-indigo-700 mt-2">{{ number_format($statTotalWeight, 1, ',', '.') }} <span class="text-sm font-bold">kg</span></div>
            <div class="text-[11px] text-slate-500 mt-0.5 font-semibold">Volume: {{ number_format($statTotalCbm, 3, ',', '.') }} m³ (CBM)</div>
        </div>

        <div class="p-5 rounded-2xl bg-white border border-slate-200/80 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Sedang Proses / Transit</span>
                <span class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center"><i class="fa-solid fa-truck-fast"></i></span>
            </div>
            <div class="text-2xl font-black text-blue-600 mt-2">{{ number_format($statInTransit) }}</div>
            <div class="text-[11px] text-slate-400 mt-0.5">Pengiriman bulky aktif</div>
        </div>

        <div class="p-5 rounded-2xl bg-white border border-slate-200/80 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Total Nilai Harga Nego</span>
                <span class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center"><i class="fa-solid fa-handshake"></i></span>
            </div>
            <div class="text-xl font-black text-emerald-600 mt-2">Rp {{ number_format($statTotalRevenue, 0, ',', '.') }}</div>
            <div class="text-[11px] text-slate-400 mt-0.5">Akumulasi total tagihan nego</div>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
        <form action="{{ route('bulky-shipments.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 text-xs">
            <div class="lg:col-span-2">
                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Cari Resi / Barang / Pengirim / Tujuan</label>
                <div class="relative">
                    <input type="text" name="search" value="{{ $search }}" placeholder="No. Resi BLK-..., nama barang, kota..." class="w-full pl-9 pr-3 py-2 rounded-xl border border-slate-300 font-semibold text-slate-800">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-400"></i>
                </div>
            </div>

            <div>
                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Status Pengiriman</label>
                <select name="status" class="w-full px-3 py-2 rounded-xl border border-slate-300 font-semibold text-slate-800">
                    <option value="">-- Semua Status --</option>
                    <option value="pending" {{ $status == 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="picked_up" {{ $status == 'picked_up' ? 'selected' : '' }}>Picked Up</option>
                    <option value="in_sorting_hub" {{ $status == 'in_sorting_hub' ? 'selected' : '' }}>In Sorting Hub</option>
                    <option value="in_transit" {{ $status == 'in_transit' ? 'selected' : '' }}>In Transit</option>
                    <option value="out_for_delivery" {{ $status == 'out_for_delivery' ? 'selected' : '' }}>Out for Delivery</option>
                    <option value="delivered" {{ $status == 'delivered' ? 'selected' : '' }}>Delivered</option>
                    <option value="failed" {{ $status == 'failed' ? 'selected' : '' }}>Failed / Hold</option>
                </select>
            </div>

            <div>
                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Status Pembayaran</label>
                <select name="payment_status" class="w-full px-3 py-2 rounded-xl border border-slate-300 font-semibold text-slate-800">
                    <option value="">-- Semua --</option>
                    <option value="Pending" {{ $paymentStatus == 'Pending' ? 'selected' : '' }}>Pending (Belum Lunas)</option>
                    <option value="Paid" {{ $paymentStatus == 'Paid' ? 'selected' : '' }}>Paid (Lunas)</option>
                </select>
            </div>

            <div class="flex items-end space-x-2">
                @include('partials.per_page_select', ['default' => 15])
                <button type="submit" class="flex-1 py-2 px-4 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold transition">
                    <i class="fa-solid fa-filter mr-1"></i> Filter
                </button>
                @if($search || $status || $paymentStatus || $courierId)
                    <a href="{{ route('bulky-shipments.index') }}" class="py-2 px-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold transition" title="Reset Filter">
                        <i class="fa-solid fa-rotate-left"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider font-bold border-b border-slate-100">
                    <tr>
                        <th class="p-4">No. Resi & Dokumen B2B</th>
                        <th class="p-4">Barang Bulky & Customer</th>
                        <th class="p-4">Rute Pengiriman</th>
                        <th class="p-4">Berat & Dimensi</th>
                        <th class="p-4">Harga Nego & Bayar</th>
                        <th class="p-4">Status</th>
                        <th class="p-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium">
                    @forelse($shipments as $s)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="p-4">
                                <a href="{{ route('bulky-shipments.show', $s->id) }}" class="font-mono font-black text-amber-600 hover:text-amber-700 text-sm block">
                                    {{ $s->tracking_number }}
                                </a>
                                <div class="text-[10px] text-slate-400 mt-0.5">{{ $s->created_at->format('d/m/Y H:i') }}</div>
                                <div class="mt-1 flex flex-wrap gap-1">
                                    <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[9px] font-black uppercase">BULKY NEGO</span>
                                    @if($s->deliveryOrder)
                                        <a href="{{ route('delivery-orders.show', $s->deliveryOrder->id) }}" class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 text-[9px] font-mono font-bold hover:bg-indigo-100" title="Lihat Surat Jalan (SJ)">
                                            SJ: {{ $s->deliveryOrder->do_number }}
                                        </a>
                                    @endif
                                    @if($s->deliveryOrder && $s->deliveryOrder->invoice)
                                        <a href="{{ route('invoices.show', $s->deliveryOrder->invoice->id) }}" class="px-1.5 py-0.5 rounded text-[9px] font-mono font-bold border {{ $s->deliveryOrder->invoice->status === 'paid' ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100' : 'bg-rose-50 text-rose-700 border-rose-200 hover:bg-rose-100' }}" title="Lihat Invoice B2B">
                                            INV: {{ $s->deliveryOrder->invoice->invoice_number }}
                                        </a>
                                    @endif
                                </div>
                            </td>
                            <td class="p-4">
                                <div class="font-extrabold text-slate-900">{{ $s->item_description ?? 'Barang Bulky' }}</div>
                                <div class="text-[11px] text-slate-500 mt-0.5">
                                    Pengirim: <span class="font-semibold text-slate-700">{{ $s->sender_name }}</span>
                                </div>
                                <div class="text-[11px] text-slate-500">
                                    Penerima: <span class="font-semibold text-slate-700">{{ $s->recipient_name }}</span>
                                </div>
                            </td>
                            <td class="p-4">
                                <div class="font-bold text-slate-800">{{ $s->sender_city }} &rarr; {{ $s->recipient_city }}</div>
                                <div class="text-[10px] text-slate-400 mt-0.5">
                                    {{ $s->originHub ? $s->originHub->name : '-' }} &rarr; {{ $s->destinationHub ? $s->destinationHub->name : '-' }}
                                </div>
                                @if($s->courier || $s->vehicle)
                                    <div class="text-[10px] text-indigo-600 font-bold mt-1">
                                        @if($s->courier)<i class="fa-solid fa-user-check mr-0.5"></i> {{ $s->courier->name }}@endif
                                        @if($s->vehicle) • {{ $s->vehicle->plate_number }}@endif
                                    </div>
                                @endif
                            </td>
                            <td class="p-4">
                                <div class="font-black text-slate-900">{{ number_format($s->weight_kg, 1, ',', '.') }} kg <span class="text-slate-400 font-semibold">({{ $s->qty_koli ?? 1 }} koli)</span></div>
                                <div class="text-[11px] text-indigo-600 font-mono font-bold mt-0.5">
                                    {{ $s->dimensions ?? '-' }}
                                </div>
                                @if($s->volume_cbm)
                                    <div class="text-[10px] text-slate-500 mt-0.5">
                                        Vol: <strong>{{ number_format($s->volume_cbm, 3, ',', '.') }} m³</strong>
                                        @if($s->volumetric_weight_kg)
                                            • VolWt: {{ number_format($s->volumetric_weight_kg, 1, ',', '.') }} kg
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td class="p-4">
                                <div class="font-black text-emerald-700 text-sm">Rp {{ number_format($s->total_amount, 0, ',', '.') }}</div>
                                <div class="text-[10px] text-slate-500 mt-0.5">
                                    Nego: Rp {{ number_format($s->negotiated_price ?? $s->shipping_fee, 0, ',', '.') }}
                                    @if(($s->extra_fee ?? 0) > 0)
                                        + Extra Rp {{ number_format($s->extra_fee, 0, ',', '.') }}
                                    @endif
                                </div>
                                <div class="mt-1 flex items-center gap-1">
                                    <span class="px-2 py-0.5 rounded-full text-[9px] font-black uppercase {{ $s->payment_status === 'Paid' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                        {{ $s->payment_status }}
                                    </span>
                                    <span class="text-[10px] text-slate-400 font-bold">{{ $s->payment_method }}</span>
                                </div>
                            </td>
                            <td class="p-4">
                                @php
                                    $statusClass = match($s->status) {
                                        'delivered' => 'bg-emerald-100 text-emerald-800',
                                        'failed' => 'bg-rose-100 text-rose-800',
                                        'out_for_delivery', 'in_transit' => 'bg-indigo-100 text-indigo-800',
                                        'in_sorting_hub' => 'bg-blue-100 text-blue-800',
                                        default => 'bg-amber-100 text-amber-800',
                                    };
                                @endphp
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase {{ $statusClass }}">
                                    {{ str_replace('_', ' ', $s->status) }}
                                </span>
                            </td>
                            <td class="p-4 text-right whitespace-nowrap space-x-1">
                                <a href="{{ route('bulky-shipments.show', $s->id) }}" class="inline-flex p-1.5 rounded-lg bg-indigo-50 text-indigo-600 hover:bg-indigo-100 transition" title="Lihat Detail">
                                    <i class="fa-solid fa-eye"></i>
                                </a>
                                <a href="{{ route('bulky-shipments.print', $s->id) }}" target="_blank" class="inline-flex p-1.5 rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 transition" title="Cetak Surat Jalan & Nota Bulky">
                                    <i class="fa-solid fa-print"></i>
                                </a>
                                @if(Auth::user()->hasPermission('bulky-shipments.index', 'edit'))
                                    <a href="{{ route('bulky-shipments.edit', $s->id) }}" class="inline-flex p-1.5 rounded-lg bg-amber-50 text-amber-600 hover:bg-amber-100 transition" title="Edit Pengiriman Bulky">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </a>
                                @endif
                                @if(Auth::user()->hasPermission('bulky-shipments.index', 'delete'))
                                    <form action="{{ route('bulky-shipments.destroy', $s->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus pengiriman bulky {{ $s->tracking_number }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex p-1.5 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100 transition" title="Hapus">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="p-10 text-center text-slate-400">
                                <i class="fa-solid fa-boxes-packing text-3xl text-slate-300 mb-2 block"></i>
                                <div class="font-bold text-slate-600">Belum ada data pengiriman bulky.</div>
                                <p class="text-[11px] mt-1">Klik tombol "+ Buat Pengiriman Bulky" untuk mencatat pengiriman barang besar dengan harga nego.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($shipments->hasPages())
            <div class="p-4 border-t border-slate-100">
                {{ $shipments->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
