<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Courier;
use App\Models\CourierCashAdvance;
use App\Models\CourierPayroll;
use App\Models\Shipment;
use App\Support\TableExporter;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;

class CourierPayrollController extends Controller
{
    private function getLoggedInCourier()
    {
        $user = Auth::user();
        if ($user && $user->role === 'courier') {
            return Courier::resolveForUser($user);
        }
        return null;
    }

    public function index(Request $request)
    {
        $month = (int) $request->input('month', date('m'));
        $year = (int) $request->input('year', date('Y'));
        $search = trim((string) $request->input('search', ''));
        $statusFilter = $request->input('status');
        $perPage = TableExporter::perPage($request, 15);
        $loggedInCourier = $this->getLoggedInCourier();

        $monthsList = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];

        // 1. If logged in user is a Courier, display only their paid payroll slips
        if ($loggedInCourier) {
            $filterYear = $request->input('year');
            $courierQuery = CourierPayroll::with(['courier.branchHub', 'courier.vehicle'])
                ->where('courier_id', $loggedInCourier->id)
                ->where('status', 'paid')
                ->when($filterYear, fn($q) => $q->where('period_year', (int) $filterYear))
                ->when($search !== '', fn($q) => $q->where('payroll_code', 'like', "%{$search}%"))
                ->latest('period_year')
                ->latest('period_month');

            $exportFormat = $request->input('export');
            if ($exportFormat && in_array(strtolower(trim((string) $exportFormat)), ['excel', 'pdf'], true)) {
                $rows = [];
                foreach ((clone $courierQuery)->get() as $idx => $p) {
                    $rows[] = [
                        $idx + 1,
                        $p->payroll_code,
                        ($p->month_name ?? ($monthsList[$p->period_month] ?? $p->period_month)) . ' ' . $p->period_year,
                        'Rp ' . number_format((float) ($p->basic_salary ?? 0), 0, ',', '.'),
                        (int) $p->total_deliveries . ' Paket',
                        'Rp ' . number_format((float) $p->commission_per_delivery, 0, ',', '.'),
                        'Rp ' . number_format((float) $p->total_commission, 0, ',', '.'),
                        'Rp ' . number_format((float) ($p->bonus_amount ?? 0), 0, ',', '.'),
                        'Rp ' . number_format((float) ($p->deduction_amount ?? 0), 0, ',', '.'),
                        'Rp ' . number_format((float) $p->net_salary, 0, ',', '.'),
                        $p->payment_method ?: 'Transfer Bank',
                        $p->payment_date ? $p->payment_date->format('d/m/Y') : '-',
                    ];
                }

                if ($export = TableExporter::handle(
                    $exportFormat,
                    'Riwayat Slip Gaji Kurir - ' . $loggedInCourier->name,
                    ['No', 'Kode Slip', 'Periode', 'Gaji Pokok', 'Paket Sukses', 'Komisi / Paket', 'Subtotal Komisi', 'Bonus', 'Potongan', 'Total Gaji Bersih', 'Metode Bayar', 'Tgl Bayar'],
                    $rows,
                    'slip_gaji_kurir',
                    [
                        'Kurir' => $loggedInCourier->name . ' (' . $loggedInCourier->courier_code . ')',
                        'Tahun' => $filterYear ?: 'Semua Tahun',
                        'Pencarian' => $search !== '' ? $search : null,
                    ],
                    'landscape'
                )) {
                    return $export;
                }
            }

            $paidPayrolls = $courierQuery->paginate($perPage)->withQueryString();

            return view('courier_payrolls.courier_index', compact(
                'paidPayrolls',
                'loggedInCourier',
                'month',
                'year',
                'filterYear',
                'search',
                'monthsList'
            ));
        }

