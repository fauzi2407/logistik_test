@extends('layouts.app')

@section('title', 'Buku Manual Penggunaan Aplikasi')

@push('styles')
<style>
    html { scroll-behavior: smooth; }
    @media print {
        #mainSidebar, header, .no-print { display: none !important; }
        body, main { overflow: visible !important; height: auto !important; background: #fff !important; padding: 0 !important; }
        .manual-card { break-inside: avoid; box-shadow: none !important; border: 1px solid #cbd5e1 !important; margin-bottom: 1.5rem !important; }
        .manual-illustration-box { break-inside: avoid; }
    }
</style>
@endpush

@section('content')
@php
    $appName = \App\Models\AppSetting::get('app_name', 'AWX Logistics');
    $currentRole = Auth::user()->role ?? 'admin';
@endphp

<div class="space-y-6">
    <!-- Hero Banner Buku Manual -->
    <div class="p-6 md:p-8 rounded-3xl bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 text-white shadow-xl relative overflow-hidden">
        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div class="max-w-2xl">
                <div class="inline-flex items-center space-x-2 px-3 py-1 rounded-full bg-amber-500/20 border border-amber-400/30 text-amber-300 text-xs font-extrabold uppercase tracking-wider mb-3">
                    <i class="fa-solid fa-book-open"></i>
                    <span>Dokumentasi Resmi & Panduan Bergambar Per Menu</span>
                </div>
                <h1 class="text-2xl md:text-3xl font-black tracking-tight leading-tight">
                    Buku Manual Penggunaan Aplikasi {{ $appName }}
                </h1>
                <p class="text-slate-300 text-xs md:text-sm mt-2 leading-relaxed">
                    Panduan langkah demi langkah (<em>step-by-step</em>) dilengkapi <strong>Gambar Ilustrasi Layar Bernomor (① ② ③)</strong> untuk penggunaan masing-masing menu di dalam aplikasi. Klik pada gambar ilustrasi mana pun untuk memperbesar tampilan layar.
                </p>
                <div class="flex flex-wrap items-center gap-2 mt-4 text-[11px] text-slate-300">
                    <span class="px-2.5 py-1 rounded-lg bg-slate-800/90 border border-slate-700 font-semibold">
                        <i class="fa-solid fa-user-shield text-indigo-400 mr-1"></i> Role Aktif: <strong class="text-white uppercase">{{ $currentRole }}</strong>
                    </span>
                    <span class="px-2.5 py-1 rounded-lg bg-slate-800/90 border border-slate-700 font-semibold">
                        <i class="fa-solid fa-image text-emerald-400 mr-1"></i> 34 Gambar Ilustrasi Menu
                    </span>
                    <span class="px-2.5 py-1 rounded-lg bg-slate-800/90 border border-slate-700 font-semibold">
                        <i class="fa-solid fa-magnifying-glass-plus text-amber-400 mr-1"></i> Klik Gambar untuk Zoom
                    </span>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row lg:flex-col gap-2.5 shrink-0 no-print">
                <button type="button" onclick="window.print()" class="px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-extrabold text-xs shadow-lg shadow-amber-500/20 transition inline-flex items-center justify-center space-x-2">
                    <i class="fa-solid fa-print"></i>
                    <span>Cetak / Simpan PDF Manual</span>
                </button>
                <button type="button" id="toggleIllustrationsBtn" onclick="toggleAllIllustrations()" class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 font-bold text-xs border border-slate-700 transition inline-flex items-center justify-center space-x-2">
                    <i class="fa-solid fa-images text-amber-400"></i>
                    <span>Sembunyikan / Tampilkan Ilustrasi</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Bar Pencarian & Filter Kategori Menu (No-Print) -->
    <div class="bg-white p-4 md:p-5 rounded-2xl border border-slate-200/80 shadow-sm space-y-4 no-print">
        <div class="flex flex-col md:flex-row items-stretch md:items-center justify-between gap-4">
            <!-- Instant Search Input -->
            <div class="relative flex-1">
                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                <input
                    type="text"
                    id="manualSearchInput"
                    onkeyup="filterManualSections()"
                    placeholder="Cari nama menu atau cara penggunaan (contoh: POS, DO, Resi, Manifes, COA, Jurnal, Kasbon, Wilayah, Role)..."
                    class="w-full pl-10 pr-10 py-2.5 rounded-xl border border-slate-300 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 text-xs font-semibold text-slate-800 outline-none transition"
                >
                <button type="button" id="clearSearchBtn" onclick="clearManualSearch()" class="hidden absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                    <i class="fa-solid fa-circle-xmark"></i>
                </button>
            </div>

            <!-- Filter Kategori Menu Pills -->
            <div class="flex items-center gap-1.5 overflow-x-auto pb-1 md:pb-0">
                <button type="button" onclick="filterByRole('all')" data-role-btn="all" class="role-filter-btn px-3 py-2 rounded-xl text-xs font-extrabold bg-slate-900 text-white transition shrink-0">
                    Semua Menu (34)
                </button>
                <button type="button" onclick="filterByRole('analitik')" data-role-btn="analitik" class="role-filter-btn px-3 py-2 rounded-xl text-xs font-bold bg-slate-100 text-slate-600 hover:bg-slate-200 transition shrink-0">
                    <i class="fa-solid fa-chart-line mr-1 text-indigo-500"></i> Utama & Analitik
                </button>
                <button type="button" onclick="filterByRole('operasional')" data-role-btn="operasional" class="role-filter-btn px-3 py-2 rounded-xl text-xs font-bold bg-slate-100 text-slate-600 hover:bg-slate-200 transition shrink-0">
                    <i class="fa-solid fa-boxes-stacked mr-1 text-emerald-500"></i> Operasional Logistik
                </button>
                <button type="button" onclick="filterByRole('accounting')" data-role-btn="accounting" class="role-filter-btn px-3 py-2 rounded-xl text-xs font-bold bg-slate-100 text-slate-600 hover:bg-slate-200 transition shrink-0">
                    <i class="fa-solid fa-scale-balanced mr-1 text-purple-500"></i> Akuntansi & Keuangan
                </button>
                <button type="button" onclick="filterByRole('master')" data-role-btn="master" class="role-filter-btn px-3 py-2 rounded-xl text-xs font-bold bg-slate-100 text-slate-600 hover:bg-slate-200 transition shrink-0">
                    <i class="fa-solid fa-sliders mr-1 text-rose-500"></i> Master Data & Sistem
                </button>
                <button type="button" onclick="filterByRole('portal')" data-role-btn="portal" class="role-filter-btn px-3 py-2 rounded-xl text-xs font-bold bg-slate-100 text-slate-600 hover:bg-slate-200 transition shrink-0">
                    <i class="fa-solid fa-mobile-screen mr-1 text-amber-500"></i> Portal Kurir & Customer
                </button>
            </div>
        </div>
    </div>

    <!-- Layout Utama: Sidebar Daftar Isi + Konten Bab Manual -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Daftar Isi (Sticky Sidebar Kiri) -->
        <aside class="lg:col-span-3 bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4 lg:sticky lg:top-4 no-print max-h-[85vh] overflow-y-auto">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-3">
                <h2 class="text-xs font-extrabold text-slate-900 uppercase tracking-wider flex items-center">
                    <i class="fa-solid fa-list-check text-indigo-600 mr-2"></i> Daftar Isi Panduan
                </h2>
                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700">Bab 1 - 8</span>
            </div>
            <nav class="space-y-1 text-xs font-bold">
                <a href="#bab-1" class="flex items-center space-x-2.5 px-3 py-2 rounded-xl text-slate-600 hover:bg-slate-100 hover:text-slate-900 transition">
                    <span class="w-5 h-5 rounded-lg bg-slate-900 text-white text-[10px] flex items-center justify-center shrink-0">1</span>
                    <span class="truncate">Pengenalan & Role Akses</span>
                </a>
                <a href="#bab-2" class="flex items-center space-x-2.5 px-3 py-2 rounded-xl text-slate-600 hover:bg-slate-100 hover:text-slate-900 transition">
                    <span class="w-5 h-5 rounded-lg bg-indigo-600 text-white text-[10px] flex items-center justify-center shrink-0">2</span>
                    <span class="truncate">Alur Kerja End-to-End</span>
                </a>
                <a href="#bab-3" class="flex items-center space-x-2.5 px-3 py-2 rounded-xl text-slate-600 hover:bg-slate-100 hover:text-slate-900 transition">
                    <span class="w-5 h-5 rounded-lg bg-blue-600 text-white text-[10px] flex items-center justify-center shrink-0">3</span>
                    <span class="truncate">Menu Utama & Analitik (4)</span>
                </a>
                <a href="#bab-4" class="flex items-center space-x-2.5 px-3 py-2 rounded-xl text-slate-600 hover:bg-slate-100 hover:text-slate-900 transition">
                    <span class="w-5 h-5 rounded-lg bg-emerald-600 text-white text-[10px] flex items-center justify-center shrink-0">4</span>
                    <span class="truncate">Menu Operasional Logistik (11)</span>
                </a>
                <a href="#bab-5" class="flex items-center space-x-2.5 px-3 py-2 rounded-xl text-slate-600 hover:bg-slate-100 hover:text-slate-900 transition">
                    <span class="w-5 h-5 rounded-lg bg-purple-600 text-white text-[10px] flex items-center justify-center shrink-0">5</span>
                    <span class="truncate">Menu Akuntansi & Keuangan (7)</span>
                </a>
                <a href="#bab-6" class="flex items-center space-x-2.5 px-3 py-2 rounded-xl text-slate-600 hover:bg-slate-100 hover:text-slate-900 transition">
                    <span class="w-5 h-5 rounded-lg bg-rose-600 text-white text-[10px] flex items-center justify-center shrink-0">6</span>
                    <span class="truncate">Menu Master Data & Sistem (8)</span>
                </a>
                <a href="#bab-7" class="flex items-center space-x-2.5 px-3 py-2 rounded-xl text-slate-600 hover:bg-slate-100 hover:text-slate-900 transition">
                    <span class="w-5 h-5 rounded-lg bg-amber-500 text-slate-950 text-[10px] flex items-center justify-center shrink-0">7</span>
                    <span class="truncate">Portal Kurir, Customer & Publik</span>
                </a>
                <a href="#bab-8" class="flex items-center space-x-2.5 px-3 py-2 rounded-xl text-slate-600 hover:bg-slate-100 hover:text-slate-900 transition">
                    <span class="w-5 h-5 rounded-lg bg-slate-700 text-white text-[10px] flex items-center justify-center shrink-0">8</span>
                    <span class="truncate">FAQ & Troubleshooting</span>
                </a>
            </nav>

            <!-- Info Bantuan Cepat -->
            <div class="mt-4 pt-4 border-t border-slate-100">
                <div class="p-3 rounded-xl bg-amber-50 border border-amber-200/80 text-[11px] text-amber-900 space-y-1.5">
                    <div class="font-extrabold flex items-center space-x-1.5">
                        <i class="fa-solid fa-magnifying-glass-plus text-amber-600"></i>
                        <span>Petunjuk Gambar Ilustrasi</span>
                    </div>
                    <p class="leading-relaxed text-amber-800">
                        Angka penanda <strong class="px-1.5 py-0.2 rounded bg-amber-500 text-slate-950">1</strong> <strong class="px-1.5 py-0.2 rounded bg-amber-500 text-slate-950">2</strong> <strong class="px-1.5 py-0.2 rounded bg-amber-500 text-slate-950">3</strong> pada setiap gambar ilustrasi sesuai dengan nomor urutan langkah penggunaan di bawahnya.
                    </p>
                </div>
            </div>
        </aside>

        <!-- Konten Utama Bab Manual -->
        <div class="lg:col-span-9 space-y-6" id="manualContentContainer">

            <!-- ================================================================= -->
            <!-- BAB 1: PENGENALAN SISTEM & HAK AKSES ROLE                         -->
            <!-- ================================================================= -->
            <section id="bab-1" data-roles="all analitik operasional accounting master portal" class="manual-section manual-card bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="p-5 md:p-6 bg-slate-900 text-white flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <span class="w-9 h-9 rounded-xl bg-indigo-500 text-white font-black text-sm flex items-center justify-center shadow">01</span>
                        <div>
                            <h2 class="text-base md:text-lg font-extrabold tracking-tight">Pengenalan Sistem & Matriks Hak Akses Role</h2>
                            <p class="text-xs text-slate-400">Struktur pengguna, pembagian hak akses (RBAC), dan cara login ke dalam aplikasi</p>
                        </div>
                    </div>
                    <i class="fa-solid fa-users-gear text-2xl text-slate-700 hidden sm:block"></i>
                </div>

                <div class="p-5 md:p-6 space-y-5 text-xs text-slate-700 leading-relaxed">
                    <p>
                        Aplikasi <strong>{{ $appName }}</strong> menggunakan kontrol akses berbasis peran (<em>Role-Based Access Control</em>) di mana daftar menu di sidebar kiri dan tombol aksi (<strong>Lihat, Tambah, Edit, Hapus, Lihat Gaji, Edit Gaji</strong>) menyesuaikan dengan role akun yang sedang login.
                    </p>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="px-2.5 py-1 rounded-lg bg-indigo-100 text-indigo-800 font-extrabold text-[11px] uppercase">1. Administrator (admin)</span>
                                <span class="text-[11px] font-mono text-slate-500">admin@logistik.com</span>
                            </div>
                            <p class="text-slate-600">
                                <strong>Super Admin</strong> dengan akses penuh ke seluruh 30+ menu: Analitik, Operasional Logistik, POS Kasir, Akuntansi & Keuangan, Master Data, Manajemen Role & Menu, serta Pengaturan Web.
                            </p>
                        </div>

                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="px-2.5 py-1 rounded-lg bg-emerald-100 text-emerald-800 font-extrabold text-[11px] uppercase">2. Staf Operasional Hub (staff)</span>
                                <span class="text-[11px] font-mono text-slate-500">staff@logistik.com</span>
                            </div>
                            <p class="text-slate-600">
                                Mengelola operasional harian di Hub/Cabang: Kasir POS, Data Customer, Pesan CS, DO / Surat Jalan, Resi AWB, Manifes Kurir, Penggajian, Kasbon, Pembelian PO, dan Akuntansi.
                            </p>
                        </div>

                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="px-2.5 py-1 rounded-lg bg-amber-100 text-amber-900 font-extrabold text-[11px] uppercase">3. Kurir / Driver (courier)</span>
                                <span class="text-[11px] font-mono text-slate-500">kurir1@logistik.com</span>
                            </div>
                            <p class="text-slate-600">
                                Portal khusus kurir lapangan untuk memantau tugas pengiriman aktif, melakukan scan QR AWB (Mobile ePOD), mengunggah bukti foto & tanda tangan penerima, melihat slip gaji, dan mengajukan kasbon.
                            </p>
                        </div>

                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="px-2.5 py-1 rounded-lg bg-sky-100 text-sky-800 font-extrabold text-[11px] uppercase">4. Customer / Klien (customer)</span>
                                <span class="text-[11px] font-mono text-slate-500">customer@indofood.com</span>
                            </div>
                            <p class="text-slate-600">
                                Portal mandiri untuk pelanggan B2B/Korporat guna membuat Delivery Order (manual atau import CSV banyak penerima), mencetak resi massal (Print Multiple), memantau resi, dan ekspor laporan POD ke Excel.
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ================================================================= -->
            <!-- BAB 2: ALUR KERJA END-TO-END PENGIRIMAN (SOP 5 TAHAP)             -->
            <!-- ================================================================= -->
            <section id="bab-2" data-roles="all analitik operasional portal" class="manual-section manual-card bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="p-5 md:p-6 bg-indigo-950 text-white flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <span class="w-9 h-9 rounded-xl bg-amber-500 text-slate-950 font-black text-sm flex items-center justify-center shadow">02</span>
                        <div>
                            <h2 class="text-base md:text-lg font-extrabold tracking-tight">Alur Kerja End-to-End Pengiriman (SOP 5 Tahap)</h2>
                            <p class="text-xs text-indigo-200">Urutan keterkaitan antar menu dari penerimaan barang hingga penagihan & akuntansi</p>
                        </div>
                    </div>
                    <i class="fa-solid fa-route text-2xl text-indigo-400/50 hidden sm:block"></i>
                </div>

                <div class="p-5 md:p-6 space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-5 gap-3 text-xs">
                        <div class="p-4 rounded-2xl bg-indigo-50/70 border border-indigo-200">
                            <div class="flex items-center justify-between mb-2">
                                <span class="px-2 py-0.5 rounded-md bg-indigo-600 text-white font-black text-[10px]">TAHAP 1</span>
                                <i class="fa-solid fa-file-circle-plus text-indigo-600 text-base"></i>
                            </div>
                            <h3 class="font-extrabold text-slate-900 mb-1">Order Masuk (POS / DO)</h3>
                            <p class="text-slate-600 text-[11px] leading-relaxed">
                                Pelanggan loket dilayani via <strong>Menu Kasir / POS</strong>, sedangkan pelanggan korporat membuat <strong>DO / Surat Jalan</strong>.
                            </p>
                        </div>

                        <div class="p-4 rounded-2xl bg-emerald-50/70 border border-emerald-200">
                            <div class="flex items-center justify-between mb-2">
                                <span class="px-2 py-0.5 rounded-md bg-emerald-600 text-white font-black text-[10px]">TAHAP 2</span>
                                <i class="fa-solid fa-barcode text-emerald-600 text-base"></i>
                            </div>
                            <h3 class="font-extrabold text-slate-900 mb-1">Terbit Resi (AWB)</h3>
                            <p class="text-slate-600 text-[11px] leading-relaxed">
                                Nomor resi diterbitkan di menu <strong>Resi Pengiriman (AWB)</strong>. Cetak <strong>Label AWB</strong> ber-QR Code dan tempel pada paket.
                            </p>
                        </div>

                        <div class="p-4 rounded-2xl bg-amber-50/70 border border-amber-200">
                            <div class="flex items-center justify-between mb-2">
                                <span class="px-2 py-0.5 rounded-md bg-amber-500 text-slate-950 font-black text-[10px]">TAHAP 3</span>
                                <i class="fa-solid fa-clipboard-list text-amber-600 text-base"></i>
                            </div>
                            <h3 class="font-extrabold text-slate-900 mb-1">Manifes & Surat Tugas</h3>
                            <p class="text-slate-600 text-[11px] leading-relaxed">
                                Staf membuat <strong>Penugasan Kurir & Manifes</strong>, memilih kurir & kendaraan, lalu mencetak dokumen Manifes Jalan.
                            </p>
                        </div>

                        <div class="p-4 rounded-2xl bg-sky-50/70 border border-sky-200">
                            <div class="flex items-center justify-between mb-2">
                                <span class="px-2 py-0.5 rounded-md bg-sky-600 text-white font-black text-[10px]">TAHAP 4</span>
                                <i class="fa-solid fa-qrcode text-sky-600 text-base"></i>
                            </div>
                            <h3 class="font-extrabold text-slate-900 mb-1">Scan QR & Mobile ePOD</h3>
                            <p class="text-slate-600 text-[11px] leading-relaxed">
                                Kurir scan QR pada label AWB untuk update lokasi transit hingga <em>Out for Delivery</em> dan input bukti terima (Foto, TTD & GPS).
                            </p>
                        </div>

                        <div class="p-4 rounded-2xl bg-purple-50/70 border border-purple-200">
                            <div class="flex items-center justify-between mb-2">
                                <span class="px-2 py-0.5 rounded-md bg-purple-600 text-white font-black text-[10px]">TAHAP 5</span>
                                <i class="fa-solid fa-file-invoice-dollar text-purple-600 text-base"></i>
                            </div>
                            <h3 class="font-extrabold text-slate-900 mb-1">Invoice, Gaji & Jurnal</h3>
                            <p class="text-slate-600 text-[11px] leading-relaxed">
                                Terbitkan <strong>Invoice Penagihan</strong>, proses komisi di <strong>Penggajian Kurir</strong>, dan catat transaksi di <strong>Jurnal Akuntansi</strong>.
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ================================================================= -->
            <!-- BAB 3: CARA PENGGUNAAN MENU UTAMA & ANALITIK (MENU 1 - 4)         -->
            <!-- ================================================================= -->
            <section id="bab-3" data-roles="all analitik" class="manual-section manual-card bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="p-5 md:p-6 bg-blue-950 text-white flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <span class="w-9 h-9 rounded-xl bg-blue-500 text-white font-black text-sm flex items-center justify-center shadow">03</span>
                        <div>
                            <h2 class="text-base md:text-lg font-extrabold tracking-tight">Cara Penggunaan Menu Kategori: Utama & Analitik</h2>
                            <p class="text-xs text-blue-200">Panduan detail beserta gambar ilustrasi untuk menu Dashboard Analytics, Pusat Notifikasi, Laporan Keputusan SLA, dan Buku Manual</p>
                        </div>
                    </div>
                    <i class="fa-solid fa-chart-line text-2xl text-blue-400/50 hidden sm:block"></i>
                </div>

                <div class="p-5 md:p-6 space-y-6 text-xs text-slate-700">
                    <!-- Menu 1: Dashboard Analytics -->
                    <div class="p-4 md:p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-2.5">
                            <div>
                                <span class="text-[10px] font-extrabold uppercase px-2 py-0.5 rounded bg-blue-100 text-blue-800 mr-1.5">Menu #1</span>
                                <h3 class="inline text-sm font-extrabold text-slate-900"><i class="fa-solid fa-chart-line text-blue-600 mr-1"></i> Dashboard Analytics (`/dashboard`)</h3>
                            </div>
                            <a href="{{ route('dashboard') }}" class="no-print px-3 py-1 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold text-[11px]">Buka Menu &rarr;</a>
                        </div>
                        <p class="text-slate-600"><strong>Fungsi:</strong> Menampilkan ringkasan KPI eksekutif secara real-time, pantauan armada kurir yang sedang bertugas beserta paket yang dibawa, dan daftar pengiriman terbaru.</p>

                        <!-- Gambar Ilustrasi Menu #1 -->
                        <div class="manual-illustration-box relative group rounded-xl overflow-hidden border border-slate-300 bg-white shadow-sm cursor-pointer" onclick="openManualImageModal('{{ asset('images/manual/menu-01-dashboard.svg') }}', 'Menu #1: Dashboard Analytics (/dashboard)')">
                            <img src="{{ asset('images/manual/menu-01-dashboard.svg') }}" alt="Ilustrasi Menu Dashboard Analytics" class="w-full h-auto block">
                            <div class="no-print absolute bottom-2 right-2 px-2.5 py-1 rounded-lg bg-slate-900/80 text-white text-[10px] font-bold flex items-center space-x-1.5 group-hover:bg-indigo-600 transition">
                                <i class="fa-solid fa-magnifying-glass-plus"></i>
                                <span>Klik untuk Perbesar Gambar</span>
                            </div>
                        </div>

                        <div class="bg-white p-3.5 rounded-xl border border-slate-200/80 space-y-1">
                            <div class="font-extrabold text-slate-900 mb-1">Langkah Penggunaan (Sesuai Nomor pada Gambar):</div>
                            <ol class="list-decimal list-inside space-y-1 text-slate-600">
                                <li><strong>Pantau 4 Kartu KPI Utama:</strong> Perhatikan kartu <em>Total Resi Pengiriman</em>, <em>Total Omset Ongkir</em>, <em>Dalam Perjalanan (In Transit)</em>, dan <em>SLA Delivery Rate (%)</em>.</li>
                                <li><strong>Live Monitoring Armada Kurir & Paket:</strong> Gulir ke bagian tengah untuk memantau kurir yang berstatus <em>On Duty / Available</em>, kendaraan yang dipakai, dan daftar resi aktif yang sedang dibawa.</li>
                                <li><strong>Pintasan Aksi Cepat:</strong> Klik tombol <strong>+ Buat Resi Baru</strong> atau <strong>Laporan Detail</strong> di sudut kanan atas untuk membuat pengiriman baru secara instan.</li>
                            </ol>
                        </div>
                    </div>

                    <!-- Menu 2: Pusat Notifikasi -->
                    <div class="p-4 md:p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-2.5">
                            <div>
                                <span class="text-[10px] font-extrabold uppercase px-2 py-0.5 rounded bg-blue-100 text-blue-800 mr-1.5">Menu #2</span>
                                <h3 class="inline text-sm font-extrabold text-slate-900"><i class="fa-solid fa-bell text-blue-600 mr-1"></i> Pusat Notifikasi & Broadcast (`/notifications`)</h3>
                            </div>
                            <a href="{{ route('notifications.index') }}" class="no-print px-3 py-1 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold text-[11px]">Buka Menu &rarr;</a>
                        </div>
                        <p class="text-slate-600"><strong>Fungsi:</strong> Mengelola seluruh pemberitahuan otomatis sistem (perubahan status resi, tugas baru kurir, pengajuan/persetujuan kasbon, invoice baru) serta mengirim pengumuman broadcast.</p>

                        <!-- Gambar Ilustrasi Menu #2 -->
                        <div class="manual-illustration-box relative group rounded-xl overflow-hidden border border-slate-300 bg-white shadow-sm cursor-pointer" onclick="openManualImageModal('{{ asset('images/manual/menu-02-notifications.svg') }}', 'Menu #2: Pusat Notifikasi & Broadcast (/notifications)')">
                            <img src="{{ asset('images/manual/menu-02-notifications.svg') }}" alt="Ilustrasi Menu Pusat Notifikasi" class="w-full h-auto block">
                            <div class="no-print absolute bottom-2 right-2 px-2.5 py-1 rounded-lg bg-slate-900/80 text-white text-[10px] font-bold flex items-center space-x-1.5 group-hover:bg-indigo-600 transition">
                                <i class="fa-solid fa-magnifying-glass-plus"></i>
                                <span>Klik untuk Perbesar Gambar</span>
                            </div>
                        </div>

                        <div class="bg-white p-3.5 rounded-xl border border-slate-200/80 space-y-1">
                            <div class="font-extrabold text-slate-900 mb-1">Langkah Penggunaan (Sesuai Nomor pada Gambar):</div>
                            <ol class="list-decimal list-inside space-y-1 text-slate-600">
                                <li><strong>Filter Tab & Cari Notifikasi:</strong> Gunakan tab <strong>Semua</strong>, <strong>Belum Dibaca</strong>, atau <strong>Sudah Dibaca</strong> serta kotak pencarian untuk menyaring pemberitahuan.</li>
                                <li><strong>Tandai Dibaca / Kirim Broadcast:</strong> Klik <strong>Tandai Semua Dibaca</strong> untuk mereset badge notifikasi, atau klik <strong>Kirim Broadcast</strong> (khusus Admin) untuk mengirim pesan pengumuman ke seluruh user/role.</li>
                                <li><strong>Buka Detail Transaksi:</strong> Klik pada salah satu baris notifikasi untuk menandainya sebagai dibaca sekaligus menuju ke halaman transaksi terkait.</li>
                            </ol>
                        </div>
                    </div>

                    <!-- Menu 3: Laporan Keputusan SLA -->
                    <div class="p-4 md:p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-2.5">
                            <div>
                                <span class="text-[10px] font-extrabold uppercase px-2 py-0.5 rounded bg-blue-100 text-blue-800 mr-1.5">Menu #3</span>
                                <h3 class="inline text-sm font-extrabold text-slate-900"><i class="fa-solid fa-file-invoice text-blue-600 mr-1"></i> Laporan Keputusan SLA (`/reports`)</h3>
                            </div>
                            @if(Auth::user()->hasPermission('reports.index', 'view'))
                                <a href="{{ route('reports.index') }}" class="no-print px-3 py-1 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold text-[11px]">Buka Menu &rarr;</a>
                            @endif
                        </div>
                        <p class="text-slate-600"><strong>Fungsi:</strong> Menyajikan laporan analitik manajemen untuk pengambilan keputusan berdasarkan capaian SLA (<em>Service Level Agreement</em>), produktivitas kurir, dan kontribusi pendapatan per pelanggan.</p>

                        <!-- Gambar Ilustrasi Menu #3 -->
                        <div class="manual-illustration-box relative group rounded-xl overflow-hidden border border-slate-300 bg-white shadow-sm cursor-pointer" onclick="openManualImageModal('{{ asset('images/manual/menu-03-reports.svg') }}', 'Menu #3: Laporan Keputusan SLA (/reports)')">
                            <img src="{{ asset('images/manual/menu-03-reports.svg') }}" alt="Ilustrasi Menu Laporan Keputusan SLA" class="w-full h-auto block">
                            <div class="no-print absolute bottom-2 right-2 px-2.5 py-1 rounded-lg bg-slate-900/80 text-white text-[10px] font-bold flex items-center space-x-1.5 group-hover:bg-indigo-600 transition">
                                <i class="fa-solid fa-magnifying-glass-plus"></i>
                                <span>Klik untuk Perbesar Gambar</span>
                            </div>
                        </div>

                        <div class="bg-white p-3.5 rounded-xl border border-slate-200/80 space-y-1">
                            <div class="font-extrabold text-slate-900 mb-1">Langkah Penggunaan (Sesuai Nomor pada Gambar):</div>
                            <ol class="list-decimal list-inside space-y-1 text-slate-600">
                                <li><strong>Pilih Rentang Tanggal & Filter:</strong> Tentukan <em>Mulai Tanggal</em> dan <em>Sampai Tanggal</em> lalu klik tombol <strong>Filter</strong>.</li>
                                <li><strong>Evaluasi Capaian SLA & Ranking Kurir:</strong> Periksa persentase keberhasilan pengiriman tepat waktu dan tabel performa efisiensi masing-masing kurir.</li>
                                <li><strong>Ekspor CSV:</strong> Klik tombol hijau <strong>Ekspor CSV</strong> untuk mengunduh laporan ke Excel/Spreadsheet.</li>
                            </ol>
                        </div>
                    </div>

                    <!-- Menu 4: Buku Manual Penggunaan -->
                    <div class="p-4 md:p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-2.5">
                            <div>
                                <span class="text-[10px] font-extrabold uppercase px-2 py-0.5 rounded bg-blue-100 text-blue-800 mr-1.5">Menu #4</span>
                                <h3 class="inline text-sm font-extrabold text-slate-900"><i class="fa-solid fa-book-open text-amber-500 mr-1"></i> Buku Manual Penggunaan (`/manual`)</h3>
                            </div>
                        </div>
                        <p class="text-slate-600"><strong>Fungsi:</strong> Pusat dokumentasi resmi dan panduan operasional standar (SOP) bergambar untuk seluruh modul aplikasi.</p>

                        <!-- Gambar Ilustrasi Menu #4 -->
                        <div class="manual-illustration-box relative group rounded-xl overflow-hidden border border-slate-300 bg-white shadow-sm cursor-pointer" onclick="openManualImageModal('{{ asset('images/manual/menu-04-manual.svg') }}', 'Menu #4: Buku Manual Penggunaan (/manual)')">
                            <img src="{{ asset('images/manual/menu-04-manual.svg') }}" alt="Ilustrasi Menu Buku Manual Penggunaan" class="w-full h-auto block">
                            <div class="no-print absolute bottom-2 right-2 px-2.5 py-1 rounded-lg bg-slate-900/80 text-white text-[10px] font-bold flex items-center space-x-1.5 group-hover:bg-indigo-600 transition">
                                <i class="fa-solid fa-magnifying-glass-plus"></i>
                                <span>Klik untuk Perbesar Gambar</span>
                            </div>
                        </div>

                        <div class="bg-white p-3.5 rounded-xl border border-slate-200/80 space-y-1">
                            <div class="font-extrabold text-slate-900 mb-1">Langkah Penggunaan (Sesuai Nomor pada Gambar):</div>
                            <ol class="list-decimal list-inside space-y-1 text-slate-600">
                                <li><strong>Cari Kata Kunci Fitur / Menu Instan:</strong> Ketik nama menu atau istilah pada kolom pencarian untuk menyaring panduan secara real-time.</li>
                                <li><strong>Filter Kategori Menu & Daftar Isi:</strong> Klik tab kategori atau navigasi Daftar Isi di sisi kiri untuk berpindah antar bab.</li>
                                <li><strong>Cetak / Simpan PDF Manual:</strong> Klik tombol kuning di kanan atas untuk mencetak buku manual atau menyimpannya sebagai PDF.</li>
                            </ol>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ================================================================= -->
            <!-- BAB 4: CARA PENGGUNAAN MENU OPERASIONAL LOGISTIK (MENU 5 - 15)    -->
            <!-- ================================================================= -->
            <section id="bab-4" data-roles="all operasional" class="manual-section manual-card bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="p-5 md:p-6 bg-emerald-950 text-white flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <span class="w-9 h-9 rounded-xl bg-emerald-500 text-white font-black text-sm flex items-center justify-center shadow">04</span>
                        <div>
                            <h2 class="text-base md:text-lg font-extrabold tracking-tight">Cara Penggunaan Menu Kategori: Operasional Logistik</h2>
                            <p class="text-xs text-emerald-200">Panduan lengkap beserta gambar ilustrasi untuk 11 menu transaksi harian logistik, pengiriman, kurir, dan pengadaan</p>
                        </div>
                    </div>
                    <i class="fa-solid fa-boxes-packing text-2xl text-emerald-400/50 hidden sm:block"></i>
                </div>

                <div class="p-5 md:p-6 space-y-6 text-xs text-slate-700">
                    <!-- Menu 5: Menu Kasir / POS Resi -->
                    <div class="p-4 md:p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-2.5">
                            <div>
                                <span class="text-[10px] font-extrabold uppercase px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 mr-1.5">Menu #5</span>
                                <h3 class="inline text-sm font-extrabold text-slate-900"><i class="fa-solid fa-cash-register text-emerald-600 mr-1"></i> Menu Kasir / POS Resi (`/pos`)</h3>
                            </div>
                            @if(Auth::user()->hasPermission('pos.index', 'view'))
                                <a href="{{ route('pos.index') }}" class="no-print px-3 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px]">Buka Menu &rarr;</a>
                            @endif
                        </div>
                        <p class="text-slate-600"><strong>Fungsi:</strong> Melayani pembuatan resi pengiriman langsung di loket kasir (<em>walk-in counter</em>) dengan kalkulasi ongkir otomatis dan cetak struk kasir thermal.</p>

                        <!-- Gambar Ilustrasi Menu #5 -->
                        <div class="manual-illustration-box relative group rounded-xl overflow-hidden border border-slate-300 bg-white shadow-sm cursor-pointer" onclick="openManualImageModal('{{ asset('images/manual/menu-05-pos.svg') }}', 'Menu #5: Menu Kasir / POS Resi (/pos)')">
                            <img src="{{ asset('images/manual/menu-05-pos.svg') }}" alt="Ilustrasi Menu Kasir POS Resi" class="w-full h-auto block">
                            <div class="no-print absolute bottom-2 right-2 px-2.5 py-1 rounded-lg bg-slate-900/80 text-white text-[10px] font-bold flex items-center space-x-1.5 group-hover:bg-indigo-600 transition">
                                <i class="fa-solid fa-magnifying-glass-plus"></i>
                                <span>Klik untuk Perbesar Gambar</span>
                            </div>
                        </div>

                        <div class="bg-white p-3.5 rounded-xl border border-slate-200/80 space-y-1">
                            <div class="font-extrabold text-slate-900 mb-1">Langkah Penggunaan (Sesuai Nomor pada Gambar):</div>
                            <ol class="list-decimal list-inside space-y-1 text-slate-600">
                                <li><strong>Pilih Customer / + Customer Baru:</strong> Pilih pelanggan pengirim dari dropdown atau klik tombol hijau <strong>+ Customer Baru</strong> untuk mendaftarkan pelanggan baru lewat modal pop-up.</li>
                                <li><strong>Isi Rute Wilayah, Berat (Kg) & Koli:</strong> Pilih Hub Asal, Hub Tujuan, alamat lengkap penerima, jenis layanan, berat (Kg), dan jumlah koli. Sistem langsung menampilkan estimasi total ongkir.</li>
                                <li><strong>Proses & Cetak Struk Thermal:</strong> Klik tombol <strong>Proses & Cetak Struk</strong> di bagian kanan untuk menerbitkan resi AWB sekaligus mencetak struk thermal kasir.</li>
                            </ol>
                        </div>
                    </div>

                    <!-- Menu 6: Data Customer & Bank -->
                    <div class="p-4 md:p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-2.5">
                            <div>
                                <span class="text-[10px] font-extrabold uppercase px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 mr-1.5">Menu #6</span>
                                <h3 class="inline text-sm font-extrabold text-slate-900"><i class="fa-solid fa-building-user text-emerald-600 mr-1"></i> Data Customer & Bank (`/customers`)</h3>
                            </div>
                            @if(Auth::user()->hasPermission('customers.index', 'view'))
                                <a href="{{ route('customers.index') }}" class="no-print px-3 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px]">Buka Menu &rarr;</a>
                            @endif
                        </div>
                        <p class="text-slate-600"><strong>Fungsi:</strong> Mengelola database pelanggan B2B/B2C, alamat penjemputan, NPWP, informasi rekening bank, dan akun akses Portal Customer.</p>

                        <!-- Gambar Ilustrasi Menu #6 -->
                        <div class="manual-illustration-box relative group rounded-xl overflow-hidden border border-slate-300 bg-white shadow-sm cursor-pointer" onclick="openManualImageModal('{{ asset('images/manual/menu-06-customers.svg') }}', 'Menu #6: Data Customer & Bank (/customers)')">
                            <img src="{{ asset('images/manual/menu-06-customers.svg') }}" alt="Ilustrasi Menu Data Customer & Bank" class="w-full h-auto block">
                            <div class="no-print absolute bottom-2 right-2 px-2.5 py-1 rounded-lg bg-slate-900/80 text-white text-[10px] font-bold flex items-center space-x-1.5 group-hover:bg-indigo-600 transition">
                                <i class="fa-solid fa-magnifying-glass-plus"></i>
                                <span>Klik untuk Perbesar Gambar</span>
                            </div>
                        </div>

                        <div class="bg-white p-3.5 rounded-xl border border-slate-200/80 space-y-1">
                            <div class="font-extrabold text-slate-900 mb-1">Langkah Penggunaan (Sesuai Nomor pada Gambar):</div>
                            <ol class="list-decimal list-inside space-y-1 text-slate-600">
                                <li><strong>Klik + Tambah Customer:</strong> Tekan tombol di kanan atas untuk membuka formulir registrasi pelanggan baru.</li>
                                <li><strong>Isi Data Alamat Regional & Rekening Bank:</strong> Lengkapi Nama Perusahaan, PIC, Telepon, Provinsi s/d Kode Pos, serta Nama Bank, No. Rekening, dan NPWP.</li>
                                <li><strong>Lihat Histori Resi / Edit Data:</strong> Gunakan tombol aksi pada kolom kanan tabel untuk melihat riwayat pengiriman pelanggan atau memperbarui datanya.</li>
                            </ol>
                        </div>
                    </div>

                    <!-- Menu 7: Pesan & Follow Up CS -->
                    <div class="p-4 md:p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-2.5">
                            <div>
                                <span class="text-[10px] font-extrabold uppercase px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 mr-1.5">Menu #7</span>
                                <h3 class="inline text-sm font-extrabold text-slate-900"><i class="fa-solid fa-headset text-orange-500 mr-1"></i> Pesan & Follow Up CS (`/customer-inquiries`)</h3>
                            </div>
                            @if(Auth::user()->hasPermission('customer-inquiries.index', 'view'))
                                <a href="{{ route('customer-inquiries.index') }}" class="no-print px-3 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px]">Buka Menu &rarr;</a>
                            @endif
                        </div>
                        <p class="text-slate-600"><strong>Fungsi:</strong> Menampung dan menindaklanjuti pesan pertanyaan/penawaran kerjasama yang dikirim oleh pengunjung melalui formulir <em>Hubungi Tim CS</em> di website depan.</p>

                        <!-- Gambar Ilustrasi Menu #7 -->
                        <div class="manual-illustration-box relative group rounded-xl overflow-hidden border border-slate-300 bg-white shadow-sm cursor-pointer" onclick="openManualImageModal('{{ asset('images/manual/menu-07-inquiries.svg') }}', 'Menu #7: Pesan & Follow Up CS (/customer-inquiries)')">
                            <img src="{{ asset('images/manual/menu-07-inquiries.svg') }}" alt="Ilustrasi Menu Pesan & Follow Up CS" class="w-full h-auto block">
                            <div class="no-print absolute bottom-2 right-2 px-2.5 py-1 rounded-lg bg-slate-900/80 text-white text-[10px] font-bold flex items-center space-x-1.5 group-hover:bg-indigo-600 transition">
                                <i class="fa-solid fa-magnifying-glass-plus"></i>
                                <span>Klik untuk Perbesar Gambar</span>
                            </div>
                        </div>

                        <div class="bg-white p-3.5 rounded-xl border border-slate-200/80 space-y-1">
                            <div class="font-extrabold text-slate-900 mb-1">Langkah Penggunaan (Sesuai Nomor pada Gambar):</div>
                            <ol class="list-decimal list-inside space-y-1 text-slate-600">
                                <li><strong>Cek Pesan Masuk Berstatus NEW:</strong> Saring daftar pesan yang baru masuk dari calon pelanggan korporat/reguler.</li>
                                <li><strong>Follow Up via WhatsApp / Email:</strong> Hubungi pengirim pesan menggunakan kontak telepon/email yang tertera.</li>
                                <li><strong>Update Status & Catatan CS:</strong> Ubah status menjadi <em>In Progress</em>, <em>Resolved</em>, atau <em>Closed</em> dan simpan ringkasan hasil pembicaraan.</li>
                            </ol>
                        </div>
                    </div>

                    <!-- Menu 8: DO Customer / Surat Jalan -->
                    <div class="p-4 md:p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-2.5">
                            <div>
                                <span class="text-[10px] font-extrabold uppercase px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 mr-1.5">Menu #8</span>
                                <h3 class="inline text-sm font-extrabold text-slate-900"><i class="fa-solid fa-file-contract text-emerald-600 mr-1"></i> DO Customer / Surat Jalan (`/delivery-orders`)</h3>
                            </div>
                            @if(Auth::user()->hasPermission('delivery-orders.index', 'view'))
                                <a href="{{ route('delivery-orders.index') }}" class="no-print px-3 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px]">Buka Menu &rarr;</a>
                            @endif
                        </div>
                        <p class="text-slate-600"><strong>Fungsi:</strong> Mengelola dokumen Surat Jalan (<em>Delivery Order</em>) dari pelanggan yang dapat berisi satu maupun banyak tujuan penerima sekaligus, serta mengonversinya menjadi Resi AWB.</p>

                        <!-- Gambar Ilustrasi Menu #8 -->
                        <div class="manual-illustration-box relative group rounded-xl overflow-hidden border border-slate-300 bg-white shadow-sm cursor-pointer" onclick="openManualImageModal('{{ asset('images/manual/menu-08-delivery-orders.svg') }}', 'Menu #8: DO Customer / Surat Jalan (/delivery-orders)')">
                            <img src="{{ asset('images/manual/menu-08-delivery-orders.svg') }}" alt="Ilustrasi Menu DO Customer / Surat Jalan" class="w-full h-auto block">
                            <div class="no-print absolute bottom-2 right-2 px-2.5 py-1 rounded-lg bg-slate-900/80 text-white text-[10px] font-bold flex items-center space-x-1.5 group-hover:bg-indigo-600 transition">
                                <i class="fa-solid fa-magnifying-glass-plus"></i>
                                <span>Klik untuk Perbesar Gambar</span>
                            </div>
                        </div>

                        <div class="bg-white p-3.5 rounded-xl border border-slate-200/80 space-y-1">
                            <div class="font-extrabold text-slate-900 mb-1">Langkah Penggunaan (Sesuai Nomor pada Gambar):</div>
                            <ol class="list-decimal list-inside space-y-1 text-slate-600">
                                <li><strong>Buat DO Baru / Import CSV Penerima:</strong> Klik <strong>+ Buat DO / Surat Jalan</strong> atau unggah daftar penerima massal melalui fitur <strong>Import CSV Penerima</strong>.</li>
                                <li><strong>Daftar Multi-Penerima & Koli Barang:</strong> Periksa rincian item barang, jumlah koli, berat (Kg), dan alamat masing-masing penerima di dalam DO.</li>
                                <li><strong>Generate Shipments (Terbit Resi AWB):</strong> Pada halaman detail DO, klik tombol biru <strong>Generate Shipments</strong> untuk menerbitkan nomor resi AWB otomatis bagi seluruh item penerima di DO tersebut.</li>
                            </ol>
                        </div>
                    </div>

                    <!-- Menu 9: Invoice & Penagihan -->
                    <div class="p-4 md:p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-2.5">
                            <div>
                                <span class="text-[10px] font-extrabold uppercase px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 mr-1.5">Menu #9</span>
                                <h3 class="inline text-sm font-extrabold text-slate-900"><i class="fa-solid fa-receipt text-emerald-600 mr-1"></i> Invoice & Penagihan (`/invoices`)</h3>
                            </div>
                            @if(Auth::user()->hasPermission('invoices.index', 'view'))
                                <a href="{{ route('invoices.index') }}" class="no-print px-3 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px]">Buka Menu &rarr;</a>
                            @endif
                        </div>
                        <p class="text-slate-600"><strong>Fungsi:</strong> Membuat faktur tagihan biaya pengiriman (piutang usaha) kepada customer dan memantau status pelunasan.</p>

                        <!-- Gambar Ilustrasi Menu #9 -->
                        <div class="manual-illustration-box relative group rounded-xl overflow-hidden border border-slate-300 bg-white shadow-sm cursor-pointer" onclick="openManualImageModal('{{ asset('images/manual/menu-09-invoices.svg') }}', 'Menu #9: Invoice & Penagihan (/invoices)')">
                            <img src="{{ asset('images/manual/menu-09-invoices.svg') }}" alt="Ilustrasi Menu Invoice & Penagihan" class="w-full h-auto block">
                            <div class="no-print absolute bottom-2 right-2 px-2.5 py-1 rounded-lg bg-slate-900/80 text-white text-[10px] font-bold flex items-center space-x-1.5 group-hover:bg-indigo-600 transition">
                                <i class="fa-solid fa-magnifying-glass-plus"></i>
                                <span>Klik untuk Perbesar Gambar</span>
                            </div>
                        </div>

                        <div class="bg-white p-3.5 rounded-xl border border-slate-200/80 space-y-1">
                            <div class="font-extrabold text-slate-900 mb-1">Langkah Penggunaan (Sesuai Nomor pada Gambar):</div>
                            <ol class="list-decimal list-inside space-y-1 text-slate-600">
                                <li><strong>Klik + Buat Invoice Baru:</strong> Pilih Customer, tanggal jatuh tempo, dan centang resi-resi pengiriman yang akan ditagihkan.</li>
                                <li><strong>Hitung Otomatis Tagihan + PPN/Diskon:</strong> Sistem menjumlahkan seluruh ongkir resi terpilih ditambah PPN dikurangi diskon.</li>
                                <li><strong>Cetak Faktur & Update Status Paid:</strong> Cetak dokumen Invoice resmi untuk dikirim ke klien, lalu ubah status menjadi <strong>PAID (Lunas)</strong> saat pembayaran diterima.</li>
                            </ol>
                        </div>
                    </div>

                    <!-- Menu 10: Resi Pengiriman (AWB) -->
                    <div class="p-4 md:p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-2.5">
                            <div>
                                <span class="text-[10px] font-extrabold uppercase px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 mr-1.5">Menu #10</span>
                                <h3 class="inline text-sm font-extrabold text-slate-900"><i class="fa-solid fa-box text-emerald-600 mr-1"></i> Resi Pengiriman / AWB (`/shipments`)</h3>
                            </div>
                            @if(Auth::user()->hasPermission('shipments.index', 'view'))
                                <a href="{{ route('shipments.index') }}" class="no-print px-3 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px]">Buka Menu &rarr;</a>
                            @endif
                        </div>
                        <p class="text-slate-600"><strong>Fungsi:</strong> Pusat pengelolaan seluruh Airwaybill (AWB) / nomor resi pengiriman, pencetakan label barcode/QR, dan pembaruan status log pelacakan.</p>

                        <!-- Gambar Ilustrasi Menu #10 -->
                        <div class="manual-illustration-box relative group rounded-xl overflow-hidden border border-slate-300 bg-white shadow-sm cursor-pointer" onclick="openManualImageModal('{{ asset('images/manual/menu-10-shipments.svg') }}', 'Menu #10: Resi Pengiriman / AWB (/shipments)')">
                            <img src="{{ asset('images/manual/menu-10-shipments.svg') }}" alt="Ilustrasi Menu Resi Pengiriman AWB" class="w-full h-auto block">
                            <div class="no-print absolute bottom-2 right-2 px-2.5 py-1 rounded-lg bg-slate-900/80 text-white text-[10px] font-bold flex items-center space-x-1.5 group-hover:bg-indigo-600 transition">
                                <i class="fa-solid fa-magnifying-glass-plus"></i>
                                <span>Klik untuk Perbesar Gambar</span>
                            </div>
                        </div>

                        <div class="bg-white p-3.5 rounded-xl border border-slate-200/80 space-y-1">
                            <div class="font-extrabold text-slate-900 mb-1">Langkah Penggunaan (Sesuai Nomor pada Gambar):</div>
                            <ol class="list-decimal list-inside space-y-1 text-slate-600">
                                <li><strong>Klik + Buat Resi AWB Baru:</strong> Input data pengirim, penerima, rute Hub, layanan, dan berat untuk menerbitkan nomor AWB baru.</li>
                                <li><strong>Cetak Label AWB Ber-QR Code ePOD:</strong> Klik tombol <strong>Print Label</strong> untuk mencetak stiker resi yang memuat QR Code Mobile ePOD.</li>
                                <li><strong>Buka Detail Tracking Log & Bukti POD:</strong> Klik <strong>Detail & Tracking</strong> untuk memantau riwayat lokasi paket, foto bukti terima, tanda tangan digital, dan titik GPS.</li>
                            </ol>
                        </div>
                    </div>

                    <!-- Menu 11: Penugasan Kurir & Manifes -->
                    <div class="p-4 md:p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-2.5">
                            <div>
                                <span class="text-[10px] font-extrabold uppercase px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 mr-1.5">Menu #11</span>
                                <h3 class="inline text-sm font-extrabold text-slate-900"><i class="fa-solid fa-clipboard-list text-emerald-600 mr-1"></i> Penugasan Kurir & Manifes (`/courier-assignments`)</h3>
                            </div>
                            @if(Auth::user()->hasPermission('courier-assignments.index', 'view'))
                                <a href="{{ route('courier-assignments.index') }}" class="no-print px-3 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px]">Buka Menu &rarr;</a>
                            @endif
                        </div>
                        <p class="text-slate-600"><strong>Fungsi:</strong> Mengatur surat tugas jalan untuk kurir dan armada kendaraan beserta daftar muatan paket (Manifes Pickup, Linehaul Antar Hub, maupun Last-Mile Delivery).</p>

                        <!-- Gambar Ilustrasi Menu #11 -->
                        <div class="manual-illustration-box relative group rounded-xl overflow-hidden border border-slate-300 bg-white shadow-sm cursor-pointer" onclick="openManualImageModal('{{ asset('images/manual/menu-11-assignments.svg') }}', 'Menu #11: Penugasan Kurir & Manifes (/courier-assignments)')">
                            <img src="{{ asset('images/manual/menu-11-assignments.svg') }}" alt="Ilustrasi Menu Penugasan Kurir & Manifes" class="w-full h-auto block">
                            <div class="no-print absolute bottom-2 right-2 px-2.5 py-1 rounded-lg bg-slate-900/80 text-white text-[10px] font-bold flex items-center space-x-1.5 group-hover:bg-indigo-600 transition">
                                <i class="fa-solid fa-magnifying-glass-plus"></i>
                                <span>Klik untuk Perbesar Gambar</span>
                            </div>
                        </div>

                        <div class="bg-white p-3.5 rounded-xl border border-slate-200/80 space-y-1">
                            <div class="font-extrabold text-slate-900 mb-1">Langkah Penggunaan (Sesuai Nomor pada Gambar):</div>
                            <ol class="list-decimal list-inside space-y-1 text-slate-600">
                                <li><strong>Pilih Kurir, Armada & Centang Resi:</strong> Klik <strong>+ Buat Manifes Kurir</strong>, pilih nama driver, plat kendaraan, tipe tugas, dan centang daftar resi AWB.</li>
                                <li><strong>Cetak Dokumen Surat Jalan Manifes:</strong> Klik tombol <strong>Cetak Manifes</strong> sebagai dokumen pegangan resmi kurir di perjalanan.</li>
                                <li><strong>Klik Complete Saat Tugas Selesai:</strong> Tandai manifes selesai setelah seluruh paket di dalam manifes diserahterimakan.</li>
                            </ol>
                        </div>
                    </div>

                    <!-- Menu 12: Penggajian & Komisi Kurir -->
                    <div class="p-4 md:p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-2.5">
                            <div>
                                <span class="text-[10px] font-extrabold uppercase px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 mr-1.5">Menu #12</span>
                                <h3 class="inline text-sm font-extrabold text-slate-900"><i class="fa-solid fa-money-bill-wave text-emerald-600 mr-1"></i> Penggajian & Komisi Kurir (`/courier-payrolls`)</h3>
                            </div>
                            @if(Auth::user()->hasPermission('courier-payrolls.index', 'view'))
                                <a href="{{ route('courier-payrolls.index') }}" class="no-print px-3 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px]">Buka Menu &rarr;</a>
                            @endif
                        </div>
                        <p class="text-slate-600"><strong>Fungsi:</strong> Menghitung dan menerbitkan slip gaji bulanan kurir secara otomatis berdasarkan Gaji Pokok + Komisi per paket terkirim dikurangi potongan Kasbon.</p>

                        <!-- Gambar Ilustrasi Menu #12 -->
                        <div class="manual-illustration-box relative group rounded-xl overflow-hidden border border-slate-300 bg-white shadow-sm cursor-pointer" onclick="openManualImageModal('{{ asset('images/manual/menu-12-payrolls.svg') }}', 'Menu #12: Penggajian & Komisi Kurir (/courier-payrolls)')">
                            <img src="{{ asset('images/manual/menu-12-payrolls.svg') }}" alt="Ilustrasi Menu Penggajian & Komisi Kurir" class="w-full h-auto block">
                            <div class="no-print absolute bottom-2 right-2 px-2.5 py-1 rounded-lg bg-slate-900/80 text-white text-[10px] font-bold flex items-center space-x-1.5 group-hover:bg-indigo-600 transition">
                                <i class="fa-solid fa-magnifying-glass-plus"></i>
                                <span>Klik untuk Perbesar Gambar</span>
                            </div>
                        </div>

                        <div class="bg-white p-3.5 rounded-xl border border-slate-200/80 space-y-1">
                            <div class="font-extrabold text-slate-900 mb-1">Langkah Penggunaan (Sesuai Nomor pada Gambar):</div>
                            <ol class="list-decimal list-inside space-y-1 text-slate-600">
                                <li><strong>Pilih Bulan/Tahun & Klik Generate Payroll:</strong> Pilih periode penggajian lalu tekan tombol <strong>Generate Payroll</strong>.</li>
                                <li><strong>Otomatis Hitung Gaji + Komisi - Kasbon:</strong> Sistem menghitung Gaji Pokok ditambah total komisi resi <em>Delivered</em> dikurangi kasbon yang berstatus <em>Approved</em>.</li>
                                <li><strong>Cetak Slip Gaji Resmi Kurir:</strong> Klik <strong>Cetak Slip</strong> untuk mencetak rincian gaji bersih (<em>Take Home Pay</em>) kurir.</li>
                            </ol>
                        </div>
                    </div>

                    <!-- Menu 13: Kasbon Kurir -->
                    <div class="p-4 md:p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-2.5">
                            <div>
                                <span class="text-[10px] font-extrabold uppercase px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 mr-1.5">Menu #13</span>
                                <h3 class="inline text-sm font-extrabold text-slate-900"><i class="fa-solid fa-hand-holding-dollar text-emerald-600 mr-1"></i> Kasbon Kurir (`/courier-cash-advances`)</h3>
                            </div>
                            @if(Auth::user()->hasPermission('courier-cash-advances.index', 'view'))
                                <a href="{{ route('courier-cash-advances.index') }}" class="no-print px-3 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px]">Buka Menu &rarr;</a>
                            @endif
                        </div>
                        <p class="text-slate-600"><strong>Fungsi:</strong> Mengelola pengajuan pinjaman uang muka/kasbon kurir beserta persetujuan (Approval) dan pencetakan voucher kas keluar.</p>

                        <!-- Gambar Ilustrasi Menu #13 -->
                        <div class="manual-illustration-box relative group rounded-xl overflow-hidden border border-slate-300 bg-white shadow-sm cursor-pointer" onclick="openManualImageModal('{{ asset('images/manual/menu-13-cash-advances.svg') }}', 'Menu #13: Kasbon Kurir (/courier-cash-advances)')">
                            <img src="{{ asset('images/manual/menu-13-cash-advances.svg') }}" alt="Ilustrasi Menu Kasbon Kurir" class="w-full h-auto block">
                            <div class="no-print absolute bottom-2 right-2 px-2.5 py-1 rounded-lg bg-slate-900/80 text-white text-[10px] font-bold flex items-center space-x-1.5 group-hover:bg-indigo-600 transition">
                                <i class="fa-solid fa-magnifying-glass-plus"></i>
                                <span>Klik untuk Perbesar Gambar</span>
                            </div>
                        </div>

                        <div class="bg-white p-3.5 rounded-xl border border-slate-200/80 space-y-1">
                            <div class="font-extrabold text-slate-900 mb-1">Langkah Penggunaan (Sesuai Nomor pada Gambar):</div>
                            <ol class="list-decimal list-inside space-y-1 text-slate-600">
                                <li><strong>Input Pengajuan Kasbon Kurir:</strong> Klik <strong>+ Input Kasbon Baru</strong>, pilih kurir, nominal pinjaman, dan keterangan keperluan.</li>
                                <li><strong>Klik Approve (Setujui) / Reject:</strong> Admin/Staf Keuangan memverifikasi pengajuan berstatus <em>Pending</em> lalu menekan tombol setujui atau tolak.</li>
                                <li><strong>Cetak Voucher Bukti Kas Keluar:</strong> Klik <strong>Cetak Voucher</strong> sebagai tanda terima pencairan uang kasbon.</li>
                            </ol>
                        </div>
                    </div>

                    <!-- Menu 14: Pembelian Barang (PO) -->
                    <div class="p-4 md:p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-2.5">
                            <div>
                                <span class="text-[10px] font-extrabold uppercase px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 mr-1.5">Menu #14</span>
                                <h3 class="inline text-sm font-extrabold text-slate-900"><i class="fa-solid fa-cart-shopping text-emerald-600 mr-1"></i> Pembelian Barang / PO (`/purchases`)</h3>
                            </div>
                            @if(Auth::user()->hasPermission('purchases.index', 'view'))
                                <a href="{{ route('purchases.index') }}" class="no-print px-3 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px]">Buka Menu &rarr;</a>
                            @endif
                        </div>
                        <p class="text-slate-600"><strong>Fungsi:</strong> Mencatat Purchase Order (PO) pembelian perlengkapan gudang/armada (plastik wrapping, stiker AWB, suku cadang) ke vendor.</p>

                        <!-- Gambar Ilustrasi Menu #14 -->
                        <div class="manual-illustration-box relative group rounded-xl overflow-hidden border border-slate-300 bg-white shadow-sm cursor-pointer" onclick="openManualImageModal('{{ asset('images/manual/menu-14-purchases.svg') }}', 'Menu #14: Pembelian Barang / PO (/purchases)')">
                            <img src="{{ asset('images/manual/menu-14-purchases.svg') }}" alt="Ilustrasi Menu Pembelian Barang PO" class="w-full h-auto block">
                            <div class="no-print absolute bottom-2 right-2 px-2.5 py-1 rounded-lg bg-slate-900/80 text-white text-[10px] font-bold flex items-center space-x-1.5 group-hover:bg-indigo-600 transition">
                                <i class="fa-solid fa-magnifying-glass-plus"></i>
                                <span>Klik untuk Perbesar Gambar</span>
                            </div>
                        </div>

                        <div class="bg-white p-3.5 rounded-xl border border-slate-200/80 space-y-1">
                            <div class="font-extrabold text-slate-900 mb-1">Langkah Penggunaan (Sesuai Nomor pada Gambar):</div>
                            <ol class="list-decimal list-inside space-y-1 text-slate-600">
                                <li><strong>Klik + Buat PO Baru ke Supplier:</strong> Pilih Vendor/Supplier dan tanggal pemesanan.</li>
                                <li><strong>Rincian Barang, Kuantitas & Harga:</strong> Tambahkan baris barang yang dibeli beserta jumlah dan harga satuannya.</li>
                                <li><strong>Cetak Dokumen PO & Update Status:</strong> Cetak lembar Purchase Order resmi dan perbarui status menjadi <em>Received / Paid</em>.</li>
                            </ol>
                        </div>
                    </div>

                    <!-- Menu 15: Master Vendor -->
                    <div class="p-4 md:p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-2.5">
                            <div>
                                <span class="text-[10px] font-extrabold uppercase px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 mr-1.5">Menu #15</span>
                                <h3 class="inline text-sm font-extrabold text-slate-900"><i class="fa-solid fa-truck-field text-emerald-600 mr-1"></i> Master Vendor / Supplier (`/vendors`)</h3>
                            </div>
                            @if(Auth::user()->hasPermission('vendors.index', 'view'))
                                <a href="{{ route('vendors.index') }}" class="no-print px-3 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px]">Buka Menu &rarr;</a>
                            @endif
                        </div>
                        <p class="text-slate-600"><strong>Fungsi:</strong> Mengelola daftar pemasok/mitra vendor pengadaan barang & jasa operasional.</p>

                        <!-- Gambar Ilustrasi Menu #15 -->
                        <div class="manual-illustration-box relative group rounded-xl overflow-hidden border border-slate-300 bg-white shadow-sm cursor-pointer" onclick="openManualImageModal('{{ asset('images/manual/menu-15-vendors.svg') }}', 'Menu #15: Master Vendor / Supplier (/vendors)')">
                            <img src="{{ asset('images/manual/menu-15-vendors.svg') }}" alt="Ilustrasi Menu Master Vendor Supplier" class="w-full h-auto block">
                            <div class="no-print absolute bottom-2 right-2 px-2.5 py-1 rounded-lg bg-slate-900/80 text-white text-[10px] font-bold flex items-center space-x-1.5 group-hover:bg-indigo-600 transition">
                                <i class="fa-solid fa-magnifying-glass-plus"></i>
                                <span>Klik untuk Perbesar Gambar</span>
                            </div>
                        </div>

                        <div class="bg-white p-3.5 rounded-xl border border-slate-200/80 space-y-1">
                            <div class="font-extrabold text-slate-900 mb-1">Langkah Penggunaan (Sesuai Nomor pada Gambar):</div>
                            <ol class="list-decimal list-inside space-y-1 text-slate-600">
                                <li><strong>Klik + Tambah Vendor Baru:</strong> Buka form input pemasok baru.</li>
                                <li><strong>Simpan Kontak PIC & Kategori Suplai:</strong> Masukkan Nama Vendor, PIC, Telepon, Email, dan alamat kantor/bengkel vendor.</li>
                                <li><strong>Kelola Edit / Hapus Mitra Vendor:</strong> Gunakan tombol Edit atau Hapus pada kolom aksi tabel.</li>
                            </ol>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ================================================================= -->
            <!-- BAB 5: CARA PENGGUNAAN MENU AKUNTANSI & KEUANGAN (MENU 16 - 22)   -->
            <!-- ================================================================= -->
            <section id="bab-5" data-roles="all accounting" class="manual-section manual-card bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="p-5 md:p-6 bg-purple-950 text-white flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <span class="w-9 h-9 rounded-xl bg-purple-500 text-white font-black text-sm flex items-center justify-center shadow">05</span>
                        <div>
                            <h2 class="text-base md:text-lg font-extrabold tracking-tight">Cara Penggunaan Menu Kategori: Akuntansi & Keuangan</h2>
                            <p class="text-xs text-purple-200">Panduan lengkap beserta gambar ilustrasi untuk 7 menu siklus akuntansi dari Bagan Akun (COA) hingga Tutup Buku Akhir Tahun</p>
                        </div>
                    </div>
                    <i class="fa-solid fa-scale-balanced text-2xl text-purple-400/50 hidden sm:block"></i>
                </div>

                <div class="p-5 md:p-6 space-y-6 text-xs text-slate-700">
                    <!-- Menu 16: Master COA -->
                    <div class="p-4 md:p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-2">
                            <div>
                                <span class="text-[10px] font-extrabold uppercase px-2 py-0.5 rounded bg-purple-100 text-purple-800 mr-1.5">Menu #16</span>
                                <h3 class="inline text-sm font-extrabold text-slate-900"><i class="fa-solid fa-list-ol text-purple-600 mr-1"></i> Master COA / Bagan Akun (`/accounting/coa`)</h3>
                            </div>
                            @if(Auth::user()->hasPermission('accounting.coa.index', 'view'))
                                <a href="{{ route('accounting.coa.index') }}" class="no-print px-3 py-1 rounded-lg bg-purple-600 hover:bg-purple-700 text-white font-bold text-[11px]">Buka Menu &rarr;</a>
                            @endif
                        </div>
                        <p class="text-slate-600"><strong>Fungsi:</strong> Mengelola daftar kode dan nama akun akuntansi (<em>Chart of Accounts</em>).</p>

                        <!-- Gambar Ilustrasi Menu #16 -->
                        <div class="manual-illustration-box relative group rounded-xl overflow-hidden border border-slate-300 bg-white shadow-sm cursor-pointer" onclick="openManualImageModal('{{ asset('images/manual/menu-16-coa.svg') }}', 'Menu #16: Master COA / Bagan Akun (/accounting/coa)')">
                            <img src="{{ asset('images/manual/menu-16-coa.svg') }}" alt="Ilustrasi Menu Master COA" class="w-full h-auto block">
                            <div class="no-print absolute bottom-2 right-2 px-2.5 py-1 rounded-lg bg-slate-900/80 text-white text-[10px] font-bold flex items-center space-x-1.5 group-hover:bg-indigo-600 transition">
                                <i class="fa-solid fa-magnifying-glass-plus"></i>
                                <span>Klik untuk Perbesar Gambar</span>
                            </div>
                        </div>

                        <ol class="list-decimal list-inside space-y-1 text-slate-600 bg-white p-3.5 rounded-xl border border-slate-200/80">
                            <li><strong>Klik + Tambah Akun COA Baru:</strong> Masukkan kode akun (misal <code class="font-mono">1-1001</code>) dan nama akun.</li>
                            <li><strong>Pilih Tipe Akun & Saldo Normal (D/K):</strong> Tentukan kelompok <em>Asset, Liability, Equity, Revenue,</em> atau <em>Expense</em> beserta saldo normal Debit/Kredit.</li>
                            <li><strong>Edit Akun:</strong> Perbarui nama/status aktif akun (akun yang sudah memiliki histori jurnal dilindungi dari penghapusan).</li>
                        </ol>
                    </div>

                    <!-- Menu 17: Saldo Awal Akun -->
                    <div class="p-4 md:p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-2">
                            <div>
                                <span class="text-[10px] font-extrabold uppercase px-2 py-0.5 rounded bg-purple-100 text-purple-800 mr-1.5">Menu #17</span>
                                <h3 class="inline text-sm font-extrabold text-slate-900"><i class="fa-solid fa-scale-balanced text-purple-600 mr-1"></i> Saldo Awal Akun (`/accounting/initial-balances`)</h3>
                            </div>
                            @if(Auth::user()->hasPermission('accounting.initial-balances.index', 'view'))
                                <a href="{{ route('accounting.initial-balances.index') }}" class="no-print px-3 py-1 rounded-lg bg-purple-600 hover:bg-purple-700 text-white font-bold text-[11px]">Buka Menu &rarr;</a>
                            @endif
                        </div>
                        <p class="text-slate-600"><strong>Fungsi:</strong> Mengatur neraca saldo awal (<em>Opening Balance</em>) masing-masing akun COA pada awal tahun fiskal.</p>

                        <!-- Gambar Ilustrasi Menu #17 -->
                        <div class="manual-illustration-box relative group rounded-xl overflow-hidden border border-slate-300 bg-white shadow-sm cursor-pointer" onclick="openManualImageModal('{{ asset('images/manual/menu-17-initial-balances.svg') }}', 'Menu #17: Saldo Awal Akun (/accounting/initial-balances)')">
                            <img src="{{ asset('images/manual/menu-17-initial-balances.svg') }}" alt="Ilustrasi Menu Saldo Awal Akun" class="w-full h-auto block">
                            <div class="no-print absolute bottom-2 right-2 px-2.5 py-1 rounded-lg bg-slate-900/80 text-white text-[10px] font-bold flex items-center space-x-1.5 group-hover:bg-indigo-600 transition">
                                <i class="fa-solid fa-magnifying-glass-plus"></i>
                                <span>Klik untuk Perbesar Gambar</span>
                            </div>
                        </div>

                        <ol class="list-decimal list-inside space-y-1 text-slate-600 bg-white p-3.5 rounded-xl border border-slate-200/80">
                            <li><strong>Pilih Tahun Fiskal Saldo Awal:</strong> Pilih tahun buku pada bagian atas halaman.</li>
                            <li><strong>Input Nominal Kolom Debit & Kredit:</strong> Isi angka saldo awal pada akun-akun neraca.</li>
                            <li><strong>Pastikan Status BALANCED Lalu Simpan:</strong> Pastikan total Debit sama dengan total Kredit (Selisih Rp 0), lalu klik <strong>Simpan Saldo Awal</strong>.</li>
                        </ol>
                    </div>

                    <!-- Menu 18: Penjurnalan (Jurnal Umum) -->
                    <div class="p-4 md:p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-2">
                            <div>
                                <span class="text-[10px] font-extrabold uppercase px-2 py-0.5 rounded bg-purple-100 text-purple-800 mr-1.5">Menu #18</span>
                                <h3 class="inline text-sm font-extrabold text-slate-900"><i class="fa-solid fa-book-journal-whills text-purple-600 mr-1"></i> Penjurnalan / Jurnal Umum (`/accounting/journals`)</h3>
                            </div>
                            @if(Auth::user()->hasPermission('accounting.journals.index', 'view'))
                                <a href="{{ route('accounting.journals.index') }}" class="no-print px-3 py-1 rounded-lg bg-purple-600 hover:bg-purple-700 text-white font-bold text-[11px]">Buka Menu &rarr;</a>
                            @endif
                        </div>
                        <p class="text-slate-600"><strong>Fungsi:</strong> Mencatat seluruh bukti transaksi keuangan harian menggunakan metode pembukuan berpasangan (<em>Double-Entry Bookkeeping</em>).</p>

                        <!-- Gambar Ilustrasi Menu #18 -->
                        <div class="manual-illustration-box relative group rounded-xl overflow-hidden border border-slate-300 bg-white shadow-sm cursor-pointer" onclick="openManualImageModal('{{ asset('images/manual/menu-18-journals.svg') }}', 'Menu #18: Penjurnalan / Jurnal Umum (/accounting/journals)')">
                            <img src="{{ asset('images/manual/menu-18-journals.svg') }}" alt="Ilustrasi Menu Penjurnalan Jurnal Umum" class="w-full h-auto block">
                            <div class="no-print absolute bottom-2 right-2 px-2.5 py-1 rounded-lg bg-slate-900/80 text-white text-[10px] font-bold flex items-center space-x-1.5 group-hover:bg-indigo-600 transition">
                                <i class="fa-solid fa-magnifying-glass-plus"></i>
                                <span>Klik untuk Perbesar Gambar</span>
                            </div>
                        </div>

                        <ol class="list-decimal list-inside space-y-1 text-slate-600 bg-white p-3.5 rounded-xl border border-slate-200/80">
                            <li><strong>Klik + Buat Jurnal Umum Baru:</strong> Masukkan tanggal transaksi, nomor referensi bukti, dan deskripsi jurnal.</li>
                            <li><strong>Pilih Minimal 2 Akun COA (Debit & Kredit):</strong> Pilih akun di sisi Debit dan akun lawan di sisi Kredit beserta nominalnya.</li>
                            <li><strong>Total Debit = Kredit (Selisih Rp 0) & Simpan:</strong> Pastikan indikator berwarna hijau (<em>Balanced</em>) lalu klik <strong>Posting & Simpan Jurnal</strong>.</li>
                        </ol>
                    </div>

                    <!-- Menu 19: Buku Besar -->
                    <div class="p-4 md:p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-2">
                            <div>
                                <span class="text-[10px] font-extrabold uppercase px-2 py-0.5 rounded bg-purple-100 text-purple-800 mr-1.5">Menu #19</span>
                                <h3 class="inline text-sm font-extrabold text-slate-900"><i class="fa-solid fa-book-bookmark text-purple-600 mr-1"></i> Buku Besar / General Ledger (`/accounting/ledger`)</h3>
                            </div>
                            @if(Auth::user()->hasPermission('accounting.ledger.index', 'view'))
                                <a href="{{ route('accounting.ledger.index') }}" class="no-print px-3 py-1 rounded-lg bg-purple-600 hover:bg-purple-700 text-white font-bold text-[11px]">Buka Menu &rarr;</a>
                            @endif
                        </div>
                        <p class="text-slate-600"><strong>Fungsi:</strong> Menampilkan rincian mutasi transaksi Debit/Kredit dan saldo berjalan per akun COA.</p>

                        <!-- Gambar Ilustrasi Menu #19 -->
                        <div class="manual-illustration-box relative group rounded-xl overflow-hidden border border-slate-300 bg-white shadow-sm cursor-pointer" onclick="openManualImageModal('{{ asset('images/manual/menu-19-ledger.svg') }}', 'Menu #19: Buku Besar / General Ledger (/accounting/ledger)')">
                            <img src="{{ asset('images/manual/menu-19-ledger.svg') }}" alt="Ilustrasi Menu Buku Besar" class="w-full h-auto block">
                            <div class="no-print absolute bottom-2 right-2 px-2.5 py-1 rounded-lg bg-slate-900/80 text-white text-[10px] font-bold flex items-center space-x-1.5 group-hover:bg-indigo-600 transition">
                                <i class="fa-solid fa-magnifying-glass-plus"></i>
                                <span>Klik untuk Perbesar Gambar</span>
                            </div>
                        </div>

                        <ol class="list-decimal list-inside space-y-1 text-slate-600 bg-white p-3.5 rounded-xl border border-slate-200/80">
                            <li><strong>Pilih Akun COA & Periode Tanggal:</strong> Pilih akun yang ingin ditelusuri beserta tanggal awal dan akhir.</li>
                            <li><strong>Rincian Mutasi Debit & Kredit Kronologis:</strong> Periksa setiap baris jurnal yang memengaruhi akun tersebut.</li>
                            <li><strong>Pantau Saldo Akhir Berjalan Akun:</strong> Lihat kolom paling kanan untuk mengetahui posisi saldo terkini akun.</li>
                        </ol>
                    </div>

                    <!-- Menu 20: Laporan Laba Rugi -->
                    <div class="p-4 md:p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-2">
                            <div>
                                <span class="text-[10px] font-extrabold uppercase px-2 py-0.5 rounded bg-purple-100 text-purple-800 mr-1.5">Menu #20</span>
                                <h3 class="inline text-sm font-extrabold text-slate-900"><i class="fa-solid fa-chart-pie text-purple-600 mr-1"></i> Laporan Laba Rugi / P&L (`/accounting/reports/profit-loss`)</h3>
                            </div>
                            @if(Auth::user()->hasPermission('accounting.profit-loss.index', 'view'))
                                <a href="{{ route('accounting.profit-loss.index') }}" class="no-print px-3 py-1 rounded-lg bg-purple-600 hover:bg-purple-700 text-white font-bold text-[11px]">Buka Menu &rarr;</a>
                            @endif
                        </div>
                        <p class="text-slate-600"><strong>Fungsi:</strong> Menghitung kinerja profitabilitas perusahaan (Total Pendapatan dikurangi Total Beban Operasional).</p>

                        <!-- Gambar Ilustrasi Menu #20 -->
                        <div class="manual-illustration-box relative group rounded-xl overflow-hidden border border-slate-300 bg-white shadow-sm cursor-pointer" onclick="openManualImageModal('{{ asset('images/manual/menu-20-profit-loss.svg') }}', 'Menu #20: Laporan Laba Rugi / P&L (/accounting/reports/profit-loss)')">
                            <img src="{{ asset('images/manual/menu-20-profit-loss.svg') }}" alt="Ilustrasi Menu Laporan Laba Rugi" class="w-full h-auto block">
                            <div class="no-print absolute bottom-2 right-2 px-2.5 py-1 rounded-lg bg-slate-900/80 text-white text-[10px] font-bold flex items-center space-x-1.5 group-hover:bg-indigo-600 transition">
                                <i class="fa-solid fa-magnifying-glass-plus"></i>
                                <span>Klik untuk Perbesar Gambar</span>
                            </div>
                        </div>

                        <ol class="list-decimal list-inside space-y-1 text-slate-600 bg-white p-3.5 rounded-xl border border-slate-200/80">
                            <li><strong>Pilih Rentang Tanggal Laporan:</strong> Tentukan periode bulan/tahun yang ingin dievaluasi lalu klik Filter.</li>
                            <li><strong>Rekapitulasi Akun Revenue vs Expense:</strong> Periksa rincian akun pendapatan ongkir dibandingkan beban operasional.</li>
                            <li><strong>Hasil Perhitungan Laba / Rugi Bersih:</strong> Lihat baris paling bawah untuk mengetahui nilai <em>Net Profit / Loss</em> periode berjalan.</li>
                        </ol>
                    </div>

                    <!-- Menu 21: Laporan Neraca -->
                    <div class="p-4 md:p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-2">
                            <div>
                                <span class="text-[10px] font-extrabold uppercase px-2 py-0.5 rounded bg-purple-100 text-purple-800 mr-1.5">Menu #21</span>
                                <h3 class="inline text-sm font-extrabold text-slate-900"><i class="fa-solid fa-building-columns text-purple-600 mr-1"></i> Laporan Neraca / Balance Sheet (`/accounting/reports/balance-sheet`)</h3>
                            </div>
                            @if(Auth::user()->hasPermission('accounting.balance-sheet.index', 'view'))
                                <a href="{{ route('accounting.balance-sheet.index') }}" class="no-print px-3 py-1 rounded-lg bg-purple-600 hover:bg-purple-700 text-white font-bold text-[11px]">Buka Menu &rarr;</a>
                            @endif
                        </div>
                        <p class="text-slate-600"><strong>Fungsi:</strong> Menampilkan posisi keuangan Aktiva (Harta) terhadap Pasiva (Kewajiban + Ekuitas Modal).</p>

                        <!-- Gambar Ilustrasi Menu #21 -->
                        <div class="manual-illustration-box relative group rounded-xl overflow-hidden border border-slate-300 bg-white shadow-sm cursor-pointer" onclick="openManualImageModal('{{ asset('images/manual/menu-21-balance-sheet.svg') }}', 'Menu #21: Laporan Neraca / Balance Sheet (/accounting/reports/balance-sheet)')">
                            <img src="{{ asset('images/manual/menu-21-balance-sheet.svg') }}" alt="Ilustrasi Menu Laporan Neraca" class="w-full h-auto block">
                            <div class="no-print absolute bottom-2 right-2 px-2.5 py-1 rounded-lg bg-slate-900/80 text-white text-[10px] font-bold flex items-center space-x-1.5 group-hover:bg-indigo-600 transition">
                                <i class="fa-solid fa-magnifying-glass-plus"></i>
                                <span>Klik untuk Perbesar Gambar</span>
                            </div>
                        </div>

                        <ol class="list-decimal list-inside space-y-1 text-slate-600 bg-white p-3.5 rounded-xl border border-slate-200/80">
                            <li><strong>Pilih Tanggal Cut-Off Neraca:</strong> Pilih tanggal posisi laporan neraca lalu klik Tampilkan.</li>
                            <li><strong>Bandingkan Sisi Aktiva vs Kewajiban & Modal:</strong> Evaluasi nilai Kas, Piutang, dan Aset terhadap Utang dan Modal.</li>
                            <li><strong>Verifikasi Aktiva = Pasiva (Seimbang):</strong> Pastikan indikator keseimbangan neraca berstatus <em>SEIMBANG</em>.</li>
                        </ol>
                    </div>

                    <!-- Menu 22: Tutup Buku Akhir Tahun -->
                    <div class="p-4 md:p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-2">
                            <div>
                                <span class="text-[10px] font-extrabold uppercase px-2 py-0.5 rounded bg-purple-100 text-purple-800 mr-1.5">Menu #22</span>
                                <h3 class="inline text-sm font-extrabold text-slate-900"><i class="fa-solid fa-calendar-check text-purple-600 mr-1"></i> Tutup Buku Akhir Tahun (`/accounting/closing`)</h3>
                            </div>
                            @if(Auth::user()->hasPermission('accounting.closing.index', 'view'))
                                <a href="{{ route('accounting.closing.index') }}" class="no-print px-3 py-1 rounded-lg bg-purple-600 hover:bg-purple-700 text-white font-bold text-[11px]">Buka Menu &rarr;</a>
                            @endif
                        </div>
                        <p class="text-slate-600"><strong>Fungsi:</strong> Menutup periode akuntansi tahunan, memindahkan laba bersih ke Laba Ditahan, dan mengunci jurnal tahun tersebut.</p>

                        <!-- Gambar Ilustrasi Menu #22 -->
                        <div class="manual-illustration-box relative group rounded-xl overflow-hidden border border-slate-300 bg-white shadow-sm cursor-pointer" onclick="openManualImageModal('{{ asset('images/manual/menu-22-closing.svg') }}', 'Menu #22: Tutup Buku Akhir Tahun (/accounting/closing)')">
                            <img src="{{ asset('images/manual/menu-22-closing.svg') }}" alt="Ilustrasi Menu Tutup Buku Akhir Tahun" class="w-full h-auto block">
                            <div class="no-print absolute bottom-2 right-2 px-2.5 py-1 rounded-lg bg-slate-900/80 text-white text-[10px] font-bold flex items-center space-x-1.5 group-hover:bg-indigo-600 transition">
                                <i class="fa-solid fa-magnifying-glass-plus"></i>
                                <span>Klik untuk Perbesar Gambar</span>
                            </div>
                        </div>

                        <ol class="list-decimal list-inside space-y-1 text-slate-600 bg-white p-3.5 rounded-xl border border-slate-200/80">
                            <li><strong>Pilih Tahun Fiskal & Klik Proses Tutup Buku:</strong> Pilih tahun yang sudah selesai diaudit.</li>
                            <li><strong>Otomatis Pindahkan Laba Bersih ke Laba Ditahan:</strong> Sistem membuat jurnal penutup otomatis atas seluruh akun Revenue & Expense.</li>
                            <li><strong>Kunci Periode Agar Jurnal Tidak Berubah:</strong> Status tahun buku berubah menjadi <em>CLOSED (Terkunci)</em>.</li>
                        </ol>
                    </div>
                </div>
            </section>

            <!-- ================================================================= -->
            <!-- BAB 6: CARA PENGGUNAAN MENU MASTER DATA & SISTEM (MENU 23 - 30)   -->
            <!-- ================================================================= -->
            <section id="bab-6" data-roles="all master" class="manual-section manual-card bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="p-5 md:p-6 bg-rose-950 text-white flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <span class="w-9 h-9 rounded-xl bg-rose-600 text-white font-black text-sm flex items-center justify-center shadow">06</span>
                        <div>
                            <h2 class="text-base md:text-lg font-extrabold tracking-tight">Cara Penggunaan Menu Kategori: Master Data & Sistem</h2>
                            <p class="text-xs text-rose-200">Panduan lengkap beserta gambar ilustrasi untuk 8 menu Master Data, Manajemen Pengguna/Role, dan Pengaturan Web</p>
                        </div>
                    </div>
                    <i class="fa-solid fa-sliders text-2xl text-rose-400/50 hidden sm:block"></i>
                </div>

                <div class="p-5 md:p-6 space-y-6 text-xs text-slate-700">
                    <!-- Menu 23: Master Transit Hub -->
                    <div class="p-4 md:p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-2">
                            <div>
                                <span class="text-[10px] font-extrabold uppercase px-2 py-0.5 rounded bg-rose-100 text-rose-800 mr-1.5">Menu #23</span>
                                <h3 class="inline text-sm font-extrabold text-slate-900"><i class="fa-solid fa-warehouse text-rose-600 mr-1"></i> Master Transit Hub (`/branch-hubs`)</h3>
                            </div>
                            @if(Auth::user()->hasPermission('branch-hubs.index', 'view'))
                                <a href="{{ route('branch-hubs.index') }}" class="no-print px-3 py-1 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-bold text-[11px]">Buka Menu &rarr;</a>
                            @endif
                        </div>
                        <p class="text-slate-600"><strong>Fungsi:</strong> Mengelola daftar kantor cabang dan gudang sortir (Sorting & Transit Hub).</p>

                        <!-- Gambar Ilustrasi Menu #23 -->
                        <div class="manual-illustration-box relative group rounded-xl overflow-hidden border border-slate-300 bg-white shadow-sm cursor-pointer" onclick="openManualImageModal('{{ asset('images/manual/menu-23-branch-hubs.svg') }}', 'Menu #23: Master Transit Hub (/branch-hubs)')">
                            <img src="{{ asset('images/manual/menu-23-branch-hubs.svg') }}" alt="Ilustrasi Menu Master Transit Hub" class="w-full h-auto block">
                            <div class="no-print absolute bottom-2 right-2 px-2.5 py-1 rounded-lg bg-slate-900/80 text-white text-[10px] font-bold flex items-center space-x-1.5 group-hover:bg-indigo-600 transition">
                                <i class="fa-solid fa-magnifying-glass-plus"></i>
                                <span>Klik untuk Perbesar Gambar</span>
                            </div>
                        </div>

                        <ol class="list-decimal list-inside space-y-1 text-slate-600 bg-white p-3.5 rounded-xl border border-slate-200/80">
                            <li><strong>Klik + Tambah Hub Baru:</strong> Buka form penambahan cabang/gudang transit.</li>
                            <li><strong>Isi Kode Hub, Kota, Alamat & Nama PIC:</strong> Masukkan kode unik cabang (contoh: <code class="font-mono">HUB-JKT01</code>), alamat lengkap, telepon, dan Kepala Gudang.</li>
                            <li><strong>Edit / Hapus Data Gudang Transit:</strong> Gunakan tombol aksi di sebelah kanan baris untuk memperbarui informasi Hub.</li>
                        </ol>
                    </div>

                    <!-- Menu 24: Manajemen Pengguna -->
                    <div class="p-4 md:p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-2">
                            <div>
                                <span class="text-[10px] font-extrabold uppercase px-2 py-0.5 rounded bg-rose-100 text-rose-800 mr-1.5">Menu #24</span>
                                <h3 class="inline text-sm font-extrabold text-slate-900"><i class="fa-solid fa-users-gear text-rose-600 mr-1"></i> Manajemen Pengguna (`/users`)</h3>
                            </div>
                            @if(Auth::user()->hasPermission('users.index', 'view'))
                                <a href="{{ route('users.index') }}" class="no-print px-3 py-1 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-bold text-[11px]">Buka Menu &rarr;</a>
                            @endif
                        </div>
                        <p class="text-slate-600"><strong>Fungsi:</strong> Mengelola seluruh akun login pengguna internal maupun eksternal (Admin, Staff, Courier, Customer).</p>

                        <!-- Gambar Ilustrasi Menu #24 -->
                        <div class="manual-illustration-box relative group rounded-xl overflow-hidden border border-slate-300 bg-white shadow-sm cursor-pointer" onclick="openManualImageModal('{{ asset('images/manual/menu-24-users.svg') }}', 'Menu #24: Manajemen Pengguna (/users)')">
                            <img src="{{ asset('images/manual/menu-24-users.svg') }}" alt="Ilustrasi Menu Manajemen Pengguna" class="w-full h-auto block">
                            <div class="no-print absolute bottom-2 right-2 px-2.5 py-1 rounded-lg bg-slate-900/80 text-white text-[10px] font-bold flex items-center space-x-1.5 group-hover:bg-indigo-600 transition">
                                <i class="fa-solid fa-magnifying-glass-plus"></i>
                                <span>Klik untuk Perbesar Gambar</span>
                            </div>
                        </div>

                        <ol class="list-decimal list-inside space-y-1 text-slate-600 bg-white p-3.5 rounded-xl border border-slate-200/80">
                            <li><strong>Klik + Tambah Pengguna Baru:</strong> Masukkan nama lengkap, alamat email login, nomor telepon, dan password awal.</li>
                            <li><strong>Tetapkan Role (Admin, Staff, Courier, Customer):</strong> Pilih role yang sesuai agar hak akses menu pengguna otomatis menyesuaikan.</li>
                            <li><strong>Edit Profil / Ganti Password Login:</strong> Klik tombol Edit untuk memperbarui data user atau mereset password.</li>
                        </ol>
                    </div>

                    <!-- Menu 25: Manajemen Menu & Role -->
                    <div class="p-4 md:p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-2">
                            <div>
                                <span class="text-[10px] font-extrabold uppercase px-2 py-0.5 rounded bg-rose-100 text-rose-800 mr-1.5">Menu #25</span>
                                <h3 class="inline text-sm font-extrabold text-slate-900"><i class="fa-solid fa-shield-halved text-rose-600 mr-1"></i> Manajemen Menu & Role (`/roles` & `/menus`)</h3>
                            </div>
                            @if(Auth::user()->hasPermission('roles.index', 'view'))
                                <a href="{{ route('roles.index') }}" class="no-print px-3 py-1 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-bold text-[11px]">Buka Menu &rarr;</a>
                            @endif
                        </div>
                        <p class="text-slate-600"><strong>Fungsi:</strong> Mengatur pembuatan Role baru, mengelola daftar navigasi menu, dan mengatur matriks izin akses CRUD secara detail.</p>

                        <!-- Gambar Ilustrasi Menu #25 -->
                        <div class="manual-illustration-box relative group rounded-xl overflow-hidden border border-slate-300 bg-white shadow-sm cursor-pointer" onclick="openManualImageModal('{{ asset('images/manual/menu-25-roles-menus.svg') }}', 'Menu #25: Manajemen Menu & Role (/roles & /menus)')">
                            <img src="{{ asset('images/manual/menu-25-roles-menus.svg') }}" alt="Ilustrasi Menu Manajemen Menu & Role" class="w-full h-auto block">
                            <div class="no-print absolute bottom-2 right-2 px-2.5 py-1 rounded-lg bg-slate-900/80 text-white text-[10px] font-bold flex items-center space-x-1.5 group-hover:bg-indigo-600 transition">
                                <i class="fa-solid fa-magnifying-glass-plus"></i>
                                <span>Klik untuk Perbesar Gambar</span>
                            </div>
                        </div>

                        <ol class="list-decimal list-inside space-y-1 text-slate-600 bg-white p-3.5 rounded-xl border border-slate-200/80">
                            <li><strong>Pilih Role & Klik Kelola Struktur Menu:</strong> Pilih Role untuk mengatur izinnya, atau klik <strong>Kelola Struktur Menu</strong> (`/menus`) untuk menambah/mengurutkan menu sidebar.</li>
                            <li><strong>Centang Hak Akses Lihat, Tambah, Edit, Hapus & Gaji:</strong> Atur matriks checkbox per baris menu sesuai wewenang role tersebut.</li>
                            <li><strong>Klik Simpan Konfigurasi Hak Akses:</strong> Simpan perubahan matriks permission agar langsung berlaku.</li>
                        </ol>
                    </div>

                    <!-- Menu 26: Master Data Kurir -->
                    <div class="p-4 md:p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-2">
                            <div>
                                <span class="text-[10px] font-extrabold uppercase px-2 py-0.5 rounded bg-rose-100 text-rose-800 mr-1.5">Menu #26</span>
                                <h3 class="inline text-sm font-extrabold text-slate-900"><i class="fa-solid fa-user-gear text-rose-600 mr-1"></i> Master Data Kurir (`/couriers`)</h3>
                            </div>
                            @if(Auth::user()->hasPermission('couriers.index', 'view'))
                                <a href="{{ route('couriers.index') }}" class="no-print px-3 py-1 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-bold text-[11px]">Buka Menu &rarr;</a>
                            @endif
                        </div>
                        <p class="text-slate-600"><strong>Fungsi:</strong> Mengelola database personel kurir/driver lapangan, skema gaji & komisi, serta dokumen legalitas (Foto, KTP, SIM, KK).</p>

                        <!-- Gambar Ilustrasi Menu #26 -->
                        <div class="manual-illustration-box relative group rounded-xl overflow-hidden border border-slate-300 bg-white shadow-sm cursor-pointer" onclick="openManualImageModal('{{ asset('images/manual/menu-26-couriers.svg') }}', 'Menu #26: Master Data Kurir (/couriers)')">
                            <img src="{{ asset('images/manual/menu-26-couriers.svg') }}" alt="Ilustrasi Menu Master Data Kurir" class="w-full h-auto block">
                            <div class="no-print absolute bottom-2 right-2 px-2.5 py-1 rounded-lg bg-slate-900/80 text-white text-[10px] font-bold flex items-center space-x-1.5 group-hover:bg-indigo-600 transition">
                                <i class="fa-solid fa-magnifying-glass-plus"></i>
                                <span>Klik untuk Perbesar Gambar</span>
                            </div>
                        </div>

                        <ol class="list-decimal list-inside space-y-1 text-slate-600 bg-white p-3.5 rounded-xl border border-slate-200/80">
                            <li><strong>Klik + Tambah Kurir Baru:</strong> Isi kode kurir, nama lengkap, tanggal lahir, nomor telepon, dan armada kendaraan yang digunakan.</li>
                            <li><strong>Atur Gaji Pokok, Komisi & Kontak Darurat:</strong> Tentukan nominal Gaji Pokok bulanan dan Komisi per paket terkirim.</li>
                            <li><strong>Unggah Foto Diri, KTP, SIM & KK:</strong> Lampirkan dokumen identitas kurir dan atur status ketersediaan (<em>Available / On Duty / Off</em>).</li>
                        </ol>
                    </div>

                    <!-- Menu 27: Armada Kendaraan -->
                    <div class="p-4 md:p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-2">
                            <div>
                                <span class="text-[10px] font-extrabold uppercase px-2 py-0.5 rounded bg-rose-100 text-rose-800 mr-1.5">Menu #27</span>
                                <h3 class="inline text-sm font-extrabold text-slate-900"><i class="fa-solid fa-truck text-rose-600 mr-1"></i> Armada Kendaraan (`/vehicles`)</h3>
                            </div>
                            @if(Auth::user()->hasPermission('vehicles.index', 'view'))
                                <a href="{{ route('vehicles.index') }}" class="no-print px-3 py-1 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-bold text-[11px]">Buka Menu &rarr;</a>
                            @endif
                        </div>
                        <p class="text-slate-600"><strong>Fungsi:</strong> Mengelola daftar kendaraan operasional (Motor Kurir, Blindvan, Truk Box, Wingbox), kapasitas angkut, dan status kepemilikan.</p>

                        <!-- Gambar Ilustrasi Menu #27 -->
                        <div class="manual-illustration-box relative group rounded-xl overflow-hidden border border-slate-300 bg-white shadow-sm cursor-pointer" onclick="openManualImageModal('{{ asset('images/manual/menu-27-vehicles.svg') }}', 'Menu #27: Armada Kendaraan (/vehicles)')">
                            <img src="{{ asset('images/manual/menu-27-vehicles.svg') }}" alt="Ilustrasi Menu Armada Kendaraan" class="w-full h-auto block">
                            <div class="no-print absolute bottom-2 right-2 px-2.5 py-1 rounded-lg bg-slate-900/80 text-white text-[10px] font-bold flex items-center space-x-1.5 group-hover:bg-indigo-600 transition">
                                <i class="fa-solid fa-magnifying-glass-plus"></i>
                                <span>Klik untuk Perbesar Gambar</span>
                            </div>
                        </div>

                        <ol class="list-decimal list-inside space-y-1 text-slate-600 bg-white p-3.5 rounded-xl border border-slate-200/80">
                            <li><strong>Klik + Tambah Armada Kendaraan:</strong> Buka form registrasi unit kendaraan baru.</li>
                            <li><strong>Input Plat Nomor, Tipe & Kapasitas (Kg):</strong> Masukkan Nomor Polisi (contoh: <code class="font-mono">B 9123 LGS</code>), jenis karoseri, dan daya angkut maksimal.</li>
                            <li><strong>Atur Kepemilikan Aset/Sewa & Status:</strong> Pilih apakah kendaraan milik sendiri (aset) atau sewa vendor, serta status operasionalnya (<em>Active / Maintenance</em>).</li>
                        </ol>
                    </div>

                    <!-- Menu 28: Master Tarif & Ongkir -->
                    <div class="p-4 md:p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-2">
                            <div>
                                <span class="text-[10px] font-extrabold uppercase px-2 py-0.5 rounded bg-rose-100 text-rose-800 mr-1.5">Menu #28</span>
                                <h3 class="inline text-sm font-extrabold text-slate-900"><i class="fa-solid fa-tags text-rose-600 mr-1"></i> Master Tarif & Ongkir (`/tariffs`)</h3>
                            </div>
                            @if(Auth::user()->hasPermission('tariffs.index', 'view'))
                                <a href="{{ route('tariffs.index') }}" class="no-print px-3 py-1 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-bold text-[11px]">Buka Menu &rarr;</a>
                            @endif
                        </div>
                        <p class="text-slate-600"><strong>Fungsi:</strong> Mengatur matriks harga ongkos kirim per kilogram dan estimasi hari pengiriman (SLA) untuk setiap rute asal-tujuan.</p>

                        <!-- Gambar Ilustrasi Menu #28 -->
                        <div class="manual-illustration-box relative group rounded-xl overflow-hidden border border-slate-300 bg-white shadow-sm cursor-pointer" onclick="openManualImageModal('{{ asset('images/manual/menu-28-tariffs.svg') }}', 'Menu #28: Master Tarif & Ongkir (/tariffs)')">
                            <img src="{{ asset('images/manual/menu-28-tariffs.svg') }}" alt="Ilustrasi Menu Master Tarif & Ongkir" class="w-full h-auto block">
                            <div class="no-print absolute bottom-2 right-2 px-2.5 py-1 rounded-lg bg-slate-900/80 text-white text-[10px] font-bold flex items-center space-x-1.5 group-hover:bg-indigo-600 transition">
                                <i class="fa-solid fa-magnifying-glass-plus"></i>
                                <span>Klik untuk Perbesar Gambar</span>
                            </div>
                        </div>

                        <ol class="list-decimal list-inside space-y-1 text-slate-600 bg-white p-3.5 rounded-xl border border-slate-200/80">
                            <li><strong>Klik + Tambah Rute Tarif Ongkir:</strong> Pilih Provinsi, Kota/Kabupaten, dan Kecamatan Asal serta Tujuan.</li>
                            <li><strong>Set Harga/Kg, Berat Minimum & Layanan:</strong> Tentukan jenis layanan (<em>Reguler, Express, Cargo</em>) dan tarif per Kg.</li>
                            <li><strong>Tentukan Estimasi Hari Pengiriman (SLA):</strong> Isi estimasi hari tiba (contoh: <code class="font-mono">2 - 3 Hari</code>) lalu klik Simpan.</li>
                        </ol>
                    </div>

                    <!-- Menu 29: Master Wilayah & Kode Pos -->
                    <div class="p-4 md:p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-2">
                            <div>
                                <span class="text-[10px] font-extrabold uppercase px-2 py-0.5 rounded bg-rose-100 text-rose-800 mr-1.5">Menu #29</span>
                                <h3 class="inline text-sm font-extrabold text-slate-900"><i class="fa-solid fa-map-location-dot text-rose-600 mr-1"></i> Master Wilayah & Kode Pos (`/regions`)</h3>
                            </div>
                            @if(Auth::user()->hasPermission('regions.index', 'view'))
                                <a href="{{ route('regions.index') }}" class="no-print px-3 py-1 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-bold text-[11px]">Buka Menu &rarr;</a>
                            @endif
                        </div>
                        <p class="text-slate-600"><strong>Fungsi:</strong> Mengelola hierarki wilayah administratif Indonesia (Provinsi, Kota/Kabupaten, Kecamatan, Kelurahan & Kode Pos).</p>

                        <!-- Gambar Ilustrasi Menu #29 -->
                        <div class="manual-illustration-box relative group rounded-xl overflow-hidden border border-slate-300 bg-white shadow-sm cursor-pointer" onclick="openManualImageModal('{{ asset('images/manual/menu-29-regions.svg') }}', 'Menu #29: Master Wilayah & Kode Pos (/regions)')">
                            <img src="{{ asset('images/manual/menu-29-regions.svg') }}" alt="Ilustrasi Menu Master Wilayah & Kode Pos" class="w-full h-auto block">
                            <div class="no-print absolute bottom-2 right-2 px-2.5 py-1 rounded-lg bg-slate-900/80 text-white text-[10px] font-bold flex items-center space-x-1.5 group-hover:bg-indigo-600 transition">
                                <i class="fa-solid fa-magnifying-glass-plus"></i>
                                <span>Klik untuk Perbesar Gambar</span>
                            </div>
                        </div>

                        <ol class="list-decimal list-inside space-y-1 text-slate-600 bg-white p-3.5 rounded-xl border border-slate-200/80">
                            <li><strong>Pilih Tab Provinsi, Kota, Kecamatan, Kelurahan:</strong> Berpindah antar 4 tab tingkat wilayah atau gunakan pencarian kode pos.</li>
                            <li><strong>Download Template / Import & Export CSV:</strong> Gunakan fitur Import CSV Massal untuk mengunggah data wilayah secara cepat.</li>
                            <li><strong>Tambah / Edit Kode Pos Wilayah:</strong> Klik tombol tambah manual untuk menambahkan entitas wilayah baru.</li>
                        </ol>
                    </div>

                    <!-- Menu 30: Pengaturan Web & Logo -->
                    <div class="p-4 md:p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-2">
                            <div>
                                <span class="text-[10px] font-extrabold uppercase px-2 py-0.5 rounded bg-rose-100 text-rose-800 mr-1.5">Menu #30</span>
                                <h3 class="inline text-sm font-extrabold text-slate-900"><i class="fa-solid fa-gear text-rose-600 mr-1"></i> Pengaturan Web & Logo (`/settings`)</h3>
                            </div>
                            @if(Auth::user()->hasPermission('settings.index', 'view'))
                                <a href="{{ route('settings.index') }}" class="no-print px-3 py-1 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-bold text-[11px]">Buka Menu &rarr;</a>
                            @endif
                        </div>
                        <p class="text-slate-600"><strong>Fungsi:</strong> Mengatur konfigurasi White-Label Branding, konten halaman depan Company Profile, logo, dan tema warna aplikasi.</p>

                        <!-- Gambar Ilustrasi Menu #30 -->
                        <div class="manual-illustration-box relative group rounded-xl overflow-hidden border border-slate-300 bg-white shadow-sm cursor-pointer" onclick="openManualImageModal('{{ asset('images/manual/menu-30-settings.svg') }}', 'Menu #30: Pengaturan Web & Logo (/settings)')">
                            <img src="{{ asset('images/manual/menu-30-settings.svg') }}" alt="Ilustrasi Menu Pengaturan Web & Logo" class="w-full h-auto block">
                            <div class="no-print absolute bottom-2 right-2 px-2.5 py-1 rounded-lg bg-slate-900/80 text-white text-[10px] font-bold flex items-center space-x-1.5 group-hover:bg-indigo-600 transition">
                                <i class="fa-solid fa-magnifying-glass-plus"></i>
                                <span>Klik untuk Perbesar Gambar</span>
                            </div>
                        </div>

                        <ol class="list-decimal list-inside space-y-1 text-slate-600 bg-white p-3.5 rounded-xl border border-slate-200/80">
                            <li><strong>Edit Konten Hero Banner & Nama Perusahaan:</strong> Sesuaikan judul banner utama halaman depan, nama aplikasi, dan slogan perusahaan.</li>
                            <li><strong>Upload File Logo Baru & Pilih Tema Warna:</strong> Unggah gambar logo korporat (PNG/SVG/JPG) dan pilih palet warna utama.</li>
                            <li><strong>Klik Simpan Pengaturan Website:</strong> Simpan perubahan agar tampilan seluruh aplikasi langsung diperbarui.</li>
                        </ol>
                    </div>
                </div>
            </section>

            <!-- ================================================================= -->
            <!-- BAB 7: CARA PENGGUNAAN MENU PORTAL KURIR, CUSTOMER & PUBLIK       -->
            <!-- ================================================================= -->
            <section id="bab-7" data-roles="all portal" class="manual-section manual-card bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="p-5 md:p-6 bg-amber-500 text-slate-950 flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <span class="w-9 h-9 rounded-xl bg-slate-950 text-amber-400 font-black text-sm flex items-center justify-center shadow">07</span>
                        <div>
                            <h2 class="text-base md:text-lg font-extrabold tracking-tight">Cara Penggunaan Menu Khusus: Portal Kurir, Customer & Publik</h2>
                            <p class="text-xs text-amber-950/80 font-semibold">Panduan penggunaan beserta gambar ilustrasi pada akun Kurir, akun Customer B2B, dan halaman Lacak Resi Publik</p>
                        </div>
                    </div>
                    <i class="fa-solid fa-mobile-screen-button text-2xl text-slate-950/30 hidden sm:block"></i>
                </div>

                <div class="p-5 md:p-6 space-y-6 text-xs text-slate-700">
                    <!-- Menu 31: Portal Kurir & Mobile ePOD -->
                    <div class="p-4 md:p-5 rounded-2xl bg-amber-50/70 border border-amber-200 space-y-3">
                        <h3 class="text-sm font-extrabold text-slate-900 flex items-center">
                            <span class="text-[10px] font-extrabold uppercase px-2 py-0.5 rounded bg-amber-200 text-amber-950 mr-2">Menu #31</span>
                            <i class="fa-solid fa-truck-ramp-box text-amber-600 mr-1.5"></i> Portal Kurir: "Tugas Pengiriman Saya" & Scan QR Mobile ePOD (`/epod/{resi}`)
                        </h3>

                        <!-- Gambar Ilustrasi Menu #31 -->
                        <div class="manual-illustration-box relative group rounded-xl overflow-hidden border border-amber-300 bg-white shadow-sm cursor-pointer" onclick="openManualImageModal('{{ asset('images/manual/menu-31-epod-mobile.svg') }}', 'Menu #31: Portal Tugas Kurir & Scan QR Mobile ePOD (/epod/{resi})')">
                            <img src="{{ asset('images/manual/menu-31-epod-mobile.svg') }}" alt="Ilustrasi Menu Mobile ePOD Kurir" class="w-full h-auto block">
                            <div class="no-print absolute bottom-2 right-2 px-2.5 py-1 rounded-lg bg-slate-900/80 text-white text-[10px] font-bold flex items-center space-x-1.5 group-hover:bg-indigo-600 transition">
                                <i class="fa-solid fa-magnifying-glass-plus"></i>
                                <span>Klik untuk Perbesar Gambar</span>
                            </div>
                        </div>

                        <ol class="list-decimal list-inside space-y-1.5 text-slate-700 bg-white p-3.5 rounded-xl border border-amber-200/80">
                            <li><strong>Scan QR Label Resi & Update Status Transit:</strong> Pindai QR Code pada label AWB menggunakan smartphone kurir, lalu pilih status transit hingga <em>Dibawa Kurir (Out for Delivery)</em> untuk mengaktifkan form ePOD.</li>
                            <li><strong>Isi Nama Penerima, Foto Kamera & TTD Layar Sentuh:</strong> Ketik nama penerima & relasinya, ambil foto paket di lokasi, dan minta penerima menandatangani layar sentuh.</li>
                            <li><strong>GPS Otomatis Terekam & Klik Simpan DELIVERED:</strong> Pastikan titik koordinat GPS muncul lalu klik tombol <strong>Simpan Bukti ePOD & Selesaikan Pengiriman</strong>.</li>
                        </ol>
                    </div>

                    <!-- Menu 32: Portal Customer Print Multiple -->
                    <div class="p-4 md:p-5 rounded-2xl bg-sky-50/60 border border-sky-200 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-sky-200 pb-2">
                            <h3 class="text-sm font-extrabold text-slate-900">
                                <span class="text-[10px] font-extrabold uppercase px-2 py-0.5 rounded bg-sky-200 text-sky-950 mr-1.5">Menu #32</span>
                                <i class="fa-solid fa-print text-sky-600 mr-1"></i> Menu Portal Customer: Print Multiple AWB (`/customer/print-multiple`)
                            </h3>
                            <a href="{{ route('customer.print-multiple') }}" class="no-print px-3 py-1 rounded-lg bg-sky-600 hover:bg-sky-700 text-white font-bold text-[11px]">Buka Menu &rarr;</a>
                        </div>

                        <!-- Gambar Ilustrasi Menu #32 -->
                        <div class="manual-illustration-box relative group rounded-xl overflow-hidden border border-sky-300 bg-white shadow-sm cursor-pointer" onclick="openManualImageModal('{{ asset('images/manual/menu-32-customer-print-multiple.svg') }}', 'Menu #32: Portal Customer Print Multiple AWB (/customer/print-multiple)')">
                            <img src="{{ asset('images/manual/menu-32-customer-print-multiple.svg') }}" alt="Ilustrasi Menu Print Multiple AWB" class="w-full h-auto block">
                            <div class="no-print absolute bottom-2 right-2 px-2.5 py-1 rounded-lg bg-slate-900/80 text-white text-[10px] font-bold flex items-center space-x-1.5 group-hover:bg-indigo-600 transition">
                                <i class="fa-solid fa-magnifying-glass-plus"></i>
                                <span>Klik untuk Perbesar Gambar</span>
                            </div>
                        </div>

                        <ol class="list-decimal list-inside space-y-1 text-slate-600 bg-white p-3.5 rounded-xl border border-sky-100">
                            <li><strong>Centang Banyak Resi Sekaligus:</strong> Pilih kotak centang pada resi-resi yang ingin dicetak labelnya (atau klik <em>Pilih Semua</em>).</li>
                            <li><strong>Filter Berdasarkan Rentang Tanggal:</strong> Saring daftar resi berdasarkan tanggal pembuatan.</li>
                            <li><strong>Klik Cetak Resi Terpilih (Multi-Label):</strong> Cetak seluruh label AWB terpilih dalam satu dokumen siap tempel.</li>
                        </ol>
                    </div>

                    <!-- Menu 33: Portal Customer Report POD -->
                    <div class="p-4 md:p-5 rounded-2xl bg-sky-50/60 border border-sky-200 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-sky-200 pb-2">
                            <h3 class="text-sm font-extrabold text-slate-900">
                                <span class="text-[10px] font-extrabold uppercase px-2 py-0.5 rounded bg-sky-200 text-sky-950 mr-1.5">Menu #33</span>
                                <i class="fa-solid fa-file-excel text-emerald-600 mr-1"></i> Menu Portal Customer: Report POD & Export Excel (`/customer/report-pod`)
                            </h3>
                            <a href="{{ route('customer.report-pod') }}" class="no-print px-3 py-1 rounded-lg bg-sky-600 hover:bg-sky-700 text-white font-bold text-[11px]">Buka Menu &rarr;</a>
                        </div>

                        <!-- Gambar Ilustrasi Menu #33 -->
                        <div class="manual-illustration-box relative group rounded-xl overflow-hidden border border-sky-300 bg-white shadow-sm cursor-pointer" onclick="openManualImageModal('{{ asset('images/manual/menu-33-customer-report-pod.svg') }}', 'Menu #33: Portal Customer Report POD & Export Excel (/customer/report-pod)')">
                            <img src="{{ asset('images/manual/menu-33-customer-report-pod.svg') }}" alt="Ilustrasi Menu Report POD Customer" class="w-full h-auto block">
                            <div class="no-print absolute bottom-2 right-2 px-2.5 py-1 rounded-lg bg-slate-900/80 text-white text-[10px] font-bold flex items-center space-x-1.5 group-hover:bg-indigo-600 transition">
                                <i class="fa-solid fa-magnifying-glass-plus"></i>
                                <span>Klik untuk Perbesar Gambar</span>
                            </div>
                        </div>

                        <ol class="list-decimal list-inside space-y-1 text-slate-600 bg-white p-3.5 rounded-xl border border-sky-100">
                            <li><strong>Filter Tanggal Awal, Akhir & Status:</strong> Pilih periode pengiriman yang ingin direkonsiliasi.</li>
                            <li><strong>Lihat Nama Penerima, Relasi & Waktu Terima:</strong> Periksa bukti serah terima (POD) pada setiap resi.</li>
                            <li><strong>Klik Export Excel untuk Rekonsiliasi:</strong> Unduh laporan lengkap ke dalam format Excel/CSV.</li>
                        </ol>
                    </div>

                    <!-- Menu 34: Portal Publik Lacak Resi & Cek Tarif -->
                    <div class="p-4 md:p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-2">
                            <h3 class="text-sm font-extrabold text-slate-900">
                                <span class="text-[10px] font-extrabold uppercase px-2 py-0.5 rounded bg-indigo-100 text-indigo-800 mr-1.5">Menu #34</span>
                                <i class="fa-solid fa-magnifying-glass-location text-indigo-600 mr-1"></i> Portal Lacak Resi Publik (`/track`) & Kalkulator Cek Ongkir (`/tariffs/calculate`)
                            </h3>
                            <div class="flex items-center gap-2 no-print">
                                <a href="{{ route('tracking.index') }}" target="_blank" class="px-3 py-1 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-[11px]">Buka Lacak Resi &rarr;</a>
                                <a href="{{ route('tariffs.calculate') }}" target="_blank" class="px-3 py-1 rounded-lg bg-slate-800 hover:bg-slate-900 text-white font-bold text-[11px]">Cek Ongkir &rarr;</a>
                            </div>
                        </div>

                        <!-- Gambar Ilustrasi Menu #34 -->
                        <div class="manual-illustration-box relative group rounded-xl overflow-hidden border border-slate-300 bg-white shadow-sm cursor-pointer" onclick="openManualImageModal('{{ asset('images/manual/menu-34-public-tracking.svg') }}', 'Menu #34: Portal Lacak Resi Publik & Kalkulator Ongkir (/track)')">
                            <img src="{{ asset('images/manual/menu-34-public-tracking.svg') }}" alt="Ilustrasi Menu Portal Lacak Resi Publik" class="w-full h-auto block">
                            <div class="no-print absolute bottom-2 right-2 px-2.5 py-1 rounded-lg bg-slate-900/80 text-white text-[10px] font-bold flex items-center space-x-1.5 group-hover:bg-indigo-600 transition">
                                <i class="fa-solid fa-magnifying-glass-plus"></i>
                                <span>Klik untuk Perbesar Gambar</span>
                            </div>
                        </div>

                        <ol class="list-decimal list-inside space-y-1 text-slate-600 bg-white p-3.5 rounded-xl border border-slate-200/80">
                            <li><strong>Masukkan Nomor Resi AWB & Klik Lacak Paket:</strong> Ketik nomor AWB pada halaman pelacakan publik tanpa perlu login.</li>
                            <li><strong>Timeline Riwayat Lokasi Transit Real-Time:</strong> Pantau titik pergerakan paket secara kronologis dari Hub Asal hingga diterima.</li>
                            <li><strong>Cek Bukti Foto POD & Kalkulator Ongkir:</strong> Lihat bukti foto/tanda tangan penerima serta simulasi tarif pengiriman antar kota.</li>
                        </ol>
                    </div>
                </div>
            </section>

            <!-- ================================================================= -->
            <!-- BAB 8: FAQ & TROUBLESHOOTING (KENDALA UMUM)                       -->
            <!-- ================================================================= -->
            <section id="bab-8" data-roles="all analitik operasional accounting master portal" class="manual-section manual-card bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="p-5 md:p-6 bg-slate-800 text-white flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <span class="w-9 h-9 rounded-xl bg-amber-400 text-slate-950 font-black text-sm flex items-center justify-center shadow">08</span>
                        <div>
                            <h2 class="text-base md:text-lg font-extrabold tracking-tight">Tanya Jawab & Solusi Kendala Umum (FAQ & Troubleshooting)</h2>
                            <p class="text-xs text-slate-300">Panduan penyelesaian masalah teknis maupun operasional yang sering ditanyakan</p>
                        </div>
                    </div>
                    <i class="fa-solid fa-circle-question text-2xl text-amber-400/50 hidden sm:block"></i>
                </div>

                <div class="p-5 md:p-6 space-y-3 text-xs text-slate-700">
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
                        <h3 class="font-extrabold text-slate-900 mb-1">
                            <i class="fa-solid fa-circle-info text-indigo-600 mr-1.5"></i> Q1: Mengapa saat Kurir scan QR Code AWB, formulir input Tanda Tangan & Foto ePOD belum muncul?
                        </h3>
                        <p class="text-slate-600 leading-relaxed">
                            <strong>Solusi:</strong> Formulir serah terima akhir (ePOD) hanya aktif apabila status paket sudah berada pada tahap pengantaran terakhir (<strong>Out for Delivery / Dibawa Kurir</strong>). Pada halaman scan QR ePOD, silakan pilih status transit <em>"Dibawa Kurir (Out for Delivery)"</em> terlebih dahulu lalu klik Simpan, maka formulir ePOD akan langsung terbuka.
                        </p>
                    </div>

                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
                        <h3 class="font-extrabold text-slate-900 mb-1">
                            <i class="fa-solid fa-circle-info text-indigo-600 mr-1.5"></i> Q2: Mengapa muncul pesan "403 Akses Ditolak" saat membuka menu tertentu?
                        </h3>
                        <p class="text-slate-600 leading-relaxed">
                            <strong>Solusi:</strong> Hal tersebut menandakan Role akun Anda belum diberikan izin pada menu atau aksi tersebut. Hubungi <strong>Administrator</strong> untuk mencentang hak akses (Lihat/Tambah/Edit/Hapus) pada menu <strong>Manajemen Menu & Role &rarr; Atur Permission</strong>.
                        </p>
                    </div>

                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
                        <h3 class="font-extrabold text-slate-900 mb-1">
                            <i class="fa-solid fa-circle-info text-indigo-600 mr-1.5"></i> Q3: Bagaimana cara mengubah banyak item di Delivery Order (DO) menjadi Resi AWB tanpa mengetik ulang?
                        </h3>
                        <p class="text-slate-600 leading-relaxed">
                            <strong>Solusi:</strong> Buka halaman detail DO yang bersangkutan (`/delivery-orders/{id}`), kemudian klik tombol <strong>Generate Shipments (Terbitkan Resi)</strong>. Sistem akan otomatis membuatkan nomor resi AWB untuk seluruh penerima di dalam DO tersebut.
                        </p>
                    </div>

                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
                        <h3 class="font-extrabold text-slate-900 mb-1">
                            <i class="fa-solid fa-circle-info text-indigo-600 mr-1.5"></i> Q4: Mengapa Jurnal Umum tidak dapat disimpan atau periode tahun tidak bisa diinput?
                        </h3>
                        <p class="text-slate-600 leading-relaxed">
                            <strong>Solusi:</strong> Pastikan dua hal: (1) Total nominal kolom <strong>Debit</strong> dan <strong>Kredit</strong> harus sama persis (seimbang/balance) dan minimal terdiri dari 2 baris akun; (2) Tahun fiskal transaksi belum dikunci pada menu <strong>Tutup Buku Akhir Tahun</strong>.
                        </p>
                    </div>
                </div>
            </section>

            <!-- Empty State Pencarian -->
            <div id="manualEmptyState" class="hidden bg-white p-10 rounded-2xl border border-slate-200 text-center space-y-2">
                <i class="fa-solid fa-book-bookmark text-3xl text-slate-300"></i>
                <p class="text-sm font-extrabold text-slate-800">Panduan menu tidak ditemukan</p>
                <p class="text-xs text-slate-500">Coba gunakan kata kunci pencarian lain atau pilih kategori "Semua Menu".</p>
            </div>
        </div>
    </div>
</div>

<!-- Modal Lightbox Perbesar Gambar Ilustrasi Menu -->
<div id="manualImageLightbox" onclick="closeManualImageModal(event)" class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm z-50 hidden items-center justify-center p-4 no-print">
    <div class="bg-white rounded-2xl max-w-5xl w-full overflow-hidden shadow-2xl border border-slate-700" onclick="event.stopPropagation()">
        <div class="px-5 py-3.5 bg-slate-900 text-white flex items-center justify-between">
            <div class="flex items-center space-x-2">
                <i class="fa-solid fa-image text-amber-400"></i>
                <h3 id="manualLightboxTitle" class="text-xs md:text-sm font-extrabold tracking-tight">Pratinjau Gambar Ilustrasi Menu</h3>
            </div>
            <button type="button" onclick="closeManualImageModal()" class="w-8 h-8 rounded-lg bg-slate-800 hover:bg-rose-600 text-slate-300 hover:text-white flex items-center justify-center transition">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <div class="p-4 md:p-6 bg-slate-100 flex items-center justify-center">
            <img id="manualLightboxImg" src="" alt="Preview Ilustrasi Menu" class="w-full h-auto max-h-[78vh] object-contain rounded-xl shadow-md bg-white">
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    let currentRoleFilter = 'all';
    let illustrationsVisible = true;

    function openManualImageModal(imgSrc, titleText) {
        const modal = document.getElementById('manualImageLightbox');
        const img = document.getElementById('manualLightboxImg');
        const title = document.getElementById('manualLightboxTitle');
        if (modal && img && title) {
            img.src = imgSrc;
            title.textContent = titleText;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
    }

    function closeManualImageModal() {
        const modal = document.getElementById('manualImageLightbox');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    }

    function toggleAllIllustrations() {
        illustrationsVisible = !illustrationsVisible;
        const boxes = document.querySelectorAll('.manual-illustration-box');
        boxes.forEach(box => {
            box.classList.toggle('hidden', !illustrationsVisible);
        });
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeManualImageModal();
        }
    });

    function filterByRole(roleKey) {
        currentRoleFilter = roleKey;
        const buttons = document.querySelectorAll('.role-filter-btn');
        buttons.forEach(btn => {
            if (btn.getAttribute('data-role-btn') === roleKey) {
                btn.className = 'role-filter-btn px-3 py-2 rounded-xl text-xs font-extrabold bg-slate-900 text-white transition shrink-0';
            } else {
                btn.className = 'role-filter-btn px-3 py-2 rounded-xl text-xs font-bold bg-slate-100 text-slate-600 hover:bg-slate-200 transition shrink-0';
            }
        });
        filterManualSections();
    }

    function clearManualSearch() {
        const input = document.getElementById('manualSearchInput');
        if (input) {
            input.value = '';
            filterManualSections();
            input.focus();
        }
    }

    function filterManualSections() {
        const input = document.getElementById('manualSearchInput');
        const clearBtn = document.getElementById('clearSearchBtn');
        const query = (input ? input.value : '').trim().toLowerCase();

        if (clearBtn) {
            clearBtn.classList.toggle('hidden', query.length === 0);
        }

        const sections = document.querySelectorAll('.manual-section');
        let visibleCount = 0;

        sections.forEach(section => {
            const rolesAttr = (section.getAttribute('data-roles') || 'all').toLowerCase();
            const textContent = (section.innerText || '').toLowerCase();

            const matchesRole = currentRoleFilter === 'all' || rolesAttr.includes(currentRoleFilter);
            const matchesQuery = query === '' || textContent.includes(query);

            if (matchesRole && matchesQuery) {
                section.classList.remove('hidden');
                visibleCount++;
            } else {
                section.classList.add('hidden');
            }
        });

        const emptyState = document.getElementById('manualEmptyState');
        if (emptyState) {
            emptyState.classList.toggle('hidden', visibleCount > 0);
        }
    }
</script>
@endpush
