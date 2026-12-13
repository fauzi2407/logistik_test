@extends('layouts.app')

@section('title', 'Edit Pengiriman Bulky - ' . $shipment->tracking_number)

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <!-- Header -->
    <div class="p-6 rounded-2xl bg-white border border-slate-200/80 shadow-sm flex items-center justify-between">
        <div>
            <div class="inline-flex items-center space-x-1.5 px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-black uppercase tracking-wider mb-1">
                <i class="fa-solid fa-handshake"></i>
                <span>Non-Pricelist • Harga Nego</span>
            </div>
            <h2 class="text-xl font-extrabold text-slate-900 tracking-tight">Edit Pengiriman Bulky: <span class="font-mono text-amber-600">{{ $shipment->tracking_number }}</span></h2>
            <p class="text-xs text-slate-500 mt-0.5">Perbarui spesifikasi dimensi/berat, armada, status, atau nominal kesepakatan harga nego.</p>
        </div>
        <a href="{{ route('bulky-shipments.show', $shipment->id) }}" class="text-xs font-bold text-slate-500 hover:text-slate-700 shrink-0">
            <i class="fa-solid fa-arrow-left mr-1"></i> Kembali ke Detail
        </a>
    </div>

    <form action="{{ route('bulky-shipments.update', $shipment->id) }}" method="POST" class="space-y-6">
        @csrf
        @method('PUT')

        <!-- Customer & Status -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Customer Pengirim *</label>
                <select name="customer_id" required class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-xs font-semibold text-slate-800">
                    @foreach($customers as $c)
                        <option value="{{ $c->id }}" {{ old('customer_id', $shipment->customer_id) == $c->id ? 'selected' : '' }}>
                            {{ $c->name }} ({{ $c->company_name ?? $c->city }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Status Pengiriman *</label>
                <select name="status" required class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-xs font-bold text-slate-800">
                    @foreach(['pending' => 'Pending', 'picked_up' => 'Picked Up', 'in_sorting_hub' => 'In Sorting Hub', 'in_transit' => 'In Transit', 'out_for_delivery' => 'Out for Delivery', 'delivered' => 'Delivered', 'failed' => 'Failed / Hold'] as $stVal => $stLabel)
                        <option value="{{ $stVal }}" {{ old('status', $shipment->status) == $stVal ? 'selected' : '' }}>{{ $stLabel }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <!-- Hubs, Courier & Vehicle -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm space-y-4">
            <h3 class="text-xs font-extrabold text-slate-900 uppercase tracking-wider">Transit Hub, Kurir & Armada</h3>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Hub Asal *</label>
                    <select name="origin_hub_id" required class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-800">
                        @foreach($hubs as $h)
                            <option value="{{ $h->id }}" {{ old('origin_hub_id', $shipment->origin_hub_id) == $h->id ? 'selected' : '' }}>{{ $h->name }} ({{ $h->city }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Hub Tujuan *</label>
                    <select name="destination_hub_id" required class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-800">
                        @foreach($hubs as $h)
                            <option value="{{ $h->id }}" {{ old('destination_hub_id', $shipment->destination_hub_id) == $h->id ? 'selected' : '' }}>{{ $h->name }} ({{ $h->city }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Kurir / Driver</label>
                    <select name="courier_id" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-800">
                        <option value="">-- Belum Ditugaskan --</option>
                        @foreach($couriers as $cr)
                            <option value="{{ $cr->id }}" {{ old('courier_id', $shipment->courier_id) == $cr->id ? 'selected' : '' }}>{{ $cr->name }} ({{ $cr->courier_code }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Armada / Truk</label>
                    <select name="vehicle_id" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-800">
                        <option value="">-- Pilih Armada --</option>
                        @foreach($vehicles as $v)
                            <option value="{{ $v->id }}" {{ old('vehicle_id', $shipment->vehicle_id) == $v->id ? 'selected' : '' }}>{{ $v->plate_number }} ({{ $v->vehicle_type }})</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <!-- Sender & Recipient -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm space-y-3">
                <h3 class="text-xs font-extrabold text-slate-900 uppercase tracking-wider">Data Pengirim</h3>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Nama Pengirim *</label>
                    <input type="text" name="sender_name" value="{{ old('sender_name', $shipment->sender_name) }}" required class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-800">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">No. HP Pengirim *</label>
                    <input type="text" name="sender_phone" value="{{ old('sender_phone', $shipment->sender_phone) }}" required class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-800">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Provinsi Asal</label>
                        <input type="text" name="sender_province" value="{{ old('sender_province', $shipment->sender_province) }}" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-800">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Kota / Kab Asal *</label>
                        <input type="text" name="sender_city" value="{{ old('sender_city', $shipment->sender_city) }}" required class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-bold text-indigo-700">
                    </div>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Kecamatan</label>
                        <input type="text" name="sender_district" value="{{ old('sender_district', $shipment->sender_district) }}" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-800">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Kelurahan</label>
                        <input type="text" name="sender_subdistrict" value="{{ old('sender_subdistrict', $shipment->sender_subdistrict) }}" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-800">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Kode Pos</label>
                        <input type="text" name="sender_postal_code" value="{{ old('sender_postal_code', $shipment->sender_postal_code) }}" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-800">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Alamat Lengkap Pengirim *</label>
                    <textarea name="sender_address" rows="2" required class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-800">{{ old('sender_address', $shipment->sender_address) }}</textarea>
                </div>
            </div>

            <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm space-y-3">
                <h3 class="text-xs font-extrabold text-slate-900 uppercase tracking-wider">Data Penerima</h3>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Nama Penerima *</label>
                    <input type="text" name="recipient_name" value="{{ old('recipient_name', $shipment->recipient_name) }}" required class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-800">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">No. HP Penerima *</label>
                    <input type="text" name="recipient_phone" value="{{ old('recipient_phone', $shipment->recipient_phone) }}" required class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-800">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Provinsi Tujuan</label>
                        <input type="text" name="recipient_province" value="{{ old('recipient_province', $shipment->recipient_province) }}" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-800">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Kota / Kab Tujuan *</label>
                        <input type="text" name="recipient_city" value="{{ old('recipient_city', $shipment->recipient_city) }}" required class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-bold text-indigo-700">
                    </div>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Kecamatan</label>
                        <input type="text" name="recipient_district" value="{{ old('recipient_district', $shipment->recipient_district) }}" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-800">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Kelurahan</label>
                        <input type="text" name="recipient_subdistrict" value="{{ old('recipient_subdistrict', $shipment->recipient_subdistrict) }}" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-800">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Kode Pos</label>
                        <input type="text" name="recipient_postal_code" value="{{ old('recipient_postal_code', $shipment->recipient_postal_code) }}" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-800">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Alamat Lengkap Penerima *</label>
                    <textarea name="recipient_address" rows="2" required class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-800">{{ old('recipient_address', $shipment->recipient_address) }}</textarea>
                </div>
            </div>
        </div>

        <!-- Spesifikasi Barang Bulky -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm space-y-4">
            <h3 class="text-xs font-extrabold text-slate-900 uppercase tracking-wider">
                <i class="fa-solid fa-cube text-amber-500 mr-1.5"></i> Spesifikasi Barang Bulky (Berat & Dimensi)
            </h3>

            @php
                $existingPoRef = ($shipment->deliveryOrder && $shipment->deliveryOrder->items->first())
                    ? $shipment->deliveryOrder->items->first()->account_ref
                    : '';
            @endphp
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Nama / Deskripsi Barang Bulky *</label>
                    <input type="text" name="item_description" value="{{ old('item_description', $shipment->item_description) }}" required class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-xs font-semibold text-slate-800">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">No. PO / Kontrak B2B</label>
                    <input type="text" name="po_reference" value="{{ old('po_reference', $existingPoRef) }}" placeholder="PO-2026-0881" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-xs font-mono font-bold text-slate-800">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Jumlah Koli / Palet *</label>
                    <input type="number" name="qty_koli" id="qtyKoliInput" value="{{ old('qty_koli', $shipment->qty_koli ?? 1) }}" min="1" required oninput="recalculateBulky()" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-xs font-black text-slate-900">
                </div>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Berat Aktual Total (kg) *</label>
                    <input type="number" name="weight_kg" id="weightKgInput" value="{{ old('weight_kg', $shipment->weight_kg) }}" min="0.1" step="0.1" required oninput="recalculateBulky()" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-xs font-black text-indigo-700">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Panjang / P (cm) *</label>
                    <input type="number" name="length_cm" id="lengthCmInput" value="{{ old('length_cm', $shipment->length_cm ?? 100) }}" min="1" step="0.1" required oninput="recalculateBulky()" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-xs font-bold text-slate-800">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Lebar / L (cm) *</label>
                    <input type="number" name="width_cm" id="widthCmInput" value="{{ old('width_cm', $shipment->width_cm ?? 100) }}" min="1" step="0.1" required oninput="recalculateBulky()" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-xs font-bold text-slate-800">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Tinggi / T (cm) *</label>
                    <input type="number" name="height_cm" id="heightCmInput" value="{{ old('height_cm', $shipment->height_cm ?? 100) }}" min="1" step="0.1" required oninput="recalculateBulky()" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-xs font-bold text-slate-800">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 p-4 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                <div>
                    <div class="text-[10px] font-bold text-slate-400 uppercase">Ringkasan Dimensi</div>
                    <div class="font-mono font-black text-slate-800 mt-0.5" id="previewDimText">-</div>
                </div>
                <div>
                    <div class="text-[10px] font-bold text-slate-400 uppercase">Estimasi Total Volume (CBM)</div>
                    <div class="font-mono font-black text-indigo-700 mt-0.5" id="previewCbmText">-</div>
                </div>
                <div>
                    <div class="text-[10px] font-bold text-slate-400 uppercase">Berat Volumetrik (P×L×T / 4000)</div>
                    <div class="font-mono font-black text-amber-700 mt-0.5" id="previewVolWtText">-</div>
                </div>
            </div>
        </div>

        <!-- Harga Nego -->
        <div class="bg-white p-6 rounded-2xl border-2 border-amber-300 shadow-sm space-y-4">
            <h3 class="text-xs font-extrabold text-amber-900 uppercase tracking-wider">
                <i class="fa-solid fa-handshake text-amber-600 mr-1.5"></i> Penetapan Harga Nego (Non-Pricelist)
            </h3>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Harga Nego Disepakati (Rp) *</label>
                    <input type="number" name="negotiated_price" id="negotiatedPriceInput" value="{{ old('negotiated_price', $shipment->negotiated_price ?? $shipment->shipping_fee) }}" min="0" step="1000" required oninput="recalculateBulky()" class="w-full px-3 py-2.5 rounded-xl border-2 border-amber-400 bg-amber-50/40 text-sm font-black text-emerald-700">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Biaya Tambahan (Rp)</label>
                    <input type="number" name="extra_fee" id="extraFeeInput" value="{{ old('extra_fee', $shipment->extra_fee ?? 0) }}" min="0" step="1000" oninput="recalculateBulky()" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-xs font-bold text-slate-800">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Biaya Asuransi (Rp)</label>
                    <input type="number" name="insurance_fee" id="insuranceFeeInput" value="{{ old('insurance_fee', $shipment->insurance_fee ?? 0) }}" min="0" step="1000" oninput="recalculateBulky()" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-xs font-bold text-slate-800">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Nilai Barang (Opsional)</label>
                    <input type="number" name="declared_value" value="{{ old('declared_value', $shipment->declared_value ?? 0) }}" min="0" step="1000" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-xs font-semibold text-slate-800">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Metode Pembayaran *</label>
                    <select name="payment_method" required class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-xs font-bold text-slate-800">
                        @foreach(['Transfer' => 'Transfer Bank', 'Cash' => 'Cash / Tunai', 'COD' => 'COD (Bayar di Tujuan)', 'TOP' => 'TOP / Termin Invoice'] as $pmVal => $pmLabel)
                            <option value="{{ $pmVal }}" {{ old('payment_method', $shipment->payment_method) == $pmVal ? 'selected' : '' }}>{{ $pmLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Status Pembayaran *</label>
                    <select name="payment_status" required class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-xs font-bold text-slate-800">
                        <option value="Pending" {{ old('payment_status', $shipment->payment_status) == 'Pending' ? 'selected' : '' }}>Pending (Belum Lunas)</option>
                        <option value="Paid" {{ old('payment_status', $shipment->payment_status) == 'Paid' ? 'selected' : '' }}>Paid (Lunas)</option>
                    </select>
                </div>
                <div class="p-3.5 rounded-xl bg-slate-900 text-white flex flex-col justify-center">
                    <div class="text-[10px] font-bold text-amber-300 uppercase tracking-wider">Total Tagihan Nego Akhir</div>
                    <div class="text-xl font-black text-emerald-400 font-mono mt-0.5" id="previewGrandTotal">Rp 0</div>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Catatan Negosiasi & Instruksi Khusus</label>
                <textarea name="negotiation_notes" rows="2" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-800">{{ old('negotiation_notes', $shipment->negotiation_notes) }}</textarea>
            </div>
        </div>

        <div class="flex justify-end space-x-3">
            <a href="{{ route('bulky-shipments.show', $shipment->id) }}" class="px-5 py-3 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-700 font-bold text-xs transition">
                Batal
            </a>
            <button type="submit" class="px-6 py-3 rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-black text-xs shadow-lg shadow-amber-500/30 transition flex items-center space-x-2">
                <i class="fa-solid fa-floppy-disk"></i>
                <span>Simpan Perubahan Bulky</span>
            </button>
        </div>
    </form>
</div>

@push('scripts')
<script>
    function recalculateBulky() {
        const qty = Math.max(1, parseInt(document.getElementById('qtyKoliInput').value) || 1);
        const l = parseFloat(document.getElementById('lengthCmInput').value) || 0;
        const w = parseFloat(document.getElementById('widthCmInput').value) || 0;
        const h = parseFloat(document.getElementById('heightCmInput').value) || 0;

        const cbm = ((l * w * h) / 1000000) * qty;
        const volWt = ((l * w * h) / 4000) * qty;

        document.getElementById('previewDimText').innerText = `${l} x ${w} x ${h} cm` + (qty > 1 ? ` (${qty} Koli)` : '');
        document.getElementById('previewCbmText').innerText = cbm.toFixed(3) + ' m³';
        document.getElementById('previewVolWtText').innerText = volWt.toFixed(1) + ' kg';

        const nego = parseFloat(document.getElementById('negotiatedPriceInput').value) || 0;
        const extra = parseFloat(document.getElementById('extraFeeInput').value) || 0;
        const ins = parseFloat(document.getElementById('insuranceFeeInput').value) || 0;
        const total = nego + extra + ins;

        document.getElementById('previewGrandTotal').innerText = 'Rp ' + total.toLocaleString('id-ID');
    }

    document.addEventListener('DOMContentLoaded', recalculateBulky);
</script>
@endpush
@endsection