        // 2. Admin / Staff view for all couriers
        $couriers = Courier::with(['branchHub', 'vehicle'])
            ->where('status', '!=', 'off')
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('courier_code', 'like', "%{$search}%")
                        ->orWhereHas('branchHub', fn($hq) => $hq->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderBy('name')
            ->get();

        $allPayrollsData = [];
        $grandTotalDeliveries = 0;
        $grandTotalBasicSalary = 0;
        $grandTotalCommission = 0;
        $grandTotalNetSalary = 0;
        $totalPaidCount = 0;

        foreach ($couriers as $courier) {
            $deliveredCount = Shipment::where('courier_id', $courier->id)
                ->where('status', 'delivered')
                ->where(function ($q) use ($year, $month) {
                    $q->where(function ($sub) use ($year, $month) {
                        $sub->whereNotNull('pod_delivered_at')
                            ->whereYear('pod_delivered_at', $year)
                            ->whereMonth('pod_delivered_at', $month);
                    })->orWhere(function ($sub) use ($year, $month) {
                        $sub->whereNull('pod_delivered_at')
                            ->whereYear('updated_at', $year)
                            ->whereMonth('updated_at', $month);
                    });
                })
                ->count();

            $commissionRate = (float) $courier->commission_per_delivery;
            $totalCommission = $deliveredCount * $commissionRate;

            $savedPayroll = CourierPayroll::where('courier_id', $courier->id)
                ->where('period_year', $year)
                ->where('period_month', $month)
                ->first();

            $activeKasbon = CourierCashAdvance::where('courier_id', $courier->id)
                ->where('status', 'approved')
                ->whereNull('payroll_id')
                ->sum('amount');

            $basicSalary = (float) ($savedPayroll ? $savedPayroll->basic_salary : ($courier->basic_salary ?? 0));
            $bonus = (float) ($savedPayroll ? $savedPayroll->bonus_amount : 0);
            $deduction = (float) ($savedPayroll ? $savedPayroll->deduction_amount : $activeKasbon);
            $netSalary = (float) ($savedPayroll ? $savedPayroll->net_salary : (($basicSalary + $totalCommission + $bonus) - $deduction));
            $status = $savedPayroll ? $savedPayroll->status : 'draft';

            if ($statusFilter && $status !== $statusFilter) {
                continue;
            }

            if ($status === 'paid') {
                $totalPaidCount++;
            }

            $grandTotalDeliveries += $deliveredCount;
            $grandTotalBasicSalary += $basicSalary;
            $grandTotalCommission += $totalCommission;
            $grandTotalNetSalary += $netSalary;

            $allPayrollsData[] = [
                'courier' => $courier,
                'delivered_count' => $deliveredCount,
                'basic_salary' => $basicSalary,
                'commission_rate' => $commissionRate,
                'total_commission' => $totalCommission,
                'bonus' => $bonus,
                'deduction' => $deduction,
                'active_kasbon' => $activeKasbon,
                'net_salary' => $netSalary,
                'status' => $status,
                'payroll' => $savedPayroll,
            ];
        }

        $exportFormat = $request->input('export');
        if ($exportFormat && in_array(strtolower(trim((string) $exportFormat)), ['excel', 'pdf'], true)) {
            $canViewSalary = Auth::user() && Auth::user()->hasPermission('courier-payrolls.index', 'view_salary');
            $periodLabel = ($monthsList[$month] ?? $month) . ' ' . $year;
            $rows = [];
            foreach ($allPayrollsData as $idx => $item) {
                $c = $item['courier'];
                $rows[] = [
                    $idx + 1,
                    $c->courier_code ?? '-',
                    $c->name,
                    $c->branchHub ? $c->branchHub->name : 'Semua Hub',
                    $periodLabel,
                    $canViewSalary ? ('Rp ' . number_format($item['basic_salary'], 0, ',', '.')) : '***',
                    $item['delivered_count'] . ' Paket',
                    $canViewSalary ? ('Rp ' . number_format($item['commission_rate'], 0, ',', '.')) : '***',
                    $canViewSalary ? ('Rp ' . number_format($item['total_commission'], 0, ',', '.')) : '***',
                    $canViewSalary ? ('Rp ' . number_format($item['bonus'], 0, ',', '.')) : '***',
                    $canViewSalary ? ('Rp ' . number_format($item['deduction'], 0, ',', '.')) : '***',
                    $canViewSalary ? ('Rp ' . number_format($item['net_salary'], 0, ',', '.')) : '***',
                    strtoupper((string) $item['status']),
                ];
            }

            if ($export = TableExporter::handle(
                $exportFormat,
                'Rekapitulasi Penggajian & Komisi Kurir - ' . $periodLabel,
                ['No', 'Kode Kurir', 'Nama Kurir', 'Hub', 'Periode', 'Gaji Pokok', 'Paket Terantar', 'Komisi / Paket', 'Subtotal Komisi', 'Bonus', 'Potongan', 'Total Gaji Bersih', 'Status'],
                $rows,
                'rekap_gaji_kurir_' . $year . '_' . str_pad((string) $month, 2, '0', STR_PAD_LEFT),
                [
                    'Periode' => $periodLabel,
                    'Pencarian' => $search !== '' ? $search : null,
                    'Status' => $statusFilter ? strtoupper($statusFilter) : null,
                ],
                'landscape'
            )) {
                return $export;
            }
        }

        $totalCouriersCount = count($allPayrollsData);
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $slicedItems = array_slice($allPayrollsData, ($currentPage - 1) * $perPage, $perPage);
        $payrollsData = (new LengthAwarePaginator(
            $slicedItems,
            $totalCouriersCount,
            $perPage,
            $currentPage,
            ['path' => $request->url()]
        ))->withQueryString();

        return view('courier_payrolls.index', compact(
            'payrollsData',
            'totalCouriersCount',
            'month',
            'year',
            'search',
            'statusFilter',
            'monthsList',
            'grandTotalDeliveries',
            'grandTotalBasicSalary',
            'grandTotalCommission',
            'grandTotalNetSalary',
            'totalPaidCount'
        ));
    }

