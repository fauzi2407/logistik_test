@extends('layouts.app')

@section('title', 'Saldo Awal Akun Keuangan')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="p-6 rounded-2xl bg-white border border-slate-200/80 shadow-sm flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-extrabold text-slate-900 tracking-tight">Saldo Awal Akun (Initial Balances)</h2>
            <p class="text-xs text-slate-500 mt-0.5">Penetapan saldo awal akun pada pembukaan tahun buku akuntansi.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @include('partials.export_buttons')
        </div>
    </div>

    <!-- Filter Form -->
    <form action="{{ route('accounting.initial-balances.index') }}" method="GET" class="p-4 bg-white rounded-2xl border border-slate-200/80 shadow-sm flex flex-wrap items-center justify-between gap-3 text-xs font-bold">
        <div class="flex flex-wrap items-center gap-2 flex-1">
            <span class="text-slate-500">Tahun Buku:</span>
            <select name="year" onchange="this.form.submit()" class="px-3 py-2 rounded-xl border border-slate-300 bg-white text-slate-800">
                @for($y = date('Y') + 1; $y >= 2024; $y--)
                    <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>Tahun {{ $y }}</option>
                @endfor
            </select>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari kode / nama akun..." class="px-3 py-2 rounded-xl border border-slate-300 text-slate-800 w-full sm:w-60">
            <select name="type" onchange="this.form.submit()" class="px-3 py-2 rounded-xl border border-slate-300 bg-white text-slate-800">
                <option value="">Semua Tipe Akun</option>
                <option value="Asset" {{ request('type') === 'Asset' ? 'selected' : '' }}>Asset (Aktiva)</option>
                <option value="Liability" {{ request('type') === 'Liability' ? 'selected' : '' }}>Liability (Kewajiban)</option>
                <option value="Equity" {{ request('type') === 'Equity' ? 'selected' : '' }}>Equity (Modal)</option>
                <option value="Revenue" {{ request('type') === 'Revenue' ? 'selected' : '' }}>Revenue (Pendapatan)</option>
                <option value="Expense" {{ request('type') === 'Expense' ? 'selected' : '' }}>Expense (Beban)</option>
            </select>
        </div>

        <div class="flex items-center gap-2">
            @include('partials.per_page_select', ['default' => 15])
            <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold transition">
                <i class="fa-solid fa-magnifying-glass mr-1"></i> Filter
            </button>
            @if(request()->filled('search') || request()->filled('type'))
                <a href="{{ route('accounting.initial-balances.index', ['year' => $year]) }}" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold transition">
                    Reset
                </a>
            @endif
        </div>
    </form>

    <!-- Balance Status Banner -->
    <div class="p-4 rounded-2xl {{ abs($totalDebit - $totalCredit) < 0.01 ? 'bg-emerald-50 border border-emerald-200 text-emerald-900' : 'bg-rose-50 border border-rose-200 text-rose-900' }} flex items-center justify-between text-xs font-bold">
        <div class="flex items-center space-x-2">
            @if(abs($totalDebit - $totalCredit) < 0.01)
                <i class="fa-solid fa-scale-balanced text-emerald-600 text-lg"></i>
                <span>Status Saldo Awal Tahun {{ $year }}: <strong class="text-emerald-700">SEIMBANG / BALANCE</strong></span>
            @else
                <i class="fa-solid fa-triangle-exclamation text-rose-600 text-lg"></i>
                <span>Status Saldo Awal Tahun {{ $year }}: <strong class="text-rose-700">BELUM SEIMBANG (Selisih: Rp {{ number_format(abs($totalDebit - $totalCredit), 0, ',', '.') }})</strong></span>
            @endif
        </div>
        <div class="flex items-center space-x-4 font-mono">
            <span>Total Debit: <strong>Rp {{ number_format($totalDebit, 0, ',', '.') }}</strong></span>
            <span>Total Kredit: <strong>Rp {{ number_format($totalCredit, 0, ',', '.') }}</strong></span>
        </div>
    </div>

    <!-- Form Saldo Awal Table -->
    <form action="{{ route('accounting.initial-balances.store') }}" method="POST" class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden space-y-4">
        @csrf
        <input type="hidden" name="fiscal_year" value="{{ $year }}">
        <input type="hidden" name="redirect_search" value="{{ request('search') }}">
        <input type="hidden" name="redirect_type" value="{{ request('type') }}">
        <input type="hidden" name="redirect_per_page" value="{{ request('per_page') }}">
        <input type="hidden" name="redirect_page" value="{{ request('page') }}">

        <div class="p-4 border-b border-slate-100 bg-slate-50/50 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="text-xs font-extrabold text-slate-900 uppercase tracking-wider">
                    <i class="fa-solid fa-calculator text-indigo-600 mr-2"></i> Input Nominal Saldo Awal Tahun {{ $year }} ({{ number_format($accounts->total(), 0, ',', '.') }} Akun)
                </h3>
                @if($accounts->total() > 0)
                    <p class="text-[11px] text-slate-500 mt-0.5">Menampilkan {{ $accounts->firstItem() }}–{{ $accounts->lastItem() }} dari {{ $accounts->total() }} akun aktif.</p>
                @endif
            </div>
            <button type="submit" class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-md transition">
                <i class="fa-solid fa-floppy-disk mr-1.5"></i> Simpan Saldo Awal
            </button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-100/70 text-slate-600 uppercase tracking-wider font-bold border-b border-slate-200">
                    <tr>
                        <th class="p-4 w-32">Kode Akun</th>
                        <th class="p-4">Nama Akun COA</th>
                        <th class="p-4">Tipe Akun</th>
                        <th class="p-4 w-48 text-right">Debit (Rp)</th>
                        <th class="p-4 w-48 text-right">Kredit (Rp)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium">
                    @forelse($accounts as $acc)
                        @php
                            $bal = $savedBalances->get($acc->id);
                            $deb = $bal ? $bal->debit_amount : 0;
                            $cred = $bal ? $bal->credit_amount : 0;
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="p-4 font-mono font-black text-indigo-600">{{ $acc->account_code }}</td>
                            <td class="p-4 font-bold text-slate-900">{{ $acc->account_name }}</td>
                            <td class="p-4">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold border {{ $acc->type_badge_class }}">
                                    {{ $acc->account_type }} ({{ $acc->normal_balance }})
                                </span>
                            </td>
                            <td class="p-3 text-right">
                                <input type="number" step="0.01" min="0" name="balances[{{ $acc->id }}][debit]" value="{{ $deb ?: '' }}" placeholder="0" class="w-40 px-3 py-1.5 rounded-xl border border-slate-300 text-right font-mono font-bold text-slate-900 focus:ring-2 focus:ring-indigo-500">
                            </td>
                            <td class="p-3 text-right">
                                <input type="number" step="0.01" min="0" name="balances[{{ $acc->id }}][credit]" value="{{ $cred ?: '' }}" placeholder="0" class="w-40 px-3 py-1.5 rounded-xl border border-slate-300 text-right font-mono font-bold text-slate-900 focus:ring-2 focus:ring-indigo-500">
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="p-8 text-center text-slate-400">Tidak ada akun yang cocok dengan filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 bg-slate-50 border-t border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <div class="flex-1">
                @if($accounts->hasPages())
                    {{ $accounts->links() }}
                @endif
            </div>
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-lg transition">
                <i class="fa-solid fa-floppy-disk mr-1.5"></i> Simpan Saldo Awal Tahun {{ $year }}
            </button>
        </div>
    </form>
</div>
@endsection
