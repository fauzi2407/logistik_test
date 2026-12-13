@php
    $extraQuery = $extraQuery ?? [];
    $excelUrl = request()->fullUrlWithQuery(array_merge($extraQuery, ['export' => 'excel', 'page' => null]));
    $pdfUrl = request()->fullUrlWithQuery(array_merge($extraQuery, ['export' => 'pdf', 'page' => null]));
@endphp
<div class="inline-flex items-center gap-1.5">
    <a href="{{ $excelUrl }}" class="px-3 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-sm transition inline-flex items-center gap-1.5" title="Export data (sesuai filter) ke Excel">
        <i class="fa-solid fa-file-excel"></i>
        <span>Excel</span>
    </a>
    <a href="{{ $pdfUrl }}" target="_blank" class="px-3 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs shadow-sm transition inline-flex items-center gap-1.5" title="Export / Cetak PDF (sesuai filter)">
        <i class="fa-solid fa-file-pdf"></i>
        <span>PDF</span>
    </a>
</div>
