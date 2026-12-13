<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    @php
        $appName = \App\Models\AppSetting::get('app_name', 'ANTARAN WARGA EKSPRESS');
        $appTagline = \App\Models\AppSetting::get('app_tagline', 'CEPAT • AMAN • TERPERCAYA');
        $appPhone = \App\Models\AppSetting::get('company_phone', '');
        $appEmail = \App\Models\AppSetting::get('company_email', '');
        $appAddress = \App\Models\AppSetting::get('company_address', 'Jalan Kramat Pangeran Syarief No.13 Rt. 001 Rw. 08, Kel. Lubang Buaya, Kec. Cipayung, Jakarta Timur');
        $appLogoUrl = \App\Models\AppSetting::get('app_logo_url', null);
    @endphp
    <title>Surat Jalan & Nota Bulky - {{ $shipment->tracking_number }}</title>
    <style>
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; font-size: 11px; color: #1e293b; margin: 20px; }
        .header-table { width: 100%; border-collapse: collapse; margin-bottom: 18px; border-bottom: 2px solid #1e293b; padding-bottom: 12px; }
        .brand-wrap { display: flex; align-items: center; gap: 10px; }
        .brand-logo { height: 46px; width: auto; max-width: 120px; object-fit: contain; }
        .logo { font-size: 18px; font-weight: bold; color: #b45309; text-transform: uppercase; }
        .doc-title { font-size: 15px; font-weight: bold; text-align: right; text-transform: uppercase; }
        .badge-nego { display: inline-block; background: #fef3c7; color: #92400e; border: 1px solid #f59e0b; padding: 2px 8px; border-radius: 4px; font-size: 9px; font-weight: bold; text-transform: uppercase; margin-top: 4px; }
        .grid-table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .grid-table td { width: 50%; vertical-align: top; border: 1px solid #cbd5e1; padding: 10px; background: #f8fafc; }
        .items-table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        .items-table th, .items-table td { border: 1px solid #cbd5e1; padding: 7px 8px; text-align: left; }
        .items-table th { background: #f1f5f9; font-weight: bold; text-transform: uppercase; font-size: 9px; }
        .price-box { width: 55%; margin-left: auto; border-collapse: collapse; margin-bottom: 20px; }
        .price-box td { border: 1px solid #cbd5e1; padding: 6px 10px; }
        .notes-box { background: #fffbeb; border: 1px solid #fcd34d; padding: 10px; border-radius: 4px; margin-bottom: 20px; }
        .signature-table { width: 100%; margin-top: 30px; text-align: center; }
        .signature-space { height: 52px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom: 16px; text-align: right;">
        <button onclick="window.print()" style="background: #d97706; color: white; border: none; padding: 8px 16px; font-weight: bold; border-radius: 4px; cursor: pointer;">
            🖨️ Cetak Surat Jalan & Nota Pengiriman Bulky
        </button>
    </div>

    <table class="header-table">
        <tr>
            <td style="padding-bottom: 10px;">
                <div class="brand-wrap">
                    @if($appLogoUrl)
                        <img src="{{ asset($appLogoUrl) }}" alt="{{ $appName }}" class="brand-logo">
                    @endif
                    <div>
                        <div class="logo">{{ $appName }}</div>
                        @if($appTagline)<div>{{ $appTagline }}</div>@endif
                        @if($appAddress)<div>{{ $appAddress }}</div>@endif
                        @if($appPhone || $appEmail)
                            <div style="color: #475569; font-size: 10px; margin-top: 2px;">
                                @if($appPhone)Telp: {{ $appPhone }}@endif
                                @if($appPhone && $appEmail) • @endif
                                @if($appEmail)Email: {{ $appEmail }}@endif
                            </div>
                        @endif
                    </div>
                </div>
            </td>
            <td style="text-align: right; vertical-align: top; padding-bottom: 10px;">
                <div class="doc-title">SURAT JALAN & NOTA PENGIRIMAN BULKY</div>
                <div style="font-size: 14px; font-weight: bold; font-family: monospace; margin-top: 2px;">{{ $shipment->tracking_number }}</div>
                @if($shipment->deliveryOrder)
                    <div style="font-size: 11px; font-family: monospace;">No. SJ / DO: <strong>{{ $shipment->deliveryOrder->do_number }}</strong></div>
                @endif
                @if($shipment->deliveryOrder && $shipment->deliveryOrder->invoice)
                    <div style="font-size: 11px; font-family: monospace;">No. Invoice: <strong>{{ $shipment->deliveryOrder->invoice->invoice_number }}</strong></div>
                @endif
                @if($shipment->deliveryOrder && $shipment->deliveryOrder->items->first() && $shipment->deliveryOrder->items->first()->account_ref)
                    <div style="font-size: 10px; font-family: monospace;">Ref PO / Kontrak: <strong>{{ $shipment->deliveryOrder->items->first()->account_ref }}</strong></div>
                @endif
                <div>Tanggal: {{ $shipment->created_at->format('d/m/Y H:i') }} WIB</div>
                <span class="badge-nego">TARIF KESEPAKATAN (HARGA NEGO / NON-PRICELIST)</span>
            </td>
        </tr>
    </table>

    <table class="grid-table">
        <tr>
            <td>
                <div style="font-size: 9px; font-weight: bold; color: #64748b; text-transform: uppercase; margin-bottom: 4px;">PENGIRIM (SHIPPER)</div>
                <div style="font-size: 13px; font-weight: bold;">{{ $shipment->sender_name }}</div>
                <div>Telp: {{ $shipment->sender_phone }}</div>
                <div style="margin-top: 3px;">{{ $shipment->sender_address }}, {{ $shipment->sender_city }}</div>
            </td>
            <td>
                <div style="font-size: 9px; font-weight: bold; color: #64748b; text-transform: uppercase; margin-bottom: 4px;">PENERIMA (CONSIGNEE)</div>
                <div style="font-size: 13px; font-weight: bold;">{{ $shipment->recipient_name }}</div>
                <div>Telp: {{ $shipment->recipient_phone }}</div>
                <div style="margin-top: 3px;">{{ $shipment->recipient_address }}, {{ $shipment->recipient_city }}</div>
            </td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th>Deskripsi Barang Bulky</th>
                <th style="width: 70px;">Koli / Unit</th>
                <th style="width: 90px;">Berat Aktual</th>
                <th style="width: 140px;">Dimensi (P × L × T)</th>
                <th style="width: 85px;">Volume (CBM)</th>
                <th style="width: 110px;">Kurir / Armada</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><strong>{{ $shipment->item_description ?? 'Barang Bulky' }}</strong></td>
                <td style="text-align: center;">{{ $shipment->qty_koli ?? 1 }}</td>
                <td><strong>{{ number_format($shipment->weight_kg, 2, ',', '.') }} kg</strong></td>
                <td style="font-family: monospace;">{{ $shipment->dimensions ?? '-' }}</td>
                <td style="font-family: monospace;">{{ $shipment->volume_cbm ? number_format($shipment->volume_cbm, 3, ',', '.') . ' m³' : '-' }}</td>
                <td>
                    {{ $shipment->courier ? $shipment->courier->name : '-' }}
                    @if($shipment->vehicle)<br><span style="color: #64748b;">{{ $shipment->vehicle->plate_number }}</span>@endif
                </td>
            </tr>
        </tbody>
    </table>

    <table class="price-box">
        <tr>
            <td>Harga Nego Disepakati (Non-Pricelist)</td>
            <td style="text-align: right; font-weight: bold;">Rp {{ number_format($shipment->negotiated_price ?? $shipment->shipping_fee, 0, ',', '.') }}</td>
        </tr>
        @if(($shipment->extra_fee ?? 0) > 0)
            <tr>
                <td>Biaya Tambahan (Packing / Bongkar Muat / Forklift)</td>
                <td style="text-align: right;">Rp {{ number_format($shipment->extra_fee, 0, ',', '.') }}</td>
            </tr>
        @endif
        @if(($shipment->insurance_fee ?? 0) > 0)
            <tr>
                <td>Biaya Asuransi</td>
                <td style="text-align: right;">Rp {{ number_format($shipment->insurance_fee, 0, ',', '.') }}</td>
            </tr>
        @endif
        <tr style="background: #f1f5f9;">
            <td><strong>TOTAL TAGIHAN NEGO ({{ strtoupper($shipment->payment_method) }} - {{ strtoupper($shipment->payment_status) }})</strong></td>
            <td style="text-align: right; font-size: 13px; font-weight: bold; color: #047857;">Rp {{ number_format($shipment->total_amount, 0, ',', '.') }}</td>
        </tr>
    </table>

    @if($shipment->negotiation_notes)
        <div class="notes-box">
            <strong>Catatan Kesepakatan Harga & Instruksi Khusus:</strong><br>
            {{ $shipment->negotiation_notes }}
        </div>
    @endif

    <table class="signature-table">
        <tr>
            <td style="width: 33%;">
                Pengirim / Customer<br>
                <div class="signature-space"></div>
                ( {{ $shipment->sender_name }} )
            </td>
            <td style="width: 33%;">
                Operations / Admin Logistik<br>
                <div class="signature-space"></div>
                ( ______________________ )
            </td>
            <td style="width: 33%;">
                Penerima Barang<br>
                <div class="signature-space"></div>
                ( {{ $shipment->recipient_name }} )
            </td>
        </tr>
    </table>
</body>
</html>
