<?php

namespace App\Support;

use App\Models\AppSetting;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class TableExporter
{
    public static function perPage(Request $request, int $default = 15): int
    {
        $allowed = [10, 15, 25, 50, 100];
        $requested = (int) $request->input('per_page', $default);

        return in_array($requested, $allowed, true) ? $requested : $default;
    }

    /**
     * Handle ?export=excel or ?export=pdf on any index route.
     * Returns Response|View if export requested, or null to continue normal page rendering.
     *
     * @param  string|null  $format
     * @param  string  $title
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, mixed>>  $rows
     * @param  string  $filenamePrefix
     * @param  array<string, string>  $meta
     * @param  string  $orientation  'landscape'|'portrait'
     * @return Response|View|null
     */
    public static function handle(
        ?string $format,
        string $title,
        array $headers,
        array $rows,
        string $filenamePrefix,
        array $meta = [],
        string $orientation = 'landscape'
    ): Response|View|null {
        $format = strtolower(trim((string) $format));
        if (!in_array($format, ['excel', 'pdf'], true)) {
            return null;
        }

        $company = [
            'name' => AppSetting::get('app_name', 'ANTARAN WARGA EKSPRESS'),
            'tagline' => AppSetting::get('app_tagline', 'CEPAT • AMAN • TERPERCAYA'),
            'address' => AppSetting::get('company_address', 'Jalan Kramat Pangeran Syarief No.13 Rt. 001 Rw. 08, Kel. Lubang Buaya, Kec. Cipayung, Jakarta Timur'),
            'phone' => AppSetting::get('company_phone', ''),
            'email' => AppSetting::get('company_email', ''),
            'logo' => AppSetting::get('app_logo_url', null),
        ];

        $generatedAt = now()->format('d/m/Y H:i') . ' WIB';
        $safePrefix = preg_replace('/[^a-zA-Z0-9_-]/', '_', $filenamePrefix) ?: 'export';

        if ($format === 'excel') {
            $html = view('exports.excel_table', [
                'title' => $title,
                'headers' => $headers,
                'rows' => $rows,
                'meta' => $meta,
                'company' => $company,
                'generatedAt' => $generatedAt,
            ])->render();

            $filename = $safePrefix . '_' . date('Ymd_His') . '.xls';

            return response("\xEF\xBB\xBF" . $html, 200, [
                'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
                'Cache-Control' => 'no-store, no-cache, must-revalidate',
                'Pragma' => 'no-cache',
            ]);
        }

        return view('exports.pdf_table', [
            'title' => $title,
            'headers' => $headers,
            'rows' => $rows,
            'meta' => $meta,
            'company' => $company,
            'generatedAt' => $generatedAt,
            'orientation' => $orientation,
        ]);
    }
}
