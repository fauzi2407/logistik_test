<?php

namespace App\Http\Controllers;

use App\Models\Courier;
use App\Models\Customer;
use App\Models\Shipment;
use App\Support\TableExporter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $startDate = $request->input('start_date', now()->subDays(30)->format('Y-m-d'));
        $endDate = $request->input('end_date', now()->format('Y-m-d'));
        $search = trim((string) $request->input('search', ''));
        $perPage = TableExporter::perPage($request, 10);

        $dateRange = [$startDate . ' 00:00:00', $endDate . ' 23:59:59'];

        // 1. SLA Performance Summary
        $periodShipments = Shipment::whereBetween('created_at', $dateRange);
        $totalPeriod = (clone $periodShipments)->count();
        $deliveredPeriod = (clone $periodShipments)->where('status', 'delivered')->count();
        $failedPeriod = (clone $periodShipments)->where('status', 'failed')->count();
        $inTransitPeriod = (clone $periodShipments)->whereIn('status', ['picked_up', 'in_sorting_hub', 'in_transit', 'out_for_delivery'])->count();
        $slaRate = $totalPeriod > 0 ? round(($deliveredPeriod / $totalPeriod) * 100, 1) : 100;
        $totalRevenuePeriod = (clone $periodShipments)->sum('total_amount');

        // 2. Courier Performance Ranking Query
        $courierStatsQuery = Courier::with('vehicle')
            ->withCount(['shipments' => function ($q) use ($dateRange) {
                $q->whereBetween('created_at', $dateRange);
            }])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('courier_code', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('shipments_count')
            ->orderBy('name');

        // 3. Top Customers Report Query
        $shipmentSummary = Shipment::select(
            'customer_id',
            DB::raw('COUNT(id) as shipment_count'),
            DB::raw('COALESCE(SUM(total_amount), 0) as total_spent')
        )
            ->whereBetween('created_at', $dateRange)
            ->groupBy('customer_id');

        $topCustomersQuery = Customer::select(
            'customers.*',
            DB::raw('COALESCE(shipment_summary.shipment_count, 0) as shipment_count'),
            DB::raw('COALESCE(shipment_summary.total_spent, 0) as total_spent')
        )
            ->leftJoinSub($shipmentSummary, 'shipment_summary', function ($join) {
                $join->on('customers.id', '=', 'shipment_summary.customer_id');
            })
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('customers.name', 'like', "%{$search}%")
                        ->orWhere('customers.customer_code', 'like', "%{$search}%")
                        ->orWhere('customers.company_name', 'like', "%{$search}%")
                        ->orWhere('customers.city', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('total_spent')
            ->orderBy('customers.name');

        // Handle Export Excel / PDF BEFORE pagination
        $exportFormat = $request->input('export');
        if ($exportFormat && in_array(strtolower(trim((string) $exportFormat)), ['excel', 'pdf'], true)) {
            $section = strtolower((string) $request->input('section', 'shipments'));
            $meta = [
                'Periode' => date('d/m/Y', strtotime($startDate)) . ' s/d ' . date('d/m/Y', strtotime($endDate)),
                'Pencarian' => $search !== '' ? $search : null,
                'SLA Rate' => $slaRate . '% (' . $deliveredPeriod . '/' . $totalPeriod . ')',
                'Total Omset' => 'Rp ' . number_format((float) $totalRevenuePeriod, 0, ',', '.'),
            ];

            if ($section === 'couriers') {
                $rows = [];
                foreach ((clone $courierStatsQuery)->get() as $idx => $c) {
                    $rows[] = [
                        $idx + 1,
                        $c->courier_code ?? '-',
                        $c->name,
                        $c->phone ?? '-',
                        $c->license_number ?? '-',
                        $c->vehicle ? $c->vehicle->plate_number . ' (' . $c->vehicle->vehicle_type . ')' : 'Tidak Ada',
                        $c->shipments_count . ' Paket',
                        strtoupper((string) $c->status),
                    ];
                }

                if ($export = TableExporter::handle(
                    $exportFormat,
                    'Laporan Performa & Efisiensi Kurir',
                    ['No', 'Kode Kurir', 'Nama Kurir', 'No. Telepon', 'No. SIM', 'Armada Kendaraan', 'Total Pengiriman', 'Status'],
                    $rows,
                    'laporan_performa_kurir',
                    $meta,
                    'landscape'
                )) {
                    return $export;
                }
            } elseif ($section === 'customers') {
                $rows = [];
                foreach ((clone $topCustomersQuery)->get() as $idx => $cust) {
                    $rows[] = [
                        $idx + 1,
                        $cust->customer_code ?? '-',
                        $cust->name,
                        strtoupper((string) $cust->customer_type),
                        $cust->company_name ?? '-',
                        $cust->city ?? '-',
                        (int) $cust->shipment_count . ' Transaksi',
                        'Rp ' . number_format((float) $cust->total_spent, 0, ',', '.'),
                    ];
                }

                if ($export = TableExporter::handle(
                    $exportFormat,
                    'Laporan Rangking Kontribusi Customer',
                    ['No', 'Kode Customer', 'Nama Customer', 'Tipe', 'Perusahaan', 'Kota', 'Total Resi', 'Total Kontribusi Omset'],
                    $rows,
                    'laporan_top_customers',
                    $meta,
                    'landscape'
                )) {
                    return $export;
                }
            } else {
                $exportShipments = Shipment::with(['customer', 'courier'])
                    ->whereBetween('created_at', $dateRange)
                    ->when($search !== '', function ($q) use ($search) {
                        $q->where(function ($sub) use ($search) {
                            $sub->where('tracking_number', 'like', "%{$search}%")
                                ->orWhere('sender_name', 'like', "%{$search}%")
                                ->orWhere('recipient_name', 'like', "%{$search}%")
                                ->orWhere('recipient_city', 'like', "%{$search}%")
                                ->orWhereHas('courier', fn($cq) => $cq->where('name', 'like', "%{$search}%"));
                        });
                    })
                    ->latest()
                    ->get();

                $rows = [];
                foreach ($exportShipments as $idx => $s) {
                    $rows[] = [
                        $idx + 1,
                        $s->tracking_number,
                        $s->created_at ? $s->created_at->format('d/m/Y') : '-',
                        $s->sender_name,
                        $s->sender_city,
                        $s->recipient_name,
                        $s->recipient_city,
                        $s->service_type,
                        number_format((float) $s->weight_kg, 1, ',', '.') . ' kg',
                        'Rp ' . number_format((float) $s->total_amount, 0, ',', '.'),
                        strtoupper(str_replace('_', ' ', (string) $s->status)),
                        $s->courier ? $s->courier->name : '-',
                    ];
                }

                if ($export = TableExporter::handle(
                    $exportFormat,
                    'Laporan Manajemen & Pengiriman Logistik (SLA)',
                    ['No', 'No. Resi', 'Tanggal', 'Pengirim', 'Kota Asal', 'Penerima', 'Kota Tujuan', 'Layanan', 'Berat', 'Total Biaya', 'Status', 'Kurir'],
                    $rows,
                    'laporan_manajemen_logistik',
                    $meta,
                    'landscape'
                )) {
                    return $export;
                }
            }
        }

        $courierStats = $courierStatsQuery->paginate($perPage, ['*'], 'courier_page')->withQueryString();
        $topCustomers = $topCustomersQuery->paginate($perPage, ['*'], 'customer_page')->withQueryString();

        return view('reports.index', compact(
            'startDate',
            'endDate',
            'search',
            'totalPeriod',
            'deliveredPeriod',
            'failedPeriod',
            'inTransitPeriod',
            'slaRate',
            'totalRevenuePeriod',
            'courierStats',
            'topCustomers'
        ));
    }

    public function export(Request $request)
    {
        $startDate = $request->input('start_date', now()->subDays(30)->format('Y-m-d'));
        $endDate = $request->input('end_date', now()->format('Y-m-d'));

        $shipments = Shipment::with(['customer', 'courier', 'originHub', 'destinationHub'])
            ->whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->get();

        $filename = "Laporan_Logistik_" . date('Ymd_His') . ".csv";

        $headers = [
            "Content-type" => "text/csv; charset=UTF-8",
            "Content-Disposition" => "attachment; filename=$filename",
            "Pragma" => "no-cache",
            "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
            "Expires" => "0"
        ];

        $callback = function () use ($shipments) {
            $file = fopen('php://output', 'w');
            fputcsv($file, [
                'Nomor Resi',
                'Tanggal',
                'Pengirim',
                'Kota Asal',
                'Penerima',
                'Kota Tujuan',
                'Layanan',
                'Berat (kg)',
                'Biaya Total (Rp)',
                'Status',
                'Kurir',
                'Penerima ePOD'
            ]);

            foreach ($shipments as $s) {
                fputcsv($file, [
                    $s->tracking_number,
                    $s->created_at->format('Y-m-d H:i'),
                    $s->sender_name,
                    $s->sender_city,
                    $s->recipient_name,
                    $s->recipient_city,
                    $s->service_type,
                    $s->weight_kg,
                    $s->total_amount,
                    strtoupper($s->status),
                    $s->courier ? $s->courier->name : '-',
                    $s->pod_receiver_name ?? '-'
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
