@extends('layouts.app')

@section('title', 'Riwayat Aktivitas')

@section('content')
@php
    $totalLog = $logs->count();
    $logKasir = $logs->where('role_user', 'kasir')->count();
    $logAdmin = $logs->where('role_user', 'admin')->count();
@endphp

<div x-data="{ searchLog: '' }">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Riwayat Aktivitas Operasional</h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">Catatan seluruh aktivitas transaksi kasir dan pengelolaan data akademik.</p>
        </div>
        <button onclick="window.print()"
                class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-white dark:bg-[#0F172A] hover:bg-slate-50 border border-slate-200 dark:border-slate-700 text-xs font-semibold text-slate-700 dark:text-slate-200 transition no-print self-start">
            <i data-lucide="printer" class="w-3.5 h-3.5"></i>
            <span>Cetak Riwayat</span>
        </button>
    </div>

    <!-- Unified Metric Strip -->
    <div class="bg-white dark:bg-[#0F172A] rounded-xl border border-slate-200/90 dark:border-slate-800 grid grid-cols-1 sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-slate-200/90 dark:divide-slate-800 mb-6 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
        <div class="p-4 sm:p-5">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Catatan</div>
            <div class="text-xl font-bold text-slate-900 dark:text-white mt-1 tabular-nums">{{ $totalLog }} <span class="text-xs font-normal text-slate-400">Aktivitas</span></div>
        </div>
        <div class="p-4 sm:p-5">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Transaksi Kasir</div>
            <div class="text-xl font-bold text-emerald-600 dark:text-emerald-400 mt-1 tabular-nums">{{ $logKasir }} <span class="text-xs font-normal text-slate-400">Catatan</span></div>
        </div>
        <div class="p-4 sm:p-5">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Perubahan Data Master</div>
            <div class="text-xl font-bold text-blue-600 dark:text-blue-400 mt-1 tabular-nums">{{ $logAdmin }} <span class="text-xs font-normal text-slate-400">Catatan</span></div>
        </div>
    </div>

    <!-- Log Table Card -->
    <div class="bg-white dark:bg-[#0F172A] rounded-xl border border-slate-200/90 dark:border-slate-800 overflow-hidden shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
        <div class="p-4 sm:p-5 border-b border-slate-200/80 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="relative flex-1 max-w-sm">
                <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                <input type="text" x-model="searchLog" placeholder="Cari petugas, nomor nota, atau aktivitas..."
                       class="w-full pl-8 pr-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-xs focus:outline-none focus:ring-2 focus:ring-blue-600">
            </div>

            <div class="inline-flex rounded-lg bg-slate-100 dark:bg-slate-800 p-0.5 text-xs font-medium self-start sm:self-auto">
                <a href="{{ route('owner.logs') }}"
                   class="px-3 py-1 rounded-md transition {{ !$roleFilter ? 'bg-white dark:bg-slate-900 text-slate-900 dark:text-white shadow-2xs font-semibold' : 'text-slate-500 dark:text-slate-400' }}">Semua</a>
                <a href="{{ route('owner.logs', ['role' => 'admin']) }}"
                   class="px-3 py-1 rounded-md transition {{ $roleFilter === 'admin' ? 'bg-white dark:bg-slate-900 text-blue-700 dark:text-blue-400 shadow-2xs font-semibold' : 'text-slate-500 dark:text-slate-400' }}">Admin</a>
                <a href="{{ route('owner.logs', ['role' => 'kasir']) }}"
                   class="px-3 py-1 rounded-md transition {{ $roleFilter === 'kasir' ? 'bg-white dark:bg-slate-900 text-emerald-700 dark:text-emerald-400 shadow-2xs font-semibold' : 'text-slate-500 dark:text-slate-400' }}">Kasir</a>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50/90 dark:bg-slate-900/60 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 border-b border-slate-200/80 dark:border-slate-800">
                    <tr>
                        <th class="px-5 py-3">Waktu</th>
                        <th class="px-5 py-3">Petugas</th>
                        <th class="px-5 py-3">Divisi</th>
                        <th class="px-5 py-3">Keterangan Aktivitas</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                    @forelse($logs as $l)
                        @php
                            $namaUser = $l->user->nama_lengkap ?? 'Sistem';
                            $inisial = collect(explode(' ', $namaUser))->map(fn($w) => strtoupper(substr($w, 0, 1)))->take(2)->join('');
                            $waktu = \Carbon\Carbon::parse($l->created_at);
                            $badgeClass = match($l->role_user) {
                                'kasir' => 'bg-emerald-50 dark:bg-emerald-950/80 text-emerald-700 dark:text-emerald-300 border-emerald-200/70 dark:border-emerald-800',
                                'admin' => 'bg-blue-50 dark:bg-blue-950/80 text-blue-700 dark:text-blue-300 border-blue-200/70 dark:border-blue-800',
                                default => 'bg-slate-100 text-slate-700 border-slate-200',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition-colors"
                            x-show="'{{ strtolower($namaUser . ' ' . $l->role_user . ' ' . $l->aktivitas) }}'.includes(searchLog.toLowerCase())">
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

        <div class="px-5 py-3 bg-slate-50/70 dark:bg-slate-900/40 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between text-xs text-slate-500">
            <span>Audit Trail Internal • CMS.ID</span>
            <span class="font-medium">{{ $totalLog }} catatan ditampilkan</span>
        </div>
    </div>
</div>
@endsection