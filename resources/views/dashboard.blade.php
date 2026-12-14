@extends('layouts.app')

@section('title', 'Dashboard & Kuota Kelas')

@section('content')
@php
    $totalKapasitas = $classes->sum('kapasitas_maks');
    $okupansi = $totalKapasitas > 0 ? round(($totalPeserta / $totalKapasitas) * 100) : 0;
@endphp

<div x-data="{ search: '', filterStatus: 'all' }">
    <!-- Clean Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Ringkasan Operasional</h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">Pantau jadwal kelas tatap muka, ketersediaan kursi, dan total pemasukan.</p>
        </div>
        @if(in_array(auth()->user()->role, ['kasir', 'admin']))
            <a href="{{ route('kasir.transaksi') }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-semibold transition shrink-0 self-start sm:self-auto">
                <i data-lucide="plus" class="w-4 h-4"></i>
                <span>Daftarkan Peserta</span>
            </a>
        @endif
    </div>

    <!-- Unified Stripe-Style Metric Strip -->
    <div class="bg-white dark:bg-[#0F172A] rounded-xl border border-slate-200/90 dark:border-slate-800 grid grid-cols-1 md:grid-cols-3 divide-y md:divide-y-0 md:divide-x divide-slate-200/90 dark:divide-slate-800 mb-6 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
        <div class="p-5">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Jadwal Kelas Aktif</div>
            <div class="mt-2 flex items-baseline justify-between">
                <div class="text-2xl font-bold text-slate-900 dark:text-white tabular-nums">{{ $totalKelas }} <span class="text-xs font-normal text-slate-400">Kelas</span></div>
                <span class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ $totalKapasitas }} total kursi</span>
            </div>
        </div>

        <div class="p-5">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Peserta Terdaftar</div>
            <div class="mt-2 flex items-baseline justify-between">
                <div class="text-2xl font-bold text-slate-900 dark:text-white tabular-nums">{{ $totalPeserta }} <span class="text-xs font-normal text-slate-400">Peserta</span></div>
                <span class="text-xs font-semibold text-blue-600 dark:text-blue-400 tabular-nums">Okupansi {{ $okupansi }}%</span>
            </div>
        </div>

        <div class="p-5">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Pemasukan Tunai</div>
            <div class="mt-2 flex items-baseline justify-between">
                <div class="font-mono text-xl sm:text-2xl font-bold text-emerald-600 dark:text-emerald-400 tabular-nums">Rp {{ number_format($totalPemasukan, 0, ',', '.') }}</div>
                <span class="text-xs font-medium text-emerald-600 dark:text-emerald-400">Terverifikasi</span>
            </div>
        </div>
    </div>

    <!-- Occupancy Chart -->
    <div class="bg-white dark:bg-[#0F172A] p-6 rounded-xl border border-slate-200/90 dark:border-slate-800 mb-6 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h2 class="font-bold text-slate-900 dark:text-white text-sm sm:text-base">Keterisian Kursi per Kelas</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Perbandingan jumlah peserta terdaftar dengan sisa kuota ruangan</p>
            </div>
        </div>
        <div class="h-56">
            <canvas id="classOccupancyChart"></canvas>
        </div>
    </div>

    <!-- Class Schedule & Quota Table -->
    <div class="bg-white dark:bg-[#0F172A] rounded-xl border border-slate-200/90 dark:border-slate-800 overflow-hidden shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
        <div class="p-5 border-b border-slate-200/80 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h2 class="font-bold text-slate-900 dark:text-white text-sm sm:text-base">Jadwal Kelas & Ketersediaan Kuota</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Daftar seluruh batch kelas yang dibuka beserta status kapasitasnya</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <div class="relative">
                    <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                    <input type="text" x-model="search" placeholder="Cari kelas atau mentor..."
                           class="pl-8 pr-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-xs focus:outline-none focus:ring-2 focus:ring-blue-600">
                </div>
                <div class="inline-flex rounded-lg bg-slate-100 dark:bg-slate-800 p-0.5 text-xs font-medium">
                    <button type="button" @click="filterStatus = 'all'"
                            :class="filterStatus === 'all' ? 'bg-white dark:bg-slate-900 text-slate-900 dark:text-white shadow-2xs font-semibold' : 'text-slate-500 dark:text-slate-400'"
                            class="px-2.5 py-1 rounded-md transition">Semua</button>
                    <button type="button" @click="filterStatus = 'open'"
                            :class="filterStatus === 'open' ? 'bg-white dark:bg-slate-900 text-emerald-700 dark:text-emerald-400 shadow-2xs font-semibold' : 'text-slate-500 dark:text-slate-400'"
                            class="px-2.5 py-1 rounded-md transition">Tersedia</button>
                    <button type="button" @click="filterStatus = 'full'"
                            :class="filterStatus === 'full' ? 'bg-white dark:bg-slate-900 text-rose-700 dark:text-rose-400 shadow-2xs font-semibold' : 'text-slate-500 dark:text-slate-400'"
                            class="px-2.5 py-1 rounded-md transition">Penuh</button>
                </div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50/90 dark:bg-slate-900/60 text-slate-500 dark:text-slate-400 text-[11px] font-semibold uppercase tracking-wider border-b border-slate-200/80 dark:border-slate-800">
                    <tr>
                        <th class="px-5 py-3">Kelas & Program</th>
                        <th class="px-5 py-3">Mentor</th>
                        <th class="px-5 py-3">Jadwal & Ruang</th>
                        <th class="px-5 py-3 whitespace-nowrap">Biaya</th>
                        <th class="px-5 py-3 w-44">Kapasitas</th>
                        <th class="px-5 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                    @foreach($classes as $cls)
                        @php
                            $pct = $cls->kapasitas_maks > 0 ? round(($cls->terisi / $cls->kapasitas_maks) * 100) : 0;
                            $barColor = $cls->sisa_kuota <= 0 ? 'bg-rose-500' : ($pct >= 75 ? 'bg-amber-500' : 'bg-blue-600');
                            $state = $cls->sisa_kuota > 0 ? 'open' : 'full';
                        @endphp
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition-colors"
                            x-show="(filterStatus === 'all' || filterStatus === '{{ $state }}') &&
                                    ('{{ strtolower($cls->nama_kelas . ' ' . $cls->nama_kursus . ' ' . $cls->nama_mentor) }}'.includes(search.toLowerCase()))">
                            <td class="px-5 py-3.5">
                                <div class="font-semibold text-slate-900 dark:text-white">{{ $cls->nama_kelas }}</div>
                                <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ $cls->nama_kursus }} • {{ $cls->durasi_pertemuan }} Pertemuan</div>
                            </td>
                            <td class="px-5 py-3.5 text-xs font-medium text-slate-700 dark:text-slate-300">{{ $cls->nama_mentor }}</td>
                            <td class="px-5 py-3.5 text-xs">
                                <div class="font-medium text-slate-800 dark:text-slate-200">{{ $cls->jadwal_hari_jam }}</div>
                                <div class="text-slate-400 mt-0.5">{{ $cls->ruangan }}</div>
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs font-semibold text-slate-800 dark:text-slate-200 tabular-nums whitespace-nowrap">
                                Rp {{ number_format($cls->biaya_kursus, 0, ',', '.') }}
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="flex justify-between text-xs mb-1.5 tabular-nums">
                                    <span class="font-semibold text-slate-800 dark:text-slate-200">{{ $cls->terisi }}/{{ $cls->kapasitas_maks }}</span>
                                    <span class="text-slate-400">Sisa {{ $cls->sisa_kuota }}</span>
                                </div>
                                <div class="w-full h-1.5 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden">
                                    <div class="{{ $barColor }} h-full rounded-full" style="width: {{ min($pct, 100) }}%"></div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                @if($cls->sisa_kuota > 0)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 dark:bg-emerald-950/80 text-emerald-700 dark:text-emerald-300 border border-emerald-200/70 dark:border-emerald-800">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Tersedia
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-50 dark:bg-rose-950/80 text-rose-700 dark:text-rose-300 border border-rose-200/70 dark:border-rose-800">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> Penuh
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const classes = @json($classes);
        const ctx = document.getElementById('classOccupancyChart');
        if (ctx) {
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: classes.map(c => c.nama_kelas),
                    datasets: [
                        {
                            label: 'Peserta Terisi',
                            data: classes.map(c => Number(c.terisi)),
                            backgroundColor: '#2563eb',
                            borderRadius: 5,
                            barThickness: 26,
                        },
                        {
                            label: 'Sisa Kuota',
                            data: classes.map(c => Math.max(0, Number(c.sisa_kuota))),
                            backgroundColor: '#cbd5e1',
                            borderRadius: 5,
                            barThickness: 26,
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } }
                    },
                    scales: {
                        x: { stacked: true, grid: { display: false } },
                        y: { stacked: true, beginAtZero: true, ticks: { precision: 0 } }
                    }
                }
            });
        }
    });
</script>
@endpush