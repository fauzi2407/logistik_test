<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }} - {{ $company['name'] }}</title>
    <style>
        @page {
            size: A4 {{ $orientation ?? 'landscape' }};
            margin: 12mm;
        }
        * { box-sizing: border-box; }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 10px;
            color: #1e293b;
            margin: 0;
            padding: 18px;
            background: #f8fafc;
        }
        .sheet {
            background: #ffffff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 12px rgba(15, 23, 42, 0.08);
        }
        .toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 14px;
            padding: 10px 14px;
            background: #1e293b;
            color: #fff;
            border-radius: 8px;
        }
        .toolbar-btn {
            border: none;
            padding: 7px 14px;
            border-radius: 6px;
            font-weight: bold;
            font-size: 11px;
            cursor: pointer;
            margin-left: 6px;
        }
        .btn-print { background: #e11d48; color: #fff; }
        .btn-close { background: #475569; color: #fff; }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 10px;
            margin-bottom: 12px;
        }
        .brand { display: flex; align-items: center; gap: 10px; }
        .brand img { height: 40px; width: auto; max-width: 110px; object-fit: contain; }
        .brand-name { font-size: 15px; font-weight: 800; color: #0f172a; text-transform: uppercase; }
        .brand-meta { font-size: 9px; color: #475569; margin-top: 2px; }
        .report-title { font-size: 14px; font-weight: 800; text-align: right; text-transform: uppercase; color: #0f172a; }
        .report-meta { font-size: 9px; color: #475569; text-align: right; margin-top: 3px; }
        .filter-bar {
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 6px 10px;
            margin-bottom: 12px;
            font-size: 9px;
            color: #334155;
        }
        table { width: 100%; border-collapse: collapse; }
        th, td {
            border: 1px solid #cbd5e1;
            padding: 5px 6px;
            text-align: left;
            vertical-align: top;
            word-break: break-word;
        }
        th {
            background: #1e293b;
            color: #ffffff;
            font-size: 9px;
            font-weight: 700;
            text-transform: uppercase;
        }
        tbody tr:nth-child(even) { background: #f8fafc; }
        .footer {
            margin-top: 12px;
            display: flex;
            justify-content: space-between;
            font-size: 9px;
            color: #64748b;
            border-top: 1px solid #e2e8f0;
            padding-top: 8px;
        }
        @media print {
            body { background: #fff; padding: 0; }
            .sheet { box-shadow: none; padding: 0; border-radius: 0; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    <div class="toolbar no-print">
        <div style="font-size: 12px; font-weight: bold;">
            Pratinjau Export PDF — {{ $title }} ({{ count($rows) }} data)
        </div>
        <div>
            <button onclick="window.print()" class="toolbar-btn btn-print">Cetak / Simpan PDF</button>
            <button onclick="window.close()" class="toolbar-btn btn-close">Tutup</button>
        </div>
    </div>

    <div class="sheet">
        <div class="header">
            <div class="brand">
                @if(!empty($company['logo']))
                    <img src="{{ asset($company['logo']) }}" alt="{{ $company['name'] }}">
                @endif
                <div>
                    <div class="brand-name">{{ $company['name'] }}</div>
                    @if(!empty($company['tagline']))
                        <div class="brand-meta">{{ $company['tagline'] }}</div>
                    @endif
                    @if(!empty($company['address']))
                        <div class="brand-meta">{{ $company['address'] }}</div>
                    @endif
                    @if(!empty($company['phone']) || !empty($company['email']))
                        <div class="brand-meta">
                            @if(!empty($company['phone']))Telp: {{ $company['phone'] }}@endif
                            @if(!empty($company['phone']) && !empty($company['email'])) • @endif
                            @if(!empty($company['email']))Email: {{ $company['email'] }}@endif
                        </div>
                    @endif
                </div>
            </div>
            <div>
                <div class="report-title">{{ $title }}</div>
                <div class="report-meta">Dicetak: {{ $generatedAt }}</div>
                <div class="report-meta">Total Baris: <strong>{{ number_format(count($rows), 0, ',', '.') }}</strong></div>
            </div>
        </div>

        @php
            $activeMeta = array_filter($meta ?? [], fn($v) => $v !== null && $v !== '');
        @endphp
        @if(!empty($activeMeta))
            <div class="filter-bar">
                <strong>Filter Aktif:</strong>
                @foreach($activeMeta as $k => $v)
                    <span style="margin-right: 10px;">{{ $k }}: <strong>{{ $v }}</strong></span>
                @endforeach
            </div>
        @endif

        <table>
            <thead>
                <tr>
                    @foreach($headers as $header)
                        <th>{{ $header }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $row)
                    <tr>
                        @foreach($row as $cell)
                            <td>{{ $cell }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ max(1, count($headers)) }}" style="text-align: center; padding: 16px; color: #64748b;">
                            Tidak ada data untuk ditampilkan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="footer">
            <div>{{ $company['name'] }} — Dokumen dihasilkan otomatis dari sistem</div>
            <div>{{ $generatedAt }}</div>
        </div>
    </div>
</body>
</html>