    public function show($id)
    {
        $payroll = CourierPayroll::with(['courier.branchHub', 'courier.vehicle'])->findOrFail($id);
        $loggedInCourier = $this->getLoggedInCourier();

        if ($loggedInCourier) {
            if ($payroll->courier_id != $loggedInCourier->id || $payroll->status !== 'paid') {
                abort(403, 'Akses ditolak: Kurir hanya dapat melihat slip gaji milik sendiri yang berstatus Paid (Lunas).');
            }
        }

        $deliveredShipments = Shipment::where('courier_id', $payroll->courier_id)
            ->where('status', 'delivered')
            ->where(function ($q) use ($payroll) {
                $q->where(function ($sub) use ($payroll) {
                    $sub->whereNotNull('pod_delivered_at')
                        ->whereYear('pod_delivered_at', $payroll->period_year)
                        ->whereMonth('pod_delivered_at', $payroll->period_month);
                })->orWhere(function ($sub) use ($payroll) {
                    $sub->whereNull('pod_delivered_at')
                        ->whereYear('updated_at', $payroll->period_year)
                        ->whereMonth('updated_at', $payroll->period_month);
                });
            })
            ->latest()
            ->get();

        $approvedCashAdvances = CourierCashAdvance::where('courier_id', $payroll->courier_id)
            ->where(function ($q) use ($payroll) {
                $q->where('status', 'approved')->orWhere('payroll_id', $payroll->id);
            })
            ->latest()
            ->get();

        return view('courier_payrolls.show', compact('payroll', 'deliveredShipments', 'approvedCashAdvances'));
    }

