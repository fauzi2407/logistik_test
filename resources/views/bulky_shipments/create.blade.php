@extends('layouts.app')

@section('title', 'Buat Pengiriman Bulky (Harga Nego)')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <!-- Header -->
    <div class="p-6 rounded-2xl bg-white border border-slate-200/80 shadow-sm flex items-center justify-between">
        <div>
            <div class="inline-flex items-center space-x-1.5 px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-black uppercase tracking-wider mb-1">
                <i class="fa-solid fa-handshake"></i>
                <span>Non-Pricelist • Tarif Kesepakatan Nego</span>
            </div>
            <h2 class="text-xl font-extrabold text-slate-900 tracking-tight">Form Pengiriman Bulky Baru</h2>
            <p class="text-xs text-slate-500 mt-0.5">Untuk pengiriman barang berat & berdimensi besar. Harga ditetapkan langsung berdasarkan kesepakatan (nego), tidak mengikuti pricelist reguler.</p>
        </div>
        <a href="{{ route('bulky-shipments.index') }}" class="text-xs font-bold text-slate-500 hover:text-slate-700 shrink-0">
            <i class="fa-solid fa-arrow-left mr-1"></i> Kembali
        </a>
    </div>

    <form action="{{ route('bulky-shipments.store') }}" method="POST" class="space-y-6">
        @csrf

        <!-- Customer Selector -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm space-y-3">
            <h3 class="text-xs font-extrabold text-slate-900 uppercase tracking-wider">1. Pilih Customer Pengirim *</h3>
            <select name="customer_id" id="customerSelect" onchange="onCustomerSelectChange(this)" required class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-xs font-semibold text-slate-800">
                <option value="">-- Pilih Customer --</option>
                @foreach($customers as $c)
                    <option value="{{ $c->id }}"
                        {{ old('customer_id') == $c->id ? 'selected' : '' }}
                        data-name="{{ $c->company_name ?: $c->name }}"
                        data-phone="{{ $c->phone }}"
                        data-province="{{ $c->province }}"
                        data-city="{{ $c->city }}"
                        data-district="{{ $c->district }}"
                        data-subdistrict="{{ $c->subdistrict }}"
                        data-postal="{{ $c->postal_code }}"
                        data-address="{{ $c->address }}">
                        {{ $c->name }} ({{ $c->company_name ?? $c->city }})
                    </option>
                @endforeach
            </select>
        </div>

        <!-- Hubs, Courier & Vehicle -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm space-y-4">
            <h3 class="text-xs font-extrabold text-slate-900 uppercase tracking-wider">2. Transit Hub, Kurir & Armada Pengangkut</h3>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Hub Asal *</label>
                    <select name="origin_hub_id" required class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-800">
                        @foreach($hubs as $h)
                            <option value="{{ $h->id }}" {{ old('origin_hub_id') == $h->id ? 'selected' : '' }}>{{ $h->name }} ({{ $h->city }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Hub Tujuan *</label>
                    <select name="destination_hub_id" required class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-800">
                        @foreach($hubs as $h)
                            <option value="{{ $h->id }}" {{ old('destination_hub_id') ? (old('destination_hub_id') == $h->id ? 'selected' : '') : ($loop->index == 1 ? 'selected' : '') }}>{{ $h->name }} ({{ $h->city }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Kurir / Driver (Opsional)</label>
                    <select name="courier_id" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-800">
                        <option value="">-- Ditugaskan Nanti --</option>
                        @foreach($couriers as $cr)
                            <option value="{{ $cr->id }}" {{ old('courier_id') == $cr->id ? 'selected' : '' }}>{{ $cr->name }} ({{ $cr->courier_code }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Armada / Truk (Opsional)</label>
                    <select name="vehicle_id" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-800">
                        <option value="">-- Pilih Armada --</option>
                        @foreach($vehicles as $v)
                            <option value="{{ $v->id }}" {{ old('vehicle_id') == $v->id ? 'selected' : '' }}>{{ $v->plate_number }} ({{ $v->vehicle_type }})</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <!-- Sender & Recipient -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Sender -->
            <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm space-y-3">
                <h3 class="text-xs font-extrabold text-slate-900 uppercase tracking-wider">3. Data Pengirim & Wilayah Asal</h3>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Nama Pengirim *</label>
                    <input type="text" name="sender_name" id="senderNameInput" value="{{ old('sender_name') }}" required class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-800">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">No. HP Pengirim *</label>
                    <input type="text" name="sender_phone" id="senderPhoneInput" value="{{ old('sender_phone') }}" required class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-800">
                </div>

                <div class="grid grid-cols-2 gap-2 text-xs">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Provinsi Asal</label>
                        <input type="text" onkeyup="filterSelectOptions(this, 'senderProvSelect')" placeholder="Cari..." class="w-full px-2 py-1 mb-1 rounded-lg border border-slate-200 text-[11px]">
                        <select name="sender_province" id="senderProvSelect" onchange="onSenderProvChange(this.value)" class="w-full px-2.5 py-2 rounded-xl border border-slate-300 font-semibold text-slate-800">
                            <option value="">-- Pilih Provinsi --</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Kota / Kab Asal *</label>
                        <input type="text" onkeyup="filterSelectOptions(this, 'senderCitySelect')" placeholder="Cari..." class="w-full px-2 py-1 mb-1 rounded-lg border border-slate-200 text-[11px]">
                        <select name="sender_city" id="senderCitySelect" onchange="onSenderCityChange(this.value)" required class="w-full px-2.5 py-2 rounded-xl border border-slate-300 font-bold text-indigo-700">
                            <option value="">-- Pilih Kota/Kab --</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-2 text-xs">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Kecamatan</label>
                        <select name="sender_district" id="senderDistSelect" onchange="onSenderDistChange(this.value)" class="w-full px-2.5 py-2 rounded-xl border border-slate-300 font-semibold text-slate-800">
                            <option value="">-- Pilih --</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Kelurahan</label>
                        <select name="sender_subdistrict" id="senderSubdistSelect" onchange="onSenderSubdistChange(this.value)" class="w-full px-2.5 py-2 rounded-xl border border-slate-300 font-semibold text-slate-800">
                            <option value="">-- Pilih --</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Kode Pos</label>
                        <input type="text" name="sender_postal_code" id="senderPostalInput" value="{{ old('sender_postal_code') }}" placeholder="12430" class="w-full px-2.5 py-2 rounded-xl border border-slate-300 font-bold text-indigo-600">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Alamat Lengkap Pengirim *</label>
                    <textarea name="sender_address" id="senderAddressInput" rows="2" required class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-800" placeholder="Alamat gudang / lokasi muat barang...">{{ old('sender_address') }}</textarea>
                </div>
            </div>

            <!-- Recipient -->
            <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm space-y-3">
                <h3 class="text-xs font-extrabold text-slate-900 uppercase tracking-wider">4. Data Penerima & Wilayah Tujuan</h3>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Nama Penerima *</label>
                    <input type="text" name="recipient_name" value="{{ old('recipient_name') }}" required class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-800">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">No. HP Penerima *</label>
                    <input type="text" name="recipient_phone" value="{{ old('recipient_phone') }}" required class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-800">
                </div>

                <div class="grid grid-cols-2 gap-2 text-xs">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Provinsi Tujuan</label>
                        <input type="text" onkeyup="filterSelectOptions(this, 'recipientProvSelect')" placeholder="Cari..." class="w-full px-2 py-1 mb-1 rounded-lg border border-slate-200 text-[11px]">
                        <select name="recipient_province" id="recipientProvSelect" onchange="onRecipientProvChange(this.value)" class="w-full px-2.5 py-2 rounded-xl border border-slate-300 font-semibold text-slate-800">
                            <option value="">-- Pilih Provinsi --</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Kota / Kab Tujuan *</label>
                        <input type="text" onkeyup="filterSelectOptions(this, 'recipientCitySelect')" placeholder="Cari..." class="w-full px-2 py-1 mb-1 rounded-lg border border-slate-200 text-[11px]">
                        <select name="recipient_city" id="recipientCitySelect" onchange="onRecipientCityChange(this.value)" required class="w-full px-2.5 py-2 rounded-xl border border-slate-300 font-bold text-indigo-700">
                            <option value="">-- Pilih Kota/Kab --</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-2 text-xs">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Kecamatan</label>
                        <select name="recipient_district" id="recipientDistSelect" onchange="onRecipientDistChange(this.value)" class="w-full px-2.5 py-2 rounded-xl border border-slate-300 font-semibold text-slate-800">
                            <option value="">-- Pilih --</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Kelurahan</label>
                        <select name="recipient_subdistrict" id="recipientSubdistSelect" onchange="onRecipientSubdistChange(this.value)" class="w-full px-2.5 py-2 rounded-xl border border-slate-300 font-semibold text-slate-800">
                            <option value="">-- Pilih --</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Kode Pos</label>
                        <input type="text" name="recipient_postal_code" id="recipientPostalInput" value="{{ old('recipient_postal_code') }}" placeholder="40135" class="w-full px-2.5 py-2 rounded-xl border border-slate-300 font-bold text-indigo-600">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Alamat Lengkap Penerima *</label>
                    <textarea name="recipient_address" rows="2" required class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-800" placeholder="Alamat tujuan bongkar barang...">{{ old('recipient_address') }}</textarea>
                </div>
            </div>
        </div>

        <!-- Spesifikasi Barang Bulky (Berat & Dimensi Besar) -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div>
                    <h3 class="text-xs font-extrabold text-slate-900 uppercase tracking-wider">
                        <i class="fa-solid fa-cube text-amber-500 mr-1.5"></i> 5. Spesifikasi Barang Bulky (Berat & Dimensi Besar)
                    </h3>
                    <p class="text-[11px] text-slate-500 mt-0.5">Masukkan ukuran dimensi per koli/unit; sistem menghitung estimasi total volume (CBM) & berat volumetrik sebagai referensi operasional.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Nama / Deskripsi Barang Bulky *</label>
                    <input type="text" name="item_description" value="{{ old('item_description') }}" required placeholder="Contoh: Mesin Kompresor Industri / 4 Palet Material Bangunan / Sofa Set" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-xs font-semibold text-slate-800">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">No. PO / Kontrak B2B (Opsional)</label>
                    <input type="text" name="po_reference" value="{{ old('po_reference') }}" placeholder="Contoh: PO-2026-0881" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-xs font-mono font-bold text-slate-800">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Jumlah Koli / Palet / Unit *</label>
                    <input type="number" name="qty_koli" id="qtyKoliInput" value="{{ old('qty_koli', 1) }}" min="1" required oninput="recalculateBulky()" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-xs font-black text-slate-900">
                </div>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Berat Aktual Total (kg) *</label>
                    <input type="number" name="weight_kg" id="weightKgInput" value="{{ old('weight_kg', 50) }}" min="0.1" step="0.1" required oninput="recalculateBulky()" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-xs font-black text-indigo-700">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Panjang / P (cm) *</label>
                    <input type="number" name="length_cm" id="lengthCmInput" value="{{ old('length_cm', 100) }}" min="1" step="0.1" required oninput="recalculateBulky()" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-xs font-bold text-slate-800">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Lebar / L (cm) *</label>
                    <input type="number" name="width_cm" id="widthCmInput" value="{{ old('width_cm', 100) }}" min="1" step="0.1" required oninput="recalculateBulky()" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-xs font-bold text-slate-800">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Tinggi / T (cm) *</label>
                    <input type="number" name="height_cm" id="heightCmInput" value="{{ old('height_cm', 100) }}" min="1" step="0.1" required oninput="recalculateBulky()" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-xs font-bold text-slate-800">
                </div>
            </div>

            <!-- Live Dimension Metrics Preview -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 p-4 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                <div>
                    <div class="text-[10px] font-bold text-slate-400 uppercase">Ringkasan Dimensi</div>
                    <div class="font-mono font-black text-slate-800 mt-0.5" id="previewDimText">100 x 100 x 100 cm</div>
                </div>
                <div>
                    <div class="text-[10px] font-bold text-slate-400 uppercase">Estimasi Total Volume (CBM)</div>
                    <div class="font-mono font-black text-indigo-700 mt-0.5" id="previewCbmText">1.000 m³</div>
                </div>
                <div>
                    <div class="text-[10px] font-bold text-slate-400 uppercase">Berat Volumetrik (P×L×T / 4000)</div>
                    <div class="font-mono font-black text-amber-700 mt-0.5" id="previewVolWtText">250.0 kg</div>
                </div>
            </div>
        </div>

        <!-- Penetapan Harga Nego (Non-Pricelist) -->
        <div class="bg-white p-6 rounded-2xl border-2 border-amber-300 shadow-sm space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between border-b border-amber-100 pb-3 gap-2">
                <div>
                    <h3 class="text-xs font-extrabold text-amber-900 uppercase tracking-wider flex items-center">
                        <i class="fa-solid fa-handshake text-amber-600 mr-1.5"></i> 6. Penetapan Harga Nego (Tidak Mengikuti Pricelist)
                    </h3>
                    <p class="text-[11px] text-amber-700 mt-0.5">Masukkan harga kesepakatan secara manual. Sistem tidak akan menimpa harga ini dengan tarif pricelist.</p>
                </div>
                <span class="px-3 py-1 rounded-full bg-amber-100 text-amber-800 text-[10px] font-black uppercase self-start">MANUAL DEAL / NEGO</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Harga Nego Disepakati (Rp) *</label>
                    <input type="number" name="negotiated_price" id="negotiatedPriceInput" value="{{ old('negotiated_price', 0) }}" min="0" step="1000" required oninput="recalculateBulky()" class="w-full px-3 py-2.5 rounded-xl border-2 border-amber-400 bg-amber-50/40 text-sm font-black text-emerald-700">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Biaya Tambahan (Rp)</label>
                    <input type="number" name="extra_fee" id="extraFeeInput" value="{{ old('extra_fee', 0) }}" min="0" step="1000" oninput="recalculateBulky()" placeholder="Packing / Forklift / TKBM" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-xs font-bold text-slate-800">
                    <p class="text-[10px] text-slate-400 mt-0.5">Opsional: packing kayu, bongkar muat, forklift.</p>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Biaya Asuransi (Rp)</label>
                    <input type="number" name="insurance_fee" id="insuranceFeeInput" value="{{ old('insurance_fee', 0) }}" min="0" step="1000" oninput="recalculateBulky()" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-xs font-bold text-slate-800">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Nilai Barang (Opsional)</label>
                    <input type="number" name="declared_value" value="{{ old('declared_value', 0) }}" min="0" step="1000" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-xs font-semibold text-slate-800">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Metode Pembayaran *</label>
                    <select name="payment_method" required class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-xs font-bold text-slate-800">
                        <option value="Transfer" {{ old('payment_method', 'Transfer') == 'Transfer' ? 'selected' : '' }}>Transfer Bank</option>
                        <option value="Cash" {{ old('payment_method') == 'Cash' ? 'selected' : '' }}>Cash / Tunai</option>
                        <option value="COD" {{ old('payment_method') == 'COD' ? 'selected' : '' }}>COD (Bayar di Tujuan)</option>
                        <option value="TOP" {{ old('payment_method') == 'TOP' ? 'selected' : '' }}>TOP / Termin Invoice</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Status Pembayaran *</label>
                    <select name="payment_status" required class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-xs font-bold text-slate-800">
                        <option value="Pending" {{ old('payment_status', 'Pending') == 'Pending' ? 'selected' : '' }}>Pending (Belum Lunas)</option>
                        <option value="Paid" {{ old('payment_status') == 'Paid' ? 'selected' : '' }}>Paid (Lunas)</option>
                    </select>
                </div>
                <div class="p-3.5 rounded-xl bg-slate-900 text-white flex flex-col justify-center">
                    <div class="text-[10px] font-bold text-amber-300 uppercase tracking-wider">Total Tagihan Nego Akhir</div>
                    <div class="text-xl font-black text-emerald-400 font-mono mt-0.5" id="previewGrandTotal">Rp 0</div>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Catatan Negosiasi & Instruksi Khusus</label>
                <textarea name="negotiation_notes" rows="2" placeholder="Contoh: Deal harga Rp 2.500.000 via Pak Budi (Sales), sudah termasuk tenaga bongkar 2 orang & terpal..." class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-800">{{ old('negotiation_notes') }}</textarea>
            </div>

            <!-- Dokumen B2B: Surat Jalan (SJ) & Invoice Otomatis -->
            <div class="p-4 rounded-xl bg-indigo-50/70 border border-indigo-200 space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <div class="text-xs font-extrabold text-indigo-900 uppercase tracking-wider flex items-center">
                            <i class="fa-solid fa-file-invoice-dollar text-indigo-600 mr-1.5"></i> Dokumen B2B: Surat Jalan (SJ) & Invoice Penagihan
                        </div>
                        <p class="text-[11px] text-indigo-700 mt-0.5">Surat Jalan (DO/SJ) otomatis diterbitkan. Centang opsi di bawah untuk langsung menerbitkan Invoice B2B.</p>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full bg-indigo-100 text-indigo-800 text-[10px] font-black uppercase self-start">AUTO SJ + INVOICE</span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-3 items-end">
                    <div>
                        <label class="inline-flex items-center space-x-2 text-xs font-bold text-slate-800 cursor-pointer">
                            <input type="hidden" name="auto_create_invoice" value="0">
                            <input type="checkbox" name="auto_create_invoice" id="autoCreateInvoiceChk" value="1" {{ old('auto_create_invoice', '1') == '1' ? 'checked' : '' }} onchange="toggleInvoiceOptions(this.checked)" class="rounded border-indigo-400 text-indigo-600 focus:ring-indigo-500">
                            <span>Otomatis Terbitkan Invoice B2B</span>
                        </label>
                    </div>
                    <div id="invoiceDueDateWrap">
                        <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">Jatuh Tempo Invoice (TOP)</label>
                        <input type="date" name="invoice_due_date" value="{{ old('invoice_due_date', date('Y-m-d', strtotime('+14 days'))) }}" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white text-xs font-semibold text-slate-800">
                    </div>
                    <div id="invoicePpnWrap">
                        <label class="inline-flex items-center space-x-2 text-xs font-bold text-indigo-800 cursor-pointer bg-white px-3 py-2 rounded-xl border border-indigo-200 w-full">
                            <input type="checkbox" name="include_ppn" id="includePpnChk" value="1" {{ old('include_ppn') ? 'checked' : '' }} onchange="recalculateBulky()" class="rounded border-indigo-400 text-indigo-600">
                            <span>Tambah PPN 11% di Invoice</span>
                        </label>
                    </div>
                </div>
            </div>
        </div>

        <div class="flex justify-end space-x-3">
            <a href="{{ route('bulky-shipments.index') }}" class="px-5 py-3 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-700 font-bold text-xs transition">
                Batal
            </a>
            <button type="submit" class="px-6 py-3 rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-black text-xs shadow-lg shadow-amber-500/30 transition flex items-center space-x-2">
                <i class="fa-solid fa-boxes-packing"></i>
                <span>Terbitkan Pengiriman Bulky (Harga Nego)</span>
            </button>
        </div>
    </form>
</div>

@push('scripts')
<script>
    function filterSelectOptions(inputElem, selectId) {
        const filter = inputElem.value.toLowerCase();
        const select = document.getElementById(selectId);
        if (!select) return;
        Array.from(select.options).forEach(opt => {
            if (opt.value === '') { opt.style.display = ''; return; }
            opt.style.display = opt.text.toLowerCase().includes(filter) ? '' : 'none';
        });
    }

    function initSenderRegions(targetProv = null, targetCity = null, targetDist = null, targetSubdist = null) {
        const provSelect = document.getElementById('senderProvSelect');
        if (!provSelect) return;
        provSelect.innerHTML = '<option value="">-- Pilih Provinsi --</option>';

        fetch("{{ route('api.provinces') }}")
            .then(res => res.json())
            .then(provinces => {
                provinces.forEach(p => {
                    const opt = document.createElement('option');
                    opt.value = p.name;
                    opt.dataset.id = p.id;
                    opt.textContent = p.name;
                    provSelect.appendChild(opt);
                });
                if (targetProv) {
                    const found = Array.from(provSelect.options).find(o => o.value.toLowerCase().includes(targetProv.toLowerCase()));
                    if (found) provSelect.value = found.value;
                } else if (provinces.length > 0) {
                    const dki = Array.from(provSelect.options).find(o => o.value.includes('DKI Jakarta'));
                    provSelect.value = dki ? dki.value : provinces[0].name;
                }
                onSenderProvChange(provSelect.value, targetCity, targetDist, targetSubdist);
            });
    }

    function onSenderProvChange(provName, targetCity = null, targetDist = null, targetSubdist = null) {
        const provSelect = document.getElementById('senderProvSelect');
        const citySelect = document.getElementById('senderCitySelect');
        const selectedOpt = Array.from(provSelect.options).find(o => o.value === provName);
        const provId = selectedOpt ? selectedOpt.dataset.id : null;

        citySelect.innerHTML = '<option value="">-- Pilih Kota/Kab --</option>';
        if (!provId) return;

        fetch(`/api/cities/${provId}`)
            .then(res => res.json())
            .then(cities => {
                cities.forEach(c => {
                    const opt = document.createElement('option');
                    opt.value = c.name;
                    opt.dataset.id = c.id;
                    opt.textContent = c.name;
                    citySelect.appendChild(opt);
                });
                if (targetCity) {
                    const found = Array.from(citySelect.options).find(o => o.value.toLowerCase().includes(targetCity.toLowerCase()));
                    if (found) citySelect.value = found.value;
                } else if (cities.length > 0) {
                    citySelect.value = cities[0].name;
                }
                onSenderCityChange(citySelect.value, targetDist, targetSubdist);
            });
    }

    function onSenderCityChange(cityName, targetDist = null, targetSubdist = null) {
        const citySelect = document.getElementById('senderCitySelect');
        const distSelect = document.getElementById('senderDistSelect');
        const selectedOpt = Array.from(citySelect.options).find(o => o.value === cityName);
        const cityId = selectedOpt ? selectedOpt.dataset.id : null;

        distSelect.innerHTML = '<option value="">-- Pilih --</option>';
        if (!cityId) return;

        fetch(`/api/districts/${cityId}`)
            .then(res => res.json())
            .then(districts => {
                districts.forEach(d => {
                    const opt = document.createElement('option');
                    opt.value = d.name;
                    opt.dataset.id = d.id;
                    opt.textContent = d.name;
                    distSelect.appendChild(opt);
                });
                if (targetDist) {
                    const found = Array.from(distSelect.options).find(o => o.value.toLowerCase().includes(targetDist.toLowerCase()));
                    if (found) distSelect.value = found.value;
                }
                onSenderDistChange(distSelect.value, targetSubdist);
            });
    }

    function onSenderDistChange(distName, targetSubdist = null) {
        const distSelect = document.getElementById('senderDistSelect');
        const subdistSelect = document.getElementById('senderSubdistSelect');
        const selectedOpt = Array.from(distSelect.options).find(o => o.value === distName);
        const distId = selectedOpt ? selectedOpt.dataset.id : null;

        subdistSelect.innerHTML = '<option value="">-- Pilih --</option>';
        if (!distId) return;

        fetch(`/api/subdistricts/${distId}`)
            .then(res => res.json())
            .then(subdistricts => {
                subdistricts.forEach(sd => {
                    const opt = document.createElement('option');
                    opt.value = sd.name;
                    opt.dataset.postal = sd.postal_code;
                    opt.textContent = sd.name;
                    subdistSelect.appendChild(opt);
                });
                if (targetSubdist) {
                    const found = Array.from(subdistSelect.options).find(o => o.value.toLowerCase().includes(targetSubdist.toLowerCase()));
                    if (found) subdistSelect.value = found.value;
                }
                onSenderSubdistChange(subdistSelect.value);
            });
    }

    function onSenderSubdistChange(subdistName) {
        const subdistSelect = document.getElementById('senderSubdistSelect');
        const postalInput = document.getElementById('senderPostalInput');
        const selectedOpt = Array.from(subdistSelect.options).find(o => o.value === subdistName);
        if (selectedOpt && selectedOpt.dataset.postal) {
            postalInput.value = selectedOpt.dataset.postal;
        }
    }

    function initRecipientRegions(targetProv = null, targetCity = null, targetDist = null, targetSubdist = null) {
        const provSelect = document.getElementById('recipientProvSelect');
        if (!provSelect) return;
        provSelect.innerHTML = '<option value="">-- Pilih Provinsi --</option>';

        fetch("{{ route('api.provinces') }}")
            .then(res => res.json())
            .then(provinces => {
                provinces.forEach(p => {
                    const opt = document.createElement('option');
                    opt.value = p.name;
                    opt.dataset.id = p.id;
                    opt.textContent = p.name;
                    provSelect.appendChild(opt);
                });
                if (targetProv) {
                    const found = Array.from(provSelect.options).find(o => o.value.toLowerCase().includes(targetProv.toLowerCase()));
                    if (found) provSelect.value = found.value;
                } else if (provinces.length > 0) {
                    const jabar = Array.from(provSelect.options).find(o => o.value.includes('Jawa Barat'));
                    provSelect.value = jabar ? jabar.value : provinces[0].name;
                }
                onRecipientProvChange(provSelect.value, targetCity, targetDist, targetSubdist);
            });
    }

    function onRecipientProvChange(provName, targetCity = null, targetDist = null, targetSubdist = null) {
        const provSelect = document.getElementById('recipientProvSelect');
        const citySelect = document.getElementById('recipientCitySelect');
        const selectedOpt = Array.from(provSelect.options).find(o => o.value === provName);
        const provId = selectedOpt ? selectedOpt.dataset.id : null;

        citySelect.innerHTML = '<option value="">-- Pilih Kota/Kab --</option>';
        if (!provId) return;

        fetch(`/api/cities/${provId}`)
            .then(res => res.json())
            .then(cities => {
                cities.forEach(c => {
                    const opt = document.createElement('option');
                    opt.value = c.name;
                    opt.dataset.id = c.id;
                    opt.textContent = c.name;
                    citySelect.appendChild(opt);
                });
                if (targetCity) {
                    const found = Array.from(citySelect.options).find(o => o.value.toLowerCase().includes(targetCity.toLowerCase()));
                    if (found) citySelect.value = found.value;
                } else if (cities.length > 0) {
                    citySelect.value = cities[0].name;
                }
                onRecipientCityChange(citySelect.value, targetDist, targetSubdist);
            });
    }

    function onRecipientCityChange(cityName, targetDist = null, targetSubdist = null) {
        const citySelect = document.getElementById('recipientCitySelect');
        const distSelect = document.getElementById('recipientDistSelect');
        const selectedOpt = Array.from(citySelect.options).find(o => o.value === cityName);
        const cityId = selectedOpt ? selectedOpt.dataset.id : null;

        distSelect.innerHTML = '<option value="">-- Pilih --</option>';
        if (!cityId) return;

        fetch(`/api/districts/${cityId}`)
            .then(res => res.json())
            .then(districts => {
                districts.forEach(d => {
                    const opt = document.createElement('option');
                    opt.value = d.name;
                    opt.dataset.id = d.id;
                    opt.textContent = d.name;
                    distSelect.appendChild(opt);
                });
                if (targetDist) {
                    const found = Array.from(distSelect.options).find(o => o.value.toLowerCase().includes(targetDist.toLowerCase()));
                    if (found) distSelect.value = found.value;
                }
                onRecipientDistChange(distSelect.value, targetSubdist);
            });
    }

    function onRecipientDistChange(distName, targetSubdist = null) {
        const distSelect = document.getElementById('recipientDistSelect');
        const subdistSelect = document.getElementById('recipientSubdistSelect');
        const selectedOpt = Array.from(distSelect.options).find(o => o.value === distName);
        const distId = selectedOpt ? selectedOpt.dataset.id : null;

        subdistSelect.innerHTML = '<option value="">-- Pilih --</option>';
        if (!distId) return;

        fetch(`/api/subdistricts/${distId}`)
            .then(res => res.json())
            .then(subdistricts => {
                subdistricts.forEach(sd => {
                    const opt = document.createElement('option');
                    opt.value = sd.name;
                    opt.dataset.postal = sd.postal_code;
                    opt.textContent = sd.name;
                    subdistSelect.appendChild(opt);
                });
                if (targetSubdist) {
                    const found = Array.from(subdistSelect.options).find(o => o.value.toLowerCase().includes(targetSubdist.toLowerCase()));
                    if (found) subdistSelect.value = found.value;
                }
                onRecipientSubdistChange(subdistSelect.value);
            });
    }

    function onRecipientSubdistChange(subdistName) {
        const subdistSelect = document.getElementById('recipientSubdistSelect');
        const postalInput = document.getElementById('recipientPostalInput');
        const selectedOpt = Array.from(subdistSelect.options).find(o => o.value === subdistName);
        if (selectedOpt && selectedOpt.dataset.postal) {
            postalInput.value = selectedOpt.dataset.postal;
        }
    }

    function onCustomerSelectChange(selectElem) {
        const opt = selectElem.options[selectElem.selectedIndex];
        if (opt && opt.value !== '') {
            document.getElementById('senderNameInput').value = opt.getAttribute('data-name') || '';
            document.getElementById('senderPhoneInput').value = opt.getAttribute('data-phone') || '';
            document.getElementById('senderAddressInput').value = opt.getAttribute('data-address') || '';
            const postal = opt.getAttribute('data-postal');
            if (postal) document.getElementById('senderPostalInput').value = postal;

            initSenderRegions(
                opt.getAttribute('data-province'),
                opt.getAttribute('data-city'),
                opt.getAttribute('data-district'),
                opt.getAttribute('data-subdistrict')
            );
        }
    }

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
        const subtotal = nego + extra + ins;
        const autoInv = document.getElementById('autoCreateInvoiceChk') && document.getElementById('autoCreateInvoiceChk').checked;
        const ppn = (autoInv && document.getElementById('includePpnChk') && document.getElementById('includePpnChk').checked) ? Math.round(subtotal * 0.11) : 0;
        const total = subtotal + ppn;

        document.getElementById('previewGrandTotal').innerText = 'Rp ' + total.toLocaleString('id-ID') + (ppn > 0 ? ' (incl. PPN)' : '');
    }

    function toggleInvoiceOptions(enabled) {
        const dueWrap = document.getElementById('invoiceDueDateWrap');
        const ppnWrap = document.getElementById('invoicePpnWrap');
        if (dueWrap) dueWrap.style.opacity = enabled ? '1' : '0.4';
        if (ppnWrap) ppnWrap.style.opacity = enabled ? '1' : '0.4';
        recalculateBulky();
    }

    document.addEventListener('DOMContentLoaded', function() {
        initSenderRegions(@json(old('sender_province')), @json(old('sender_city')), @json(old('sender_district')), @json(old('sender_subdistrict')));
        initRecipientRegions(@json(old('recipient_province')), @json(old('recipient_city')), @json(old('recipient_district')), @json(old('recipient_subdistrict')));
        recalculateBulky();
    });
</script>
@endpush
@endsection
