@extends('layouts.app')

@section('title', 'Riwayat Aktivitas')

@section('content')
@php
    $nowWib = now()->timezone('Asia/Jakarta');
    $totalLog = $logCounts['total'] ?? $logs->count();
    $logKasir = $logCounts['kasir'] ?? $logs->where('role_user', 'kasir')->count();
    $logAdmin = $logCounts['admin'] ?? $logs->where('role_user', 'admin')->count();
    $logLainnya = $logCounts['lainnya'] ?? $logs->whereIn('role_user', ['mentor', 'owner'])->count();
    $displayedCount = $logs->count();
@endphp

<style>
    @media print {
        html, body {
            background: #ffffff !important;
            color: #0f172a !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        .no-print {
            display: none !important;
        }
        .print-card {
            border-color: #cbd5e1 !important;
            box-shadow: none !important;
            background: #ffffff !important;
            color: #0f172a !important;
        }
        .print-card .overflow-x-auto {
            overflow: visible !important;
        }
        .print-card table {
            font-size: 11px !important;
        }
        .print-card .dark\:text-white,
        .print-card .dark\:text-slate-200,
        .print-card .dark\:text-slate-300 {
            color: #0f172a !important;
        }
        .print-card .dark\:text-slate-400 {
            color: #475569 !important;
        }
        .print-card .dark\:bg-slate-900\/60,
        .print-card .dark\:bg-slate-900\/40,
        .print-card .dark\:bg-slate-800 {
            background-color: #f1f5f9 !important;
        }
        .print-card [class*="dark:border-"],
        .print-card [class*="dark:divide-"] {
            border-color: #e2e8f0 !important;
        }
        .print-card .dark\:text-emerald-400, .print-card .dark\:text-emerald-300 { color: #059669 !important; }
        .print-card .dark\:text-blue-400, .print-card .dark\:text-blue-300 { color: #2563eb !important; }
        .print-card .dark\:text-amber-400, .print-card .dark\:text-amber-300 { color: #d97706 !important; }
        .print-card .dark\:text-violet-300 { color: #6d28d9 !important; }
    }
</style>

<!-- Kop Cetak Khusus Mode Print / PDF -->
<div class="hidden print:block mb-5 pb-4 border-b-2 border-slate-800">
    <div class="flex items-start justify-between">
        <div>
            <div class="text-lg font-bold tracking-tight text-slate-900">CMS.ID — Course Management System</div>
            <div class="text-sm font-semibold text-slate-700">Riwayat Aktivitas Operasional (Audit Trail)</div>
        </div>
        <div class="text-right text-[11px] text-slate-600">
            <div>Dicetak: {{ $nowWib->format('d M Y, H:i') }} WIB</div>
            <div>Filter Role: {{ $roleFilter ? strtoupper($roleFilter) : 'SEMUA' }}</div>
        </div>
    </div>
</div>

<div x-data="{ searchLog: '' }">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6 no-print">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Riwayat Aktivitas Operasional</h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                Catatan seluruh aktivitas transaksi kasir, presensi mentor, dan pengelolaan data akademik.
                @if($roleFilter)
                    <span class="font-semibold text-blue-600 dark:text-blue-400">• Filter aktif: {{ strtoupper($roleFilter) }}</span>
                @endif
            </p>
        </div>
        <button type="button" onclick="window.print()"
                class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-white dark:bg-[#0F172A] hover:bg-slate-50 dark:hover:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs font-semibold text-slate-700 dark:text-slate-200 transition self-start cursor-pointer">
            <i data-lucide="printer" class="w-3.5 h-3.5"></i>
            <span>Cetak Riwayat</span>
        </button>
    </div>

    <!-- Unified Metric Strip (Total Global) -->
    <div class="print-card bg-white dark:bg-[#0F172A] rounded-xl border border-slate-200/90 dark:border-slate-800 grid grid-cols-2 sm:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-slate-200/90 dark:divide-slate-800 mb-6 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
        <div class="p-4 sm:p-5">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Catatan</div>
            <div class="text-xl font-bold text-slate-900 dark:text-white mt-1 tabular-nums">{{ $totalLog }} <span class="text-xs font-normal text-slate-400">Aktivitas</span></div>
        </div>
        <div class="p-4 sm:p-5">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Transaksi Kasir</div>
            <div class="text-xl font-bold text-emerald-600 dark:text-emerald-400 mt-1 tabular-nums">{{ $logKasir }} <span class="text-xs font-normal text-slate-400">Catatan</span></div>
        </div>
        <div class="p-4 sm:p-5">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Data Master (Admin)</div>
            <div class="text-xl font-bold text-blue-600 dark:text-blue-400 mt-1 tabular-nums">{{ $logAdmin }} <span class="text-xs font-normal text-slate-400">Catatan</span></div>
        </div>
        <div class="p-4 sm:p-5">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Mentor &amp; Owner</div>
            <div class="text-xl font-bold text-amber-600 dark:text-amber-400 mt-1 tabular-nums">{{ $logLainnya }} <span class="text-xs font-normal text-slate-400">Catatan</span></div>
        </div>
    </div>

    <!-- Log Table Card -->
    <div class="print-card bg-white dark:bg-[#0F172A] rounded-xl border border-slate-200/90 dark:border-slate-800 overflow-hidden shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
        <div class="p-4 sm:p-5 border-b border-slate-200/80 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3 no-print">
            <div class="relative flex-1 max-w-sm">
                <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                <input type="text" x-model="searchLog" placeholder="Cari petugas, nomor nota, atau aktivitas..."
                       class="w-full pl-8 pr-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-xs text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-600">
            </div>

            <div class="inline-flex flex-wrap rounded-lg bg-slate-100 dark:bg-slate-800 p-0.5 text-xs font-medium self-start sm:self-auto">
                <a href="{{ route('owner.logs') }}"
                   class="px-3 py-1 rounded-md transition {{ !$roleFilter ? 'bg-white dark:bg-slate-900 text-slate-900 dark:text-white shadow-2xs font-semibold' : 'text-slate-500 dark:text-slate-400' }}">Semua</a>
                <a href="{{ route('owner.logs', ['role' => 'admin']) }}"
                   class="px-3 py-1 rounded-md transition {{ $roleFilter === 'admin' ? 'bg-white dark:bg-slate-900 text-blue-700 dark:text-blue-400 shadow-2xs font-semibold' : 'text-slate-500 dark:text-slate-400' }}">Admin</a>
                <a href="{{ route('owner.logs', ['role' => 'kasir']) }}"
                   class="px-3 py-1 rounded-md transition {{ $roleFilter === 'kasir' ? 'bg-white dark:bg-slate-900 text-emerald-700 dark:text-emerald-400 shadow-2xs font-semibold' : 'text-slate-500 dark:text-slate-400' }}">Kasir</a>
                <a href="{{ route('owner.logs', ['role' => 'mentor']) }}"
                   class="px-3 py-1 rounded-md transition {{ $roleFilter === 'mentor' ? 'bg-white dark:bg-slate-900 text-amber-700 dark:text-amber-400 shadow-2xs font-semibold' : 'text-slate-500 dark:text-slate-400' }}">Mentor</a>
                <a href="{{ route('owner.logs', ['role' => 'owner']) }}"
                   class="px-3 py-1 rounded-md transition {{ $roleFilter === 'owner' ? 'bg-white dark:bg-slate-900 text-violet-700 dark:text-violet-400 shadow-2xs font-semibold' : 'text-slate-500 dark:text-slate-400' }}">Owner</a>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50/90 dark:bg-slate-900/60 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 border-b border-slate-200/80 dark:border-slate-800">
                    <tr>
                        <th class="px-5 py-3">Waktu (WIB)</th>
                        <th class="px-5 py-3">Petugas</th>
                        <th class="px-5 py-3">Divisi</th>
                        <th class="px-5 py-3">Keterangan Aktivitas</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                    @forelse($logs as $l)
                        @php
                            $namaUser = $l->user->nama_lengkap ?? 'Sistem';
                            $inisial = collect(explode(' ', $namaUser))->filter()->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1, 'UTF-8'), 'UTF-8'))->take(2)->join('');
                            $waktu = \Carbon\Carbon::parse($l->created_at)->timezone('Asia/Jakarta');
                            $badgeClass = match ($l->role_user) {
                                'kasir'  => 'bg-emerald-50 dark:bg-emerald-950/80 text-emerald-700 dark:text-emerald-300 border-emerald-200/70 dark:border-emerald-800',
                                'admin'  => 'bg-blue-50 dark:bg-blue-950/80 text-blue-700 dark:text-blue-300 border-blue-200/70 dark:border-blue-800',
                                'mentor' => 'bg-amber-50 dark:bg-amber-950/80 text-amber-700 dark:text-amber-300 border-amber-200/70 dark:border-amber-800',
                                'owner'  => 'bg-violet-50 dark:bg-violet-950/80 text-violet-700 dark:text-violet-300 border-violet-200/70 dark:border-violet-800',
                                default  => 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-700',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition-colors"
                            data-search="{{ mb_strtolower($namaUser . ' ' . $l->role_user . ' ' . $l->aktivitas, 'UTF-8') }}"
                            x-show="!searchLog.trim() || $el.dataset.search.includes(searchLog.trim().toLowerCase())">
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <div class="font-mono text-xs font-semibold text-slate-800 dark:text-slate-200">{{ $waktu->format('d M Y, H:i:s') }}</div>
                                <div class="text-[11px] text-slate-400 mt-0.5">{{ $waktu->diffForHumans() }}</div>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-7 h-7 rounded-full bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-bold text-[11px] flex items-center justify-center shrink-0">
                                        {{ $inisial }}
                                    </div>
                                    <span class="font-semibold text-slate-900 dark:text-white text-xs">{{ $namaUser }}</span>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md border text-[11px] font-bold uppercase {{ $badgeClass }}">
                                    {{ $l->role_user }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-slate-700 dark:text-slate-300 leading-relaxed">
                                {{ $l->aktivitas }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-10 text-center text-xs text-slate-400">Belum ada riwayat aktivitas tercatat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-5 py-3 bg-slate-50/70 dark:bg-slate-900/40 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between text-xs text-slate-500 dark:text-slate-400">
            <span>Audit Trail Internal • CMS.ID</span>
            <span class="font-medium">{{ $displayedCount }} catatan ditampilkan</span>
        </div>
    </div>
</div>
@endsection