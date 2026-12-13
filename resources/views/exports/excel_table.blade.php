<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; font-size: 11px; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #94a3b8; padding: 6px 8px; vertical-align: top; }
        th { background-color: #1e293b; color: #ffffff; font-weight: bold; text-align: left; }
        .text-cell { mso-number-format: "\@"; }
        .meta { font-size: 10px; color: #475569; }
    </style>
</head>
<body>
    <table>
        <tr>
            <td colspan="{{ max(1, count($headers)) }}" style="border: none; font-size: 15px; font-weight: bold; color: #1e293b;">
                {{ strtoupper($company['name']) }}
            </td>
        </tr>
        @if(!empty($company['address']))
        <tr>
            <td colspan="{{ max(1, count($headers)) }}" style="border: none; font-size: 10px; color: #475569;">
                {{ $company['address'] }}
                @if(!empty($company['phone'])) | Telp: {{ $company['phone'] }} @endif
                @if(!empty($company['email'])) | Email: {{ $company['email'] }} @endif
            </td>
        </tr>
        @endif
        <tr>
            <td colspan="{{ max(1, count($headers)) }}" style="border: none; font-size: 13px; font-weight: bold; padding-top: 8px;">
                {{ $title }}
            </td>
        </tr>
        <tr>
            <td colspan="{{ max(1, count($headers)) }}" style="border: none; font-size: 10px; color: #64748b; padding-bottom: 8px;">
                Dicetak: {{ $generatedAt }} | Total Data: {{ count($rows) }} baris
                @foreach($meta as $k => $v)
                    @if($v !== null && $v !== '')
                        | {{ $k }}: {{ $v }}
                    @endif
                @endforeach
            </td>
        </tr>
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
                        <td class="text-cell">{{ $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ max(1, count($headers)) }}" style="text-align: center; color: #64748b;">Tidak ada data.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