    public function generate(Request $request)
    {
        $loggedInCourier = $this->getLoggedInCourier();
        if ($loggedInCourier) {
            abort(403, 'Akses ditolak: Kurir tidak diperbolehkan mengubah data penggajian.');
        }

        $courierId = $request->input('courier_id');
        $month = (int) $request->input('period_month', date('m'));
        $year = (int) $request->input('period_year', date('Y'));

        $courier = Courier::findOrFail($courierId);

        $deliveredCount = Shipment::where('courier_id', $courier->id)
            ->where('status', 'delivered')
            ->where(function ($q) use ($year, $month) {
                $q->where(function ($sub) use ($year, $month) {
                    $sub->whereNotNull('pod_delivered_at')
                        ->whereYear('pod_delivered_at', $year)
                        ->whereMonth('pod_delivered_at', $month);
                })->orWhere(function ($sub) use ($year, $month) {
                    $sub->whereNull('pod_delivered_at')
                        ->whereYear('updated_at', $year)
                        ->whereMonth('updated_at', $month);
                });
            })
            ->count();

        $basicSalary = $request->has('basic_salary') ? (float) $request->input('basic_salary') : (float) ($courier->basic_salary ?? 0);
        $commissionRate = (float) $courier->commission_per_delivery;
        $totalCommission = $deliveredCount * $commissionRate;
        $bonus = (float) $request->input('bonus_amount', 0);
        $deduction = (float) $request->input('deduction_amount', 0);
        $netSalary = ($basicSalary + $totalCommission + $bonus) - $deduction;

        $payrollCode = 'PAY-' . $year . str_pad($month, 2, '0', STR_PAD_LEFT) . '-' . str_pad($courier->id, 3, '0', STR_PAD_LEFT);

        $payroll = CourierPayroll::updateOrCreate(
            [
                'courier_id' => $courier->id,
                'period_year' => $year,
                'period_month' => $month,
            ],
            [
                'payroll_code' => $payrollCode,
                'total_deliveries' => $deliveredCount,
                'basic_salary' => $basicSalary,
                'commission_per_delivery' => $commissionRate,
                'total_commission' => $totalCommission,
                'bonus_amount' => $bonus,
                'deduction_amount' => $deduction,
                'net_salary' => $netSalary,
                'status' => $request->input('status', 'draft'),
                'payment_method' => $request->input('payment_method', 'Transfer Bank'),
                'payment_date' => $request->input('status') === 'paid' ? now() : null,
                'notes' => $request->input('notes'),
            ]
        );

        if ($request->input('status') === 'paid') {
            CourierCashAdvance::where('courier_id', $courier->id)
                ->where('status', 'approved')
                ->whereNull('payroll_id')
                ->update([
                    'status' => 'settled',
                    'payroll_id' => $payroll->id,
                ]);

            // Notify Courier (and Admin receives copy)
            $formattedNetSalary = 'Rp ' . number_format($netSalary, 0, ',', '.');
            AppNotification::sendToCourier($courier, [
                'type' => 'payroll',
                'title' => 'Gaji & Komisi Telah Dibayar (PAID)',
                'message' => "Slip gaji Anda periode {$month}/{$year} sebesar {$formattedNetSalary} telah dibayarkan melalui {$payroll->payment_method}.",
                'icon' => 'fa-money-bill-wave',
                'color' => 'emerald',
                'url' => route('courier-payrolls.index'),
                'data' => ['payroll_id' => $payroll->id, 'net_salary' => $netSalary],
            ]);
        }

        return redirect()->route('courier-payrolls.show', $payroll->id)->with('success', "Slip Gaji Komisi Kurir {$courier->name} berhasil diperbarui.");
    }

    public function printSlip($id)
    {
        $payroll = CourierPayroll::with(['courier.branchHub', 'courier.vehicle'])->findOrFail($id);
        $loggedInCourier = $this->getLoggedInCourier();

        if ($loggedInCourier) {
            if ($payroll->courier_id != $loggedInCourier->id || $payroll->status !== 'paid') {
                abort(403, 'Akses ditolak: Kurir hanya dapat mencetak slip gaji milik sendiri yang berstatus Paid (Lunas).');
            }
        }

        $deliveredShipments = Shipment::where('courier_id', $payroll->courier_id)
            ->where('status', 'delivered')
            ->where(function ($q) use ($payroll) {
                $q->where(function ($sub) use ($payroll) {
                    $sub->whereNotNull('pod_delivered_at')
                        ->whereYear('pod_delivered_at', $payroll->period_year)
                        ->whereMonth('pod_delivered_at', $payroll->period_month);
                })->orWhere(function ($sub) use ($payroll) {
                    $sub->whereNull('pod_delivered_at')
                        ->whereYear('updated_at', $payroll->period_year)
                        ->whereMonth('updated_at', $payroll->period_month);
                });
            })
            ->latest()
            ->get();

        return view('courier_payrolls.print_slip', compact('payroll', 'deliveredShipments'));
    }
}
