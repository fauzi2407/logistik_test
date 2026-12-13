<?php

namespace App\Http\Controllers;

use App\Models\AccountingInitialBalance;
use App\Models\ChartOfAccount;
use App\Models\FiscalYearClosing;
use App\Models\JournalEntry;
use App\Models\JournalEntryItem;
use App\Support\TableExporter;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AccountingController extends Controller
{
    // ==========================================
    // 1. MASTER CHART OF ACCOUNTS (COA)
    // ==========================================
    public function coaIndex(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $type = trim((string) $request->input('type', ''));

        $query = ChartOfAccount::with('parent')
            ->orderBy('account_code');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('account_code', 'like', "%{$search}%")
                  ->orWhere('account_name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($type !== '') {
            $query->where('account_type', $type);
        }

        if ($request->filled('export')) {
            $exportAccounts = (clone $query)->get();
            $headers = ['Kode Akun', 'Nama Akun COA', 'Akun Induk', 'Tipe Akun', 'Saldo Normal', 'Keterangan', 'Status'];
            $rows = $exportAccounts->map(function ($acc) {
                return [
                    $acc->account_code,
                    $acc->account_name,
                    $acc->parent ? ($acc->parent->account_code . ' - ' . $acc->parent->account_name) : '-',
                    $acc->account_type,
                    $acc->normal_balance,
                    $acc->description ?: '-',
                    $acc->is_active ? 'Aktif' : 'Non-Aktif',
                ];
            })->all();

            $exportResponse = TableExporter::handle(
                $request->input('export'),
                'Master Chart of Accounts (COA)',
                $headers,
                $rows,
                'master_coa',
                [
                    'Pencarian' => $search,
                    'Tipe Akun' => $type,
                ],
                'landscape'
            );

            if ($exportResponse !== null) {
                return $exportResponse;
            }
        }

        $perPage = TableExporter::perPage($request, 15);
        $accounts = $query->paginate($perPage)->withQueryString();
        $allAccounts = ChartOfAccount::orderBy('account_code')->get();

        return view('accounting.coa.index', compact('accounts', 'allAccounts'));
    }

    public function coaStore(Request $request)
    {
        $validated = $request->validate([
            'account_code' => 'required|string|max:50|unique:chart_of_accounts,account_code',
            'account_name' => 'required|string|max:255',
            'account_type' => 'required|in:Asset,Liability,Equity,Revenue,Expense',
            'normal_balance' => 'required|in:Debit,Credit',
            'parent_id' => 'nullable|exists:chart_of_accounts,id',
            'description' => 'nullable|string',
        ]);

        ChartOfAccount::create($validated);

        return redirect()->route('accounting.coa.index')->with('success', 'Akun COA baru berhasil ditambahkan.');
    }

    public function coaUpdate(Request $request, $id)
    {
        $account = ChartOfAccount::findOrFail($id);

        $validated = $request->validate([
            'account_code' => 'required|string|max:50|unique:chart_of_accounts,account_code,' . $id,
            'account_name' => 'required|string|max:255',
            'account_type' => 'required|in:Asset,Liability,Equity,Revenue,Expense',
            'normal_balance' => 'required|in:Debit,Credit',
            'parent_id' => 'nullable|exists:chart_of_accounts,id',
            'description' => 'nullable|string',
            'is_active' => 'nullable|boolean',
        ]);

        $validated['is_active'] = $request->has('is_active');
        $account->update($validated);

        return redirect()->route('accounting.coa.index')->with('success', 'Akun COA berhasil diperbarui.');
    }

    public function coaDestroy($id)
    {
        $account = ChartOfAccount::findOrFail($id);
        
        if ($account::has('journalItems')->where('id', $id)->exists()) {
            return redirect()->back()->with('error', 'Gagal menghapus: Akun ini sudah memiliki riwayat transaksi jurnal.');
        }

        $account->delete();
        return redirect()->route('accounting.coa.index')->with('success', 'Akun COA berhasil dihapus.');
    }

    // ==========================================
    // 2. SALDO AWAL AKUN (INITIAL BALANCES)
    // ==========================================
    public function initialBalancesIndex(Request $request)
    {
        $year = (int) $request->input('year', date('Y'));
        $search = trim((string) $request->input('search', ''));
        $type = trim((string) $request->input('type', ''));

        $savedBalances = AccountingInitialBalance::where('fiscal_year', $year)
            ->get()
            ->keyBy('chart_of_account_id');

        // Calculate full-year totals across ALL active accounts for accurate balance status
        $allActiveAccounts = ChartOfAccount::where('is_active', true)
            ->orderBy('account_code')
            ->get();

        $totalDebit = 0;
        $totalCredit = 0;

        foreach ($allActiveAccounts as $acc) {
            $bal = $savedBalances->get($acc->id);
            $totalDebit += $bal ? $bal->debit_amount : 0;
            $totalCredit += $bal ? $bal->credit_amount : 0;
        }

        $query = ChartOfAccount::where('is_active', true)
            ->orderBy('account_code');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('account_code', 'like', "%{$search}%")
                  ->orWhere('account_name', 'like', "%{$search}%");
            });
        }

        if ($type !== '') {
            $query->where('account_type', $type);
        }

        if ($request->filled('export')) {
            $exportAccounts = (clone $query)->get();
            $headers = ['Kode Akun', 'Nama Akun COA', 'Tipe Akun', 'Saldo Normal', 'Debit (Rp)', 'Kredit (Rp)'];
            $filteredDebit = 0;
            $filteredCredit = 0;

            $rows = $exportAccounts->map(function ($acc) use ($savedBalances, &$filteredDebit, &$filteredCredit) {
                $bal = $savedBalances->get($acc->id);
                $deb = $bal ? (float) $bal->debit_amount : 0;
                $cred = $bal ? (float) $bal->credit_amount : 0;
                $filteredDebit += $deb;
                $filteredCredit += $cred;

                return [
                    $acc->account_code,
                    $acc->account_name,
                    $acc->account_type,
                    $acc->normal_balance,
                    'Rp ' . number_format($deb, 0, ',', '.'),
                    'Rp ' . number_format($cred, 0, ',', '.'),
                ];
            })->all();

            $rows[] = [
                '',
                'TOTAL SALDO AWAL',
                '',
                '',
                'Rp ' . number_format($filteredDebit, 0, ',', '.'),
                'Rp ' . number_format($filteredCredit, 0, ',', '.'),
            ];

            $exportResponse = TableExporter::handle(
                $request->input('export'),
                "Saldo Awal Akun Tahun Buku {$year}",
                $headers,
                $rows,
                "saldo_awal_{$year}",
                [
                    'Tahun Buku' => (string) $year,
                    'Pencarian' => $search,
                    'Tipe Akun' => $type,
                    'Status Neraca Awal' => abs($totalDebit - $totalCredit) < 0.01 ? 'SEIMBANG / BALANCE' : 'BELUM SEIMBANG',
                ],
                'landscape'
            );

            if ($exportResponse !== null) {
                return $exportResponse;
            }
        }

        $perPage = TableExporter::perPage($request, 15);
        $accounts = $query->paginate($perPage)->withQueryString();

        return view('accounting.initial_balances.index', compact('accounts', 'savedBalances', 'year', 'totalDebit', 'totalCredit'));
    }

    public function initialBalancesStore(Request $request)
    {
        $year = (int) $request->input('fiscal_year', date('Y'));
        $balances = $request->input('balances', []);

        foreach ($balances as $accId => $val) {
            $deb = (float) ($val['debit'] ?? 0);
            $cred = (float) ($val['credit'] ?? 0);

            if ($deb > 0 || $cred > 0) {
                AccountingInitialBalance::updateOrCreate(
                    [
                        'chart_of_account_id' => $accId,
                        'fiscal_year' => $year,
                    ],
                    [
                        'debit_amount' => $deb,
                        'credit_amount' => $cred,
                    ]
                );
            } else {
                AccountingInitialBalance::where('chart_of_account_id', $accId)
                    ->where('fiscal_year', $year)
                    ->delete();
            }
        }

        // Recalculate full-year totals across all saved balances so balance check stays accurate when paginated/filtered
        $activeIds = ChartOfAccount::where('is_active', true)->pluck('id');
        $totalDebit = (float) AccountingInitialBalance::where('fiscal_year', $year)
            ->whereIn('chart_of_account_id', $activeIds)
            ->sum('debit_amount');
        $totalCredit = (float) AccountingInitialBalance::where('fiscal_year', $year)
            ->whereIn('chart_of_account_id', $activeIds)
            ->sum('credit_amount');

        $isBalanced = abs($totalDebit - $totalCredit) < 0.01;
        $msg = "Saldo awal tahun buku {$year} berhasil disimpan.";
        if (!$isBalanced) {
            $msg .= " Peringatan: Total Debit (Rp " . number_format($totalDebit, 0, ',', '.') . ") & Kredit (Rp " . number_format($totalCredit, 0, ',', '.') . ") belum seimbang (selisih Rp " . number_format(abs($totalDebit - $totalCredit), 0, ',', '.') . ").";
        }

        $redirectParams = array_filter([
            'year' => $year,
            'search' => $request->input('redirect_search'),
            'type' => $request->input('redirect_type'),
            'per_page' => $request->input('redirect_per_page'),
            'page' => $request->input('redirect_page'),
        ], fn ($v) => $v !== null && $v !== '');

        return redirect()->route('accounting.initial-balances.index', $redirectParams)->with('success', $msg);
    }

    // ==========================================
    // 3. PENJURNALAN (GENERAL JOURNAL)
    // ==========================================
    public function journalsIndex(Request $request)
    {
        $startDate = $request->input('start_date', date('Y-m-01'));
        $endDate = $request->input('end_date', date('Y-m-t'));
        $search = trim((string) $request->input('search', ''));

        $query = JournalEntry::with(['items.account', 'createdUser'])
            ->whereBetween('entry_date', [$startDate, $endDate]);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('journal_number', 'like', "%{$search}%")
                  ->orWhere('reference_number', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $query->latest('entry_date')->latest('id');

        if ($request->filled('export')) {
            $exportJournals = (clone $query)->get();
            $headers = ['Tanggal', 'No. Jurnal', 'No. Referensi', 'Deskripsi / Memo', 'Jml Baris', 'Total Debit (Rp)', 'Total Kredit (Rp)', 'Tipe', 'Dibuat Oleh'];
            $sumDebit = 0;
            $sumCredit = 0;

            $rows = $exportJournals->map(function ($j) use (&$sumDebit, &$sumCredit) {
                $deb = (float) $j->total_debit;
                $cred = (float) $j->total_credit;
                $sumDebit += $deb;
                $sumCredit += $cred;

                return [
                    $j->entry_date ? $j->entry_date->format('d/m/Y') : '-',
                    $j->journal_number,
                    $j->reference_number ?: '-',
                    $j->description ?: '-',
                    count($j->items),
                    'Rp ' . number_format($deb, 0, ',', '.'),
                    'Rp ' . number_format($cred, 0, ',', '.'),
                    $j->is_closing_entry ? 'Jurnal Penutup' : 'Jurnal Umum',
                    $j->createdUser ? $j->createdUser->name : '-',
                ];
            })->all();

            $rows[] = [
                '',
                '',
                '',
                'TOTAL PERIODE',
                '',
                'Rp ' . number_format($sumDebit, 0, ',', '.'),
                'Rp ' . number_format($sumCredit, 0, ',', '.'),
                '',
                '',
            ];

            $exportResponse = TableExporter::handle(
                $request->input('export'),
                'Daftar Transaksi Jurnal Umum',
                $headers,
                $rows,
                'jurnal_umum',
                [
                    'Periode' => date('d/m/Y', strtotime($startDate)) . ' s/d ' . date('d/m/Y', strtotime($endDate)),
                    'Pencarian' => $search,
                ],
                'landscape'
            );

            if ($exportResponse !== null) {
                return $exportResponse;
            }
        }

        $perPage = TableExporter::perPage($request, 15);
        $journals = $query->paginate($perPage)->withQueryString();

        return view('accounting.journals.index', compact('journals', 'startDate', 'endDate'));
    }

    public function journalsCreate()
    {
        $accounts = ChartOfAccount::where('is_active', true)
            ->orderBy('account_code')
            ->get();

        return view('accounting.journals.create', compact('accounts'));
    }

    public function journalsStore(Request $request)
    {
        $request->validate([
            'entry_date' => 'required|date',
            'reference_number' => 'nullable|string|max:100',
            'description' => 'required|string',
            'items' => 'required|array|min:2',
            'items.*.chart_of_account_id' => 'required|exists:chart_of_accounts,id',
            'items.*.debit_amount' => 'nullable|numeric|min:0',
            'items.*.credit_amount' => 'nullable|numeric|min:0',
            'items.*.memo' => 'nullable|string',
        ]);

        $items = $request->input('items');
        $totalDebit = 0;
        $totalCredit = 0;

        foreach ($items as $item) {
            $totalDebit += (float) ($item['debit_amount'] ?? 0);
            $totalCredit += (float) ($item['credit_amount'] ?? 0);
        }

        if (abs($totalDebit - $totalCredit) > 0.01) {
            return redirect()->back()->withInput()->with('error', 'Penjurnalan gagal: Total Debit (Rp ' . number_format($totalDebit, 0, ',', '.') . ') dan Kredit (Rp ' . number_format($totalCredit, 0, ',', '.') . ') harus seimbang (Balance).');
        }

        if ($totalDebit <= 0) {
            return redirect()->back()->withInput()->with('error', 'Penjurnalan gagal: Nominal transaksi harus lebih dari 0.');
        }

        $journalNumber = 'JRN-' . date('Ym', strtotime($request->input('entry_date'))) . '-' . str_pad(JournalEntry::count() + 1, 4, '0', STR_PAD_LEFT);

        DB::transaction(function () use ($request, $journalNumber, $totalDebit, $totalCredit, $items) {
            $journal = JournalEntry::create([
                'journal_number' => $journalNumber,
                'entry_date' => $request->input('entry_date'),
                'reference_number' => $request->input('reference_number'),
                'description' => $request->input('description'),
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
                'created_by_user_id' => Auth::id(),
            ]);

            foreach ($items as $item) {
                $deb = (float) ($item['debit_amount'] ?? 0);
                $cred = (float) ($item['credit_amount'] ?? 0);

                if ($deb > 0 || $cred > 0) {
                    JournalEntryItem::create([
                        'journal_entry_id' => $journal->id,
                        'chart_of_account_id' => $item['chart_of_account_id'],
                        'debit_amount' => $deb,
                        'credit_amount' => $cred,
                        'memo' => $item['memo'] ?? null,
                    ]);
                }
            }
        });

        return redirect()->route('accounting.journals.index')->with('success', "Transaksi Jurnal Umum {$journalNumber} berhasil disimpan.");
    }

    public function journalsShow($id)
    {
        $journal = JournalEntry::with(['items.account', 'createdUser'])->findOrFail($id);
        return view('accounting.journals.show', compact('journal'));
    }

    // ==========================================
    // 4. BUKU BESAR (GENERAL LEDGER)
    // ==========================================
    public function ledgerIndex(Request $request)
    {
        $accountId = $request->input('chart_of_account_id') ?: $request->input('account_id');
        $startDate = $request->input('start_date', date('Y-01-01'));
        $endDate = $request->input('end_date', date('Y-m-d'));
        $search = trim((string) $request->input('search', ''));

        $accounts = ChartOfAccount::where('is_active', true)->orderBy('account_code')->get();
        $selectedAccount = $accountId ? ChartOfAccount::find($accountId) : $accounts->first();

        $allCalculatedEntries = collect();
        $openingBalance = 0.0;
        $totalDebitMutasi = 0.0;
        $totalCreditMutasi = 0.0;
        $closingBalance = 0.0;

        if ($selectedAccount) {
            $year = (int) date('Y', strtotime($startDate));

            // Initial balance for this fiscal year
            $initBal = AccountingInitialBalance::where('chart_of_account_id', $selectedAccount->id)
                ->where('fiscal_year', $year)
                ->first();

            $initVal = 0.0;
            if ($initBal) {
                $initVal = ($selectedAccount->normal_balance === 'Debit')
                    ? ($initBal->debit_amount - $initBal->credit_amount)
                    : ($initBal->credit_amount - $initBal->debit_amount);
            }

            // Prior transactions in current fiscal year before start_date
            $priorTransactions = JournalEntryItem::where('chart_of_account_id', $selectedAccount->id)
                ->whereHas('journalEntry', function ($q) use ($year, $startDate) {
                    $q->whereYear('entry_date', $year)
                      ->where('entry_date', '<', $startDate);
                })
                ->get();

            $priorNet = 0.0;
            foreach ($priorTransactions as $pt) {
                if ($selectedAccount->normal_balance === 'Debit') {
                    $priorNet += ($pt->debit_amount - $pt->credit_amount);
                } else {
                    $priorNet += ($pt->credit_amount - $pt->debit_amount);
                }
            }

            $openingBalance = $initVal + $priorNet;

            // Current date range transactions (sorted chronologically)
            $rawEntries = JournalEntryItem::with('journalEntry')
                ->where('chart_of_account_id', $selectedAccount->id)
                ->whereHas('journalEntry', function ($q) use ($startDate, $endDate) {
                    $q->whereBetween('entry_date', [$startDate, $endDate]);
                })
                ->get()
                ->sortBy(function ($item) {
                    return $item->journalEntry->entry_date->format('Y-m-d')
                        . '_' . str_pad((string) $item->journalEntry->id, 10, '0', STR_PAD_LEFT)
                        . '_' . str_pad((string) $item->id, 10, '0', STR_PAD_LEFT);
                })
                ->values();

            // Calculate running balance across ALL chronological rows BEFORE search filtering or pagination
            $running = $openingBalance;
            $allCalculatedEntries = $rawEntries->map(function ($item) use ($selectedAccount, &$running) {
                $deb = (float) $item->debit_amount;
                $cred = (float) $item->credit_amount;

                if ($selectedAccount->normal_balance === 'Debit') {
                    $running += ($deb - $cred);
                } else {
                    $running += ($cred - $deb);
                }

                $item->running_balance = $running;

                return $item;
            });

            if ($search !== '') {
                $needle = mb_strtolower($search);
                $allCalculatedEntries = $allCalculatedEntries->filter(function ($item) use ($needle) {
                    $journalNo = mb_strtolower((string) ($item->journalEntry->journal_number ?? ''));
                    $refNo = mb_strtolower((string) ($item->journalEntry->reference_number ?? ''));
                    $desc = mb_strtolower((string) ($item->journalEntry->description ?? ''));
                    $memo = mb_strtolower((string) ($item->memo ?? ''));

                    return str_contains($journalNo, $needle)
                        || str_contains($refNo, $needle)
                        || str_contains($desc, $needle)
                        || str_contains($memo, $needle);
                })->values();
            }

            $totalDebitMutasi = (float) $allCalculatedEntries->sum('debit_amount');
            $totalCreditMutasi = (float) $allCalculatedEntries->sum('credit_amount');
            $closingBalance = $allCalculatedEntries->isNotEmpty()
                ? (float) $allCalculatedEntries->last()->running_balance
                : $openingBalance;
        }

        if ($request->filled('export')) {
            $headers = ['Tanggal', 'No. Jurnal', 'Referensi', 'Keterangan Transaksi', 'Debit (Rp)', 'Kredit (Rp)', 'Saldo Berjalan (Rp)'];
            $rows = [];

            if ($selectedAccount) {
                $rows[] = [
                    date('d/m/Y', strtotime($startDate)),
                    '-',
                    '-',
                    'SALDO AWAL PERIODE ' . date('d/m/Y', strtotime($startDate)),
                    '-',
                    '-',
                    'Rp ' . number_format($openingBalance, 0, ',', '.'),
                ];

                foreach ($allCalculatedEntries as $item) {
                    $deb = (float) $item->debit_amount;
                    $cred = (float) $item->credit_amount;
                    $rows[] = [
                        $item->journalEntry && $item->journalEntry->entry_date ? $item->journalEntry->entry_date->format('d/m/Y') : '-',
                        $item->journalEntry ? $item->journalEntry->journal_number : '-',
                        $item->journalEntry && $item->journalEntry->reference_number ? $item->journalEntry->reference_number : '-',
                        $item->memo ?: ($item->journalEntry ? $item->journalEntry->description : '-'),
                        $deb > 0 ? 'Rp ' . number_format($deb, 0, ',', '.') : '-',
                        $cred > 0 ? 'Rp ' . number_format($cred, 0, ',', '.') : '-',
                        'Rp ' . number_format((float) $item->running_balance, 0, ',', '.'),
                    ];
                }

                $rows[] = [
                    '',
                    '',
                    '',
                    'TOTAL MUTASI & SALDO AKHIR PERIODE',
                    'Rp ' . number_format($totalDebitMutasi, 0, ',', '.'),
                    'Rp ' . number_format($totalCreditMutasi, 0, ',', '.'),
                    'Rp ' . number_format($closingBalance, 0, ',', '.'),
                ];
            }

            $exportResponse = TableExporter::handle(
                $request->input('export'),
                'Buku Besar (General Ledger)',
                $headers,
                $rows,
                'buku_besar_' . ($selectedAccount ? $selectedAccount->account_code : 'akun'),
                [
                    'Akun' => $selectedAccount ? ($selectedAccount->account_code . ' - ' . $selectedAccount->account_name) : '-',
                    'Saldo Normal' => $selectedAccount ? $selectedAccount->normal_balance : '-',
                    'Periode' => date('d/m/Y', strtotime($startDate)) . ' s/d ' . date('d/m/Y', strtotime($endDate)),
                    'Pencarian' => $search,
                ],
                'landscape'
            );

            if ($exportResponse !== null) {
                return $exportResponse;
            }
        }

        $perPage = TableExporter::perPage($request, 15);
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $slicedItems = $allCalculatedEntries->slice(($currentPage - 1) * $perPage, $perPage)->values();

        $ledgerEntries = (new LengthAwarePaginator(
            $slicedItems,
            $allCalculatedEntries->count(),
            $perPage,
            $currentPage,
            ['path' => $request->url()]
        ))->withQueryString();

        return view('accounting.ledger.index', compact(
            'accounts',
            'selectedAccount',
            'ledgerEntries',
            'openingBalance',
            'totalDebitMutasi',
            'totalCreditMutasi',
            'closingBalance',
            'startDate',
            'endDate'
        ));
    }

    // ==========================================
    // 5. LAPORAN LABA RUGI (PROFIT & LOSS)
    // ==========================================
    public function profitLossIndex(Request $request)
    {
        $startDate = $request->input('start_date', date('Y-01-01'));
        $endDate = $request->input('end_date', date('Y-m-d'));
        $search = trim((string) $request->input('search', ''));

        $revenueQuery = ChartOfAccount::where('account_type', 'Revenue')->orderBy('account_code');
        $expenseQuery = ChartOfAccount::where('account_type', 'Expense')->orderBy('account_code');

        if ($search !== '') {
            $revenueQuery->where(function ($q) use ($search) {
                $q->where('account_code', 'like', "%{$search}%")
                  ->orWhere('account_name', 'like', "%{$search}%");
            });
            $expenseQuery->where(function ($q) use ($search) {
                $q->where('account_code', 'like', "%{$search}%")
                  ->orWhere('account_name', 'like', "%{$search}%");
            });
        }

        $revenueAccounts = $revenueQuery->get();
        $expenseAccounts = $expenseQuery->get();

        $revenueData = [];
        $totalRevenue = 0;

        foreach ($revenueAccounts as $acc) {
            $sumCredit = JournalEntryItem::where('chart_of_account_id', $acc->id)
                ->whereHas('journalEntry', function ($q) use ($startDate, $endDate) {
                    $q->whereBetween('entry_date', [$startDate, $endDate]);
                })->sum('credit_amount');

            $sumDebit = JournalEntryItem::where('chart_of_account_id', $acc->id)
                ->whereHas('journalEntry', function ($q) use ($startDate, $endDate) {
                    $q->whereBetween('entry_date', [$startDate, $endDate]);
                })->sum('debit_amount');

            $net = $sumCredit - $sumDebit;
            if ($net != 0) {
                $revenueData[] = ['account' => $acc, 'amount' => $net];
                $totalRevenue += $net;
            }
        }

        $expenseData = [];
        $totalExpense = 0;

        foreach ($expenseAccounts as $acc) {
            $sumDebit = JournalEntryItem::where('chart_of_account_id', $acc->id)
                ->whereHas('journalEntry', function ($q) use ($startDate, $endDate) {
                    $q->whereBetween('entry_date', [$startDate, $endDate]);
                })->sum('debit_amount');

            $sumCredit = JournalEntryItem::where('chart_of_account_id', $acc->id)
                ->whereHas('journalEntry', function ($q) use ($startDate, $endDate) {
                    $q->whereBetween('entry_date', [$startDate, $endDate]);
                })->sum('credit_amount');

            $net = $sumDebit - $sumCredit;
            if ($net != 0) {
                $expenseData[] = ['account' => $acc, 'amount' => $net];
                $totalExpense += $net;
            }
        }

        $netProfitLoss = $totalRevenue - $totalExpense;

        if ($request->filled('export')) {
            $headers = ['Kategori', 'Kode Akun', 'Nama Akun', 'Jumlah (Rp)'];
            $rows = [];

            $rows[] = ['1. PENDAPATAN OPERASIONAL (REVENUE)', '', '', ''];
            foreach ($revenueData as $row) {
                $rows[] = [
                    'Pendapatan',
                    $row['account']->account_code,
                    $row['account']->account_name,
                    'Rp ' . number_format($row['amount'], 0, ',', '.'),
                ];
            }
            $rows[] = [
                'TOTAL PENDAPATAN OPERASIONAL',
                '',
                '',
                'Rp ' . number_format($totalRevenue, 0, ',', '.'),
            ];

            $rows[] = ['2. BEBAN OPERASIONAL & KANTOR (EXPENSES)', '', '', ''];
            foreach ($expenseData as $row) {
                $rows[] = [
                    'Beban',
                    $row['account']->account_code,
                    $row['account']->account_name,
                    'Rp ' . number_format($row['amount'], 0, ',', '.'),
                ];
            }
            $rows[] = [
                'TOTAL BEBAN OPERASIONAL',
                '',
                '',
                'Rp ' . number_format($totalExpense, 0, ',', '.'),
            ];

            $rows[] = [
                $netProfitLoss >= 0 ? 'LABA BERSIH OPERASIONAL' : 'RUGI BERSIH OPERASIONAL',
                '',
                '',
                'Rp ' . number_format($netProfitLoss, 0, ',', '.'),
            ];

            $exportResponse = TableExporter::handle(
                $request->input('export'),
                'Laporan Laba Rugi (Profit & Loss)',
                $headers,
                $rows,
                'laporan_laba_rugi',
                [
                    'Periode' => date('d/m/Y', strtotime($startDate)) . ' s/d ' . date('d/m/Y', strtotime($endDate)),
                    'Pencarian' => $search,
                ],
                'portrait'
            );

            if ($exportResponse !== null) {
                return $exportResponse;
            }
        }

        return view('accounting.reports.profit_loss', compact('revenueData', 'expenseData', 'totalRevenue', 'totalExpense', 'netProfitLoss', 'startDate', 'endDate'));
    }

    // ==========================================
    // 6. LAPORAN NERACA (BALANCE SHEET)
    // ==========================================
    public function balanceSheetIndex(Request $request)
    {
        $asOfDate = $request->input('as_of_date', date('Y-m-d'));
        $year = (int) date('Y', strtotime($asOfDate));
        $search = trim((string) $request->input('search', ''));

        $assetAccounts = ChartOfAccount::where('account_type', 'Asset')->orderBy('account_code')->get();
        $liabilityAccounts = ChartOfAccount::where('account_type', 'Liability')->orderBy('account_code')->get();
        $equityAccounts = ChartOfAccount::where('account_type', 'Equity')->orderBy('account_code')->get();

        $assetData = [];
        $totalAssets = 0;

        foreach ($assetAccounts as $acc) {
            $initBal = AccountingInitialBalance::where('chart_of_account_id', $acc->id)->where('fiscal_year', $year)->first();
            $initVal = $initBal ? ($initBal->debit_amount - $initBal->credit_amount) : 0;

            $trans = JournalEntryItem::where('chart_of_account_id', $acc->id)
                ->whereHas('journalEntry', function ($q) use ($asOfDate) {
                    $q->where('entry_date', '<=', $asOfDate);
                })->get();

            $transNet = 0;
            foreach ($trans as $t) {
                $transNet += ($t->debit_amount - $t->credit_amount);
            }

            $bal = $initVal + $transNet;
            if ($bal != 0) {
                $assetData[] = ['account' => $acc, 'balance' => $bal];
                $totalAssets += $bal;
            }
        }

        $liabilityData = [];
        $totalLiabilities = 0;

        foreach ($liabilityAccounts as $acc) {
            $initBal = AccountingInitialBalance::where('chart_of_account_id', $acc->id)->where('fiscal_year', $year)->first();
            $initVal = $initBal ? ($initBal->credit_amount - $initBal->debit_amount) : 0;

            $trans = JournalEntryItem::where('chart_of_account_id', $acc->id)
                ->whereHas('journalEntry', function ($q) use ($asOfDate) {
                    $q->where('entry_date', '<=', $asOfDate);
                })->get();

            $transNet = 0;
            foreach ($trans as $t) {
                $transNet += ($t->credit_amount - $t->debit_amount);
            }

            $bal = $initVal + $transNet;
            if ($bal != 0) {
                $liabilityData[] = ['account' => $acc, 'balance' => $bal];
                $totalLiabilities += $bal;
            }
        }

        $equityData = [];
        $totalEquity = 0;

        foreach ($equityAccounts as $acc) {
            $initBal = AccountingInitialBalance::where('chart_of_account_id', $acc->id)->where('fiscal_year', $year)->first();
            $initVal = $initBal ? ($initBal->credit_amount - $initBal->debit_amount) : 0;

            $trans = JournalEntryItem::where('chart_of_account_id', $acc->id)
                ->whereHas('journalEntry', function ($q) use ($asOfDate) {
                    $q->where('entry_date', '<=', $asOfDate);
                })->get();

            $transNet = 0;
            foreach ($trans as $t) {
                $transNet += ($t->credit_amount - $t->debit_amount);
            }

            $bal = $initVal + $transNet;
            if ($bal != 0) {
                $equityData[] = ['account' => $acc, 'balance' => $bal];
                $totalEquity += $bal;
            }
        }

        // Calculate Net Income for current year up to asOfDate
        $revTotal = JournalEntryItem::whereHas('account', function ($q) { $q->where('account_type', 'Revenue'); })
            ->whereHas('journalEntry', function ($q) use ($asOfDate) { $q->where('entry_date', '<=', $asOfDate); })
            ->sum('credit_amount') - JournalEntryItem::whereHas('account', function ($q) { $q->where('account_type', 'Revenue'); })
            ->whereHas('journalEntry', function ($q) use ($asOfDate) { $q->where('entry_date', '<=', $asOfDate); })
            ->sum('debit_amount');

        $expTotal = JournalEntryItem::whereHas('account', function ($q) { $q->where('account_type', 'Expense'); })
            ->whereHas('journalEntry', function ($q) use ($asOfDate) { $q->where('entry_date', '<=', $asOfDate); })
            ->sum('debit_amount') - JournalEntryItem::whereHas('account', function ($q) { $q->where('account_type', 'Expense'); })
            ->whereHas('journalEntry', function ($q) use ($asOfDate) { $q->where('entry_date', '<=', $asOfDate); })
            ->sum('credit_amount');

        $currentYearNetIncome = $revTotal - $expTotal;
        $totalLiabilitiesAndEquity = $totalLiabilities + $totalEquity + $currentYearNetIncome;

        // Filter displayed account rows if search is provided while preserving full Balance Sheet equation totals
        if ($search !== '') {
            $needle = mb_strtolower($search);
            $matchesSearch = function ($row) use ($needle) {
                $code = mb_strtolower((string) $row['account']->account_code);
                $name = mb_strtolower((string) $row['account']->account_name);

                return str_contains($code, $needle) || str_contains($name, $needle);
            };
            $assetData = array_values(array_filter($assetData, $matchesSearch));
            $liabilityData = array_values(array_filter($liabilityData, $matchesSearch));
            $equityData = array_values(array_filter($equityData, $matchesSearch));
        }

        if ($request->filled('export')) {
            $headers = ['Kelompok', 'Kode Akun', 'Nama Akun', 'Saldo (Rp)'];
            $rows = [];

            $rows[] = ['AKTIVA / ASET (ASSETS)', '', '', ''];
            foreach ($assetData as $row) {
                $rows[] = [
                    'Aset',
                    $row['account']->account_code,
                    $row['account']->account_name,
                    'Rp ' . number_format($row['balance'], 0, ',', '.'),
                ];
            }
            $rows[] = [
                'TOTAL AKTIVA / ASET',
                '',
                '',
                'Rp ' . number_format($totalAssets, 0, ',', '.'),
            ];

            $rows[] = ['KEWAJIBAN / UTANG (LIABILITIES)', '', '', ''];
            foreach ($liabilityData as $row) {
                $rows[] = [
                    'Kewajiban',
                    $row['account']->account_code,
                    $row['account']->account_name,
                    'Rp ' . number_format($row['balance'], 0, ',', '.'),
                ];
            }
            $rows[] = [
                'SUBTOTAL KEWAJIBAN',
                '',
                '',
                'Rp ' . number_format($totalLiabilities, 0, ',', '.'),
            ];

            $rows[] = ['MODAL / EKUITAS (EQUITY)', '', '', ''];
            foreach ($equityData as $row) {
                $rows[] = [
                    'Ekuitas',
                    $row['account']->account_code,
                    $row['account']->account_name,
                    'Rp ' . number_format($row['balance'], 0, ',', '.'),
                ];
            }
            $rows[] = [
                'Ekuitas',
                '3301',
                'Laba Tahun Berjalan (Net Income)',
                'Rp ' . number_format($currentYearNetIncome, 0, ',', '.'),
            ];
            $rows[] = [
                'SUBTOTAL MODAL & LABA BERJALAN',
                '',
                '',
                'Rp ' . number_format($totalEquity + $currentYearNetIncome, 0, ',', '.'),
            ];

            $rows[] = [
                'TOTAL PASIVA (KEWAJIBAN + EKUITAS)',
                '',
                '',
                'Rp ' . number_format($totalLiabilitiesAndEquity, 0, ',', '.'),
            ];

            $exportResponse = TableExporter::handle(
                $request->input('export'),
                'Laporan Neraca Keuangan (Balance Sheet)',
                $headers,
                $rows,
                'laporan_neraca_' . date('Ymd', strtotime($asOfDate)),
                [
                    'Posisi Per Tanggal' => date('d/m/Y', strtotime($asOfDate)),
                    'Pencarian' => $search,
                    'Status Persamaan' => abs($totalAssets - $totalLiabilitiesAndEquity) < 0.01 ? 'SEIMBANG / BALANCE' : 'BELUM SEIMBANG',
                ],
                'portrait'
            );

            if ($exportResponse !== null) {
                return $exportResponse;
            }
        }

        return view('accounting.reports.balance_sheet', compact(
            'assetData', 'liabilityData', 'equityData',
            'totalAssets', 'totalLiabilities', 'totalEquity',
            'currentYearNetIncome', 'totalLiabilitiesAndEquity', 'asOfDate'
        ));
    }

    // ==========================================
    // 7. TUTUP BUKU AKHIR TAHUN (YEAR-END CLOSING)
    // ==========================================
    public function closingIndex(Request $request)
    {
        $year = (int) $request->input('year', date('Y') - 1);
        $search = trim((string) $request->input('search', ''));
        $filterYear = trim((string) $request->input('filter_year', ''));

        $historyQuery = FiscalYearClosing::with(['closingJournalEntry', 'closedUser'])
            ->orderBy('fiscal_year', 'desc');

        if ($filterYear !== '') {
            $historyQuery->where('fiscal_year', (int) $filterYear);
        }

        if ($search !== '') {
            $historyQuery->where(function ($q) use ($search) {
                $q->where('fiscal_year', 'like', "%{$search}%")
                  ->orWhere('notes', 'like', "%{$search}%")
                  ->orWhereHas('closingJournalEntry', function ($jq) use ($search) {
                      $jq->where('journal_number', 'like', "%{$search}%");
                  })
                  ->orWhereHas('closedUser', function ($uq) use ($search) {
                      $uq->where('name', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('export')) {
            $exportHistory = (clone $historyQuery)->get();
            $headers = ['Tahun Buku', 'Waktu Eksekusi', 'Hasil Laba / Rugi Bersih (Rp)', 'No. Jurnal Penutup', 'Eksekutif / User', 'Catatan'];
            $rows = $exportHistory->map(function ($c) {
                return [
                    'Tahun ' . $c->fiscal_year,
                    $c->closed_at ? $c->closed_at->format('d/m/Y H:i') . ' WIB' : '-',
                    'Rp ' . number_format($c->net_profit_loss, 0, ',', '.'),
                    $c->closingJournalEntry ? $c->closingJournalEntry->journal_number : '-',
                    $c->closedUser ? $c->closedUser->name : 'System Admin',
                    $c->notes ?: '-',
                ];
            })->all();

            $exportResponse = TableExporter::handle(
                $request->input('export'),
                'Riwayat Tutup Buku Akhir Tahun',
                $headers,
                $rows,
                'riwayat_tutup_buku',
                [
                    'Filter Tahun' => $filterYear,
                    'Pencarian' => $search,
                ],
                'landscape'
            );

            if ($exportResponse !== null) {
                return $exportResponse;
            }
        }

        $perPage = TableExporter::perPage($request, 15);
        $closedHistory = $historyQuery->paginate($perPage)->withQueryString();

        $isClosed = FiscalYearClosing::where('fiscal_year', $year)->exists();

        // Calculate P&L for selected fiscal year
        $startDate = "{$year}-01-01";
        $endDate = "{$year}-12-31";

        $totalRevenue = JournalEntryItem::whereHas('account', function ($q) { $q->where('account_type', 'Revenue'); })
            ->whereHas('journalEntry', function ($q) use ($startDate, $endDate) { $q->whereBetween('entry_date', [$startDate, $endDate]); })
            ->sum('credit_amount') - JournalEntryItem::whereHas('account', function ($q) { $q->where('account_type', 'Revenue'); })
            ->whereHas('journalEntry', function ($q) use ($startDate, $endDate) { $q->whereBetween('entry_date', [$startDate, $endDate]); })
            ->sum('debit_amount');

        $totalExpense = JournalEntryItem::whereHas('account', function ($q) { $q->where('account_type', 'Expense'); })
            ->whereHas('journalEntry', function ($q) use ($startDate, $endDate) { $q->whereBetween('entry_date', [$startDate, $endDate]); })
            ->sum('debit_amount') - JournalEntryItem::whereHas('account', function ($q) { $q->where('account_type', 'Expense'); })
            ->whereHas('journalEntry', function ($q) use ($startDate, $endDate) { $q->whereBetween('entry_date', [$startDate, $endDate]); })
            ->sum('credit_amount');

        $netProfitLoss = $totalRevenue - $totalExpense;

        $retainedAccount = ChartOfAccount::where('account_code', '3201')->first() ?: ChartOfAccount::where('account_type', 'Equity')->first();

        return view('accounting.closing.index', compact(
            'year', 'closedHistory', 'isClosed', 'totalRevenue', 'totalExpense', 'netProfitLoss', 'retainedAccount'
        ));
    }

    public function closingStore(Request $request)
    {
        $year = (int) $request->input('fiscal_year');

        if (FiscalYearClosing::where('fiscal_year', $year)->exists()) {
            return redirect()->back()->with('error', "Proses tutup buku untuk tahun {$year} sudah pernah dilakukan sebelumnya.");
        }

        $startDate = "{$year}-01-01";
        $endDate = "{$year}-12-31";

        $retainedAccount = ChartOfAccount::where('account_code', '3201')->first() ?: ChartOfAccount::where('account_type', 'Equity')->firstOrFail();

        DB::transaction(function () use ($year, $startDate, $endDate, $retainedAccount, $request) {
            $revenueAccounts = ChartOfAccount::where('account_type', 'Revenue')->get();
            $expenseAccounts = ChartOfAccount::where('account_type', 'Expense')->get();

            $totalRevenue = 0;
            $totalExpense = 0;
            $journalItems = [];

            // 1. Close Revenue Accounts (Debit Revenue, Credit Total)
            foreach ($revenueAccounts as $acc) {
                $net = JournalEntryItem::where('chart_of_account_id', $acc->id)
                    ->whereHas('journalEntry', function ($q) use ($startDate, $endDate) { $q->whereBetween('entry_date', [$startDate, $endDate]); })
                    ->sum('credit_amount') - JournalEntryItem::where('chart_of_account_id', $acc->id)
                    ->whereHas('journalEntry', function ($q) use ($startDate, $endDate) { $q->whereBetween('entry_date', [$startDate, $endDate]); })
                    ->sum('debit_amount');

                if ($net > 0) {
                    $journalItems[] = ['account_id' => $acc->id, 'debit' => $net, 'credit' => 0, 'memo' => "Penutupan Akun Pendapatan {$acc->account_name} Tahun {$year}"];
                    $totalRevenue += $net;
                }
            }

            // 2. Close Expense Accounts (Credit Expense, Debit Total)
            foreach ($expenseAccounts as $acc) {
                $net = JournalEntryItem::where('chart_of_account_id', $acc->id)
                    ->whereHas('journalEntry', function ($q) use ($startDate, $endDate) { $q->whereBetween('entry_date', [$startDate, $endDate]); })
                    ->sum('debit_amount') - JournalEntryItem::where('chart_of_account_id', $acc->id)
                    ->whereHas('journalEntry', function ($q) use ($startDate, $endDate) { $q->whereBetween('entry_date', [$startDate, $endDate]); })
                    ->sum('credit_amount');

                if ($net > 0) {
                    $journalItems[] = ['account_id' => $acc->id, 'debit' => 0, 'credit' => $net, 'memo' => "Penutupan Akun Beban {$acc->account_name} Tahun {$year}"];
                    $totalExpense += $net;
                }
            }

            $netProfitLoss = $totalRevenue - $totalExpense;

            // 3. Transfer Net Profit/Loss to Retained Earnings
            if ($netProfitLoss > 0) {
                $journalItems[] = ['account_id' => $retainedAccount->id, 'debit' => 0, 'credit' => $netProfitLoss, 'memo' => "Transfer Laba Bersih Tahun {$year} ke Laba Ditahan"];
            } elseif ($netProfitLoss < 0) {
                $journalItems[] = ['account_id' => $retainedAccount->id, 'debit' => abs($netProfitLoss), 'credit' => 0, 'memo' => "Transfer Rugi Bersih Tahun {$year} ke Laba Ditahan"];
            }

            $journalNum = "CLS-{$year}-3112";
            $journal = JournalEntry::create([
                'journal_number' => $journalNum,
                'entry_date' => $endDate,
                'reference_number' => "TUTUP-BUKU-{$year}",
                'description' => "Jurnal Penutup Akhir Tahun Buku {$year}",
                'total_debit' => max($totalRevenue, $totalExpense),
                'total_credit' => max($totalRevenue, $totalExpense),
                'is_closing_entry' => true,
                'created_by_user_id' => Auth::id(),
            ]);

            foreach ($journalItems as $ji) {
                JournalEntryItem::create([
                    'journal_entry_id' => $journal->id,
                    'chart_of_account_id' => $ji['account_id'],
                    'debit_amount' => $ji['debit'],
                    'credit_amount' => $ji['credit'],
                    'memo' => $ji['memo'],
                ]);
            }

            // 4. Record Fiscal Year Closing Log
            FiscalYearClosing::create([
                'fiscal_year' => $year,
                'closed_at' => now(),
                'net_profit_loss' => $netProfitLoss,
                'closing_journal_entry_id' => $journal->id,
                'closed_by_user_id' => Auth::id(),
                'notes' => $request->input('notes'),
            ]);

            // 5. Automatically Carry Forward Real Account Ending Balances as Initial Balances for Next Year (Year + 1)
            $nextYear = $year + 1;
            $realAccounts = ChartOfAccount::whereIn('account_type', ['Asset', 'Liability', 'Equity'])->get();

            foreach ($realAccounts as $acc) {
                $initBal = AccountingInitialBalance::where('chart_of_account_id', $acc->id)->where('fiscal_year', $year)->first();
                $initDebit = $initBal ? $initBal->debit_amount : 0;
                $initCredit = $initBal ? $initBal->credit_amount : 0;

                $transDebit = JournalEntryItem::where('chart_of_account_id', $acc->id)
                    ->whereHas('journalEntry', function ($q) use ($startDate, $endDate) { $q->whereBetween('entry_date', [$startDate, $endDate]); })
                    ->sum('debit_amount');

                $transCredit = JournalEntryItem::where('chart_of_account_id', $acc->id)
                    ->whereHas('journalEntry', function ($q) use ($startDate, $endDate) { $q->whereBetween('entry_date', [$startDate, $endDate]); })
                    ->sum('credit_amount');

                $totalDebitAcc = $initDebit + $transDebit;
                $totalCreditAcc = $initCredit + $transCredit;

                if ($acc->normal_balance === 'Debit') {
                    $netEnding = $totalDebitAcc - $totalCreditAcc;
                    $nextDebit = $netEnding > 0 ? $netEnding : 0;
                    $nextCredit = $netEnding < 0 ? abs($netEnding) : 0;
                } else {
                    $netEnding = $totalCreditAcc - $totalDebitAcc;
                    $nextCredit = $netEnding > 0 ? $netEnding : 0;
                    $nextDebit = $netEnding < 0 ? abs($netEnding) : 0;
                }

                if ($nextDebit > 0 || $nextCredit > 0) {
                    AccountingInitialBalance::updateOrCreate(
                        ['chart_of_account_id' => $acc->id, 'fiscal_year' => $nextYear],
                        ['debit_amount' => $nextDebit, 'credit_amount' => $nextCredit]
                    );
                }
            }
        });

        return redirect()->route('accounting.closing.index')->with('success', "Proses Tutup Buku Akhir Tahun {$year} telah BERHASIL dilaksanakan. Jurnal penutup diterbitkan & Saldo awal tahun {$year} + 1 diaktifkan.");
    }
}
