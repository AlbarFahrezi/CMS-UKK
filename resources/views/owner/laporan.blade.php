@extends('layouts.app')

@section('title', 'Laporan Keuangan')

@section('content')
@php
    $nowWib = now()->timezone('Asia/Jakarta');
    $exportParams = array_filter([
        'start_date' => $startDate,
        'end_date'   => $endDate,
        'status'     => $statusFilter,
    ], fn ($v) => $v !== null && $v !== '');
    $periodeLabel = match (true) {
        $startDate && $endDate => \Carbon\Carbon::parse($startDate)->format('d M Y') . ' – ' . \Carbon\Carbon::parse($endDate)->format('d M Y'),
        (bool) $startDate      => 'Sejak ' . \Carbon\Carbon::parse($startDate)->format('d M Y'),
        (bool) $endDate        => 'Sampai ' . \Carbon\Carbon::parse($endDate)->format('d M Y'),
        default                => 'Seluruh Periode',
    };
    $statusFilterLabel = match ($statusFilter) {
        'semua' => 'Semua Transaksi (Termasuk Batal)',
        'batal' => 'Khusus Transaksi Dibatalkan',
        default => 'Transaksi Valid Saja (Tanpa Batal)',
    };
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
            break-inside: avoid;
        }
        .print-card .overflow-x-auto {
            overflow: visible !important;
        }
        .print-card table {
            font-size: 11px !important;
        }
        /* Cegah teks jadi putih saat cetak dari Mode Gelap */
        .print-card .dark\:text-white,
        .print-card .dark\:text-slate-200,
        .print-card .dark\:text-slate-300 {
            color: #0f172a !important;
        }
        .print-card .dark\:text-slate-400 {
            color: #475569 !important;
        }
        .print-card .dark\:bg-slate-900\/60,
        .print-card .dark\:bg-slate-900\/70,
        .print-card .dark\:bg-slate-800 {
            background-color: #f1f5f9 !important;
        }
        .print-card [class*="dark:border-"],
        .print-card [class*="dark:divide-"] {
            border-color: #e2e8f0 !important;
        }
        .print-card .dark\:text-emerald-400 { color: #059669 !important; }
        .print-card .dark\:text-blue-400 { color: #2563eb !important; }
        .print-card .dark\:text-blue-300 { color: #1d4ed8 !important; }
        .print-card .dark\:text-rose-400 { color: #e11d48 !important; }
    }
</style>

<!-- Kop Laporan Khusus Mode Cetak / PDF -->
<div class="hidden print:block mb-5 pb-4 border-b-2 border-slate-800">
    <div class="flex items-start justify-between">
        <div>
            <div class="text-lg font-bold tracking-tight text-slate-900">CMS.ID — Course Management System</div>
            <div class="text-sm font-semibold text-slate-700">Laporan Transaksi &amp; Keuangan</div>
        </div>
        <div class="text-right text-[11px] text-slate-600">
            <div>Dicetak: {{ $nowWib->format('d M Y, H:i') }} WIB</div>
            <div>Periode: {{ $periodeLabel }}</div>
            <div>Filter: {{ $statusFilterLabel }}</div>
        </div>
    </div>
</div>

<!-- Header Halaman (Disembunyikan saat Print karena digantikan Kop Laporan) -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6 no-print">
    <div>
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Laporan Transaksi &amp; Keuangan</h1>
        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
            Rekapitulasi pendapatan kursus bersih — transaksi berstatus <span class="font-semibold text-rose-600 dark:text-rose-400">batal</span> otomatis dikecualikan dari total pemasukan.
        </p>
    </div>
    <div class="flex flex-wrap items-center gap-2 self-start sm:self-auto">
        <a href="{{ route('owner.laporan.export', $exportParams) }}"
           class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition-colors">
            <i data-lucide="download" class="w-3.5 h-3.5"></i>
            <span>Export CSV</span>
        </a>
        <button type="button" onclick="window.print()"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-slate-900 dark:bg-slate-800 hover:bg-blue-600 text-white text-xs font-semibold transition-colors cursor-pointer">
            <i data-lucide="printer" class="w-3.5 h-3.5"></i>
            <span>Cetak / PDF</span>
        </button>
    </div>
</div>

<!-- Unified Metric Strip -->
<div class="print-card bg-white dark:bg-[#0F172A] rounded-xl border border-slate-200/90 dark:border-slate-800 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-slate-200/90 dark:divide-slate-800 mb-6 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
    <div class="p-4 sm:p-5">
        <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Pemasukan Valid</div>
        <div class="text-xl font-bold font-mono text-emerald-600 dark:text-emerald-400 mt-1 tabular-nums">
            Rp {{ number_format($totalPemasukan, 0, ',', '.') }}
        </div>
        <div class="text-[11px] text-slate-400 mt-0.5">{{ $periodeLabel }}</div>
    </div>
    <div class="p-4 sm:p-5">
        <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Transaksi Valid</div>
        <div class="text-xl font-bold text-slate-900 dark:text-white mt-1 tabular-nums">
            {{ $jumlahValid }} <span class="text-xs font-normal text-slate-400">Nota</span>
        </div>
        <div class="text-[11px] text-slate-400 mt-0.5">Berstatus aktif &amp; selesai</div>
    </div>
    <div class="p-4 sm:p-5">
        <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Rata-rata per Nota</div>
        <div class="text-xl font-bold font-mono text-blue-600 dark:text-blue-400 mt-1 tabular-nums">
            Rp {{ number_format($rataRataTransaksi, 0, ',', '.') }}
        </div>
        <div class="text-[11px] text-slate-400 mt-0.5">Dari transaksi valid</div>
    </div>
    <div class="p-4 sm:p-5">
        <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Transaksi Dibatalkan</div>
        <div class="text-xl font-bold text-rose-600 dark:text-rose-400 mt-1 tabular-nums">
            {{ $jumlahBatal }} <span class="text-xs font-normal text-slate-400">Nota</span>
        </div>
        <div class="text-[11px] font-mono text-slate-400 mt-0.5">
            Rp {{ number_format($totalBatal, 0, ',', '.') }} (tidak dihitung)
        </div>
    </div>
</div>

<!-- Form Filter Periode & Status (Auto-Filter / Real-time saat diubah) -->
<form method="GET" action="{{ route('owner.laporan') }}"
      x-data="{
          autoSubmit(form) {
              const s = form.start_date.value;
              const e = form.end_date.value;
              // Tunggu jika tanggal awal > tanggal akhir agar tidak me-reset form
              if (s && e && s > e) return;
              form.submit();
          }
      }"
      class="bg-white dark:bg-[#0F172A] p-4 rounded-xl border border-slate-200/90 dark:border-slate-800 mb-6 flex flex-wrap items-end gap-3.5 no-print shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
    <div>
        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">Dari Tanggal</label>
        <input type="date" name="start_date" value="{{ $startDate }}"
               @change="autoSubmit($el.form)"
               class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-xs text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-600">
    </div>
    <div>
        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">Sampai Tanggal</label>
        <input type="date" name="end_date" value="{{ $endDate }}"
               @change="autoSubmit($el.form)"
               class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-xs text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-600">
    </div>
    <div>
        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">Status Transaksi</label>
        <select name="status"
                @change="autoSubmit($el.form)"
                class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-xs text-slate-900 dark:text-white font-medium focus:outline-none focus:ring-2 focus:ring-blue-600">
            <option value="valid" {{ $statusFilter === 'valid' ? 'selected' : '' }}>Valid Saja (Tanpa Batal)</option>
            <option value="semua" {{ $statusFilter === 'semua' ? 'selected' : '' }}>Semua (Termasuk Batal)</option>
            <option value="batal" {{ $statusFilter === 'batal' ? 'selected' : '' }}>Khusus Dibatalkan</option>
        </select>
    </div>
    <div class="flex items-center gap-2">
        <a href="{{ route('owner.laporan') }}"
           class="px-3.5 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800 text-xs font-semibold text-slate-600 dark:text-slate-300 transition-colors">
            Reset
        </a>
        <span class="text-[11px] text-slate-400 hidden sm:inline">• Otomatis memfilter saat diubah</span>
    </div>
</form>

<!-- Grafik & Rekap Pendapatan per Program Kursus -->
<div x-data="{ chartMode: 'nominal' }"
     class="print-card bg-white dark:bg-[#0F172A] rounded-xl border border-slate-200/90 dark:border-slate-800 p-5 mb-6 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <div>
            <h2 class="font-bold text-slate-900 dark:text-white text-sm">Performa per Program Kursus</h2>
            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                Dihitung dari {{ $jumlahValid }} transaksi valid pada {{ strtolower($periodeLabel) }}.
            </p>
        </div>
        <div class="inline-flex rounded-lg bg-slate-100 dark:bg-slate-800 p-0.5 text-xs font-medium no-print">
            <button type="button" @click="chartMode = 'nominal'"
                    :class="chartMode === 'nominal' ? 'bg-white dark:bg-slate-900 text-blue-700 dark:text-blue-400 shadow-2xs font-semibold' : 'text-slate-500 dark:text-slate-400'"
                    class="px-3 py-1 rounded-md transition cursor-pointer">
                Pendapatan (Rp)
            </button>
            <button type="button" @click="chartMode = 'jumlah'"
                    :class="chartMode === 'jumlah' ? 'bg-white dark:bg-slate-900 text-emerald-700 dark:text-emerald-400 shadow-2xs font-semibold' : 'text-slate-500 dark:text-slate-400'"
                    class="px-3 py-1 rounded-md transition cursor-pointer">
                Jumlah Nota
            </button>
        </div>
    </div>

    @if(count($programStats) > 0)
        <div class="space-y-3.5">
            @foreach($programStats as $ps)
                <div class="space-y-1.5">
                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                        <span class="font-semibold text-slate-800 dark:text-slate-200">{{ $ps['nama_kursus'] }}</span>
                        <div class="flex items-center gap-2.5 tabular-nums">
                            <span class="text-[11px] text-slate-500 dark:text-slate-400">{{ $ps['jumlah'] }} nota</span>
                            <span class="font-mono font-bold text-slate-900 dark:text-white">
                                Rp {{ number_format($ps['total'], 0, ',', '.') }}
                            </span>
                            <span class="px-1.5 py-0.5 rounded bg-blue-500/12 text-blue-700 dark:text-blue-300 font-mono text-[10px] font-bold">
                                {{ number_format($ps['persen'], 1, ',', '.') }}%
                            </span>
                        </div>
                    </div>
                    <div class="w-full h-2.5 rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                        <div x-show="chartMode === 'nominal'"
                             class="h-full rounded-full bg-blue-600 dark:bg-blue-500 transition-all duration-300"
                             style="width: {{ $ps['bar_total'] }}%"></div>
                        <div x-show="chartMode === 'jumlah'" x-cloak
                             class="h-full rounded-full bg-emerald-600 dark:bg-emerald-500 transition-all duration-300"
                             style="width: {{ $ps['bar_jumlah'] }}%"></div>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="py-6 text-center text-xs text-slate-400">
            Belum ada transaksi valid untuk ditampilkan dalam grafik pada periode ini.
        </div>
    @endif
</div>

<!-- Tabel Rekap Transaksi -->
<div class="print-card bg-white dark:bg-[#0F172A] rounded-xl border border-slate-200/90 dark:border-slate-800 overflow-hidden shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
    <div class="px-5 py-4 border-b border-slate-200/80 dark:border-slate-800 flex flex-wrap justify-between items-center gap-2">
        <div>
            <span class="font-bold text-slate-900 dark:text-white text-sm">
                Rekap Transaksi ({{ $transactions->count() }} Nota Ditampilkan)
            </span>
            <span class="ml-2 text-[11px] font-medium text-slate-400">• {{ $statusFilterLabel }}</span>
        </div>
        @if($statusFilter === 'batal')
            <span class="font-mono font-bold text-rose-600 dark:text-rose-400 text-sm tabular-nums">
                Total Dibatalkan: Rp {{ number_format($totalBatal, 0, ',', '.') }}
            </span>
        @else
            <span class="font-mono font-bold text-emerald-600 dark:text-emerald-400 text-sm tabular-nums">
                Total Valid: Rp {{ number_format($totalPemasukan, 0, ',', '.') }}
            </span>
        @endif
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50/90 dark:bg-slate-900/60 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 border-b border-slate-200/80 dark:border-slate-800">
                <tr>
                    <th class="px-4 py-3">No. Nota</th>
                    <th class="px-4 py-3">Tanggal (WIB)</th>
                    <th class="px-4 py-3">Peserta</th>
                    <th class="px-4 py-3">Program &amp; Kelas</th>
                    <th class="px-4 py-3">Kasir &amp; Metode</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right whitespace-nowrap">Nominal</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                @forelse($transactions as $t)
                    @php
                        $statusRaw = strtolower((string) ($t->status_pendaftaran ?? 'aktif'));
                        $isBatal = $statusRaw === 'batal';
                        // Nilai DATETIME dari MySQL current_timestamp() sudah dalam jam lokal WIB
                        $tglTampil = $t->tgl_bayar
                            ? \Carbon\Carbon::parse($t->tgl_bayar, 'Asia/Jakarta')->format('d M Y, H:i')
                            : '-';
                        $statusBadge = match ($statusRaw) {
                            'batal'   => 'bg-rose-500/12 text-rose-700 dark:text-rose-400 border-rose-500/30',
                            'selesai' => 'bg-slate-500/12 text-slate-700 dark:text-slate-300 border-slate-500/30',
                            default   => 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-400 border-emerald-500/30',
                        };
                        $statusText = match ($statusRaw) {
                            'batal'   => 'Batal',
                            'selesai' => 'Selesai',
                            default   => 'Aktif',
                        };
                    @endphp
                    <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 {{ $isBatal ? 'opacity-70 bg-rose-500/[0.03]' : '' }}">
                        <td class="px-4 py-3.5 font-mono text-xs font-semibold {{ $isBatal ? 'text-slate-400 line-through' : 'text-blue-600 dark:text-blue-400' }} whitespace-nowrap">
                            {{ $t->nomor_unik }}
                        </td>
                        <td class="px-4 py-3.5 font-mono text-xs text-slate-500 dark:text-slate-400 whitespace-nowrap">{{ $tglTampil }}</td>
                        <td class="px-4 py-3.5 font-semibold text-slate-900 dark:text-white">{{ $t->nama_peserta }}</td>
                        <td class="px-4 py-3.5 text-xs">
                            <div class="font-medium text-slate-800 dark:text-slate-200">{{ $t->nama_kursus }}</div>
                            <div class="text-[11px] text-slate-400">{{ $t->nama_kelas }}</div>
                        </td>
                        <td class="px-4 py-3.5 text-xs">
                            <div class="text-slate-700 dark:text-slate-300">{{ $t->nama_kasir }}</div>
                            <div class="text-[11px] text-slate-400">{{ $t->metode_pembayaran ?? 'Tunai' }}</div>
                        </td>
                        <td class="px-4 py-3.5 whitespace-nowrap">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full border text-[10px] font-bold uppercase {{ $statusBadge }}">
                                {{ $statusText }}
                            </span>
                        </td>
                        <td class="px-4 py-3.5 font-mono text-xs font-semibold text-right tabular-nums whitespace-nowrap {{ $isBatal ? 'text-rose-500 dark:text-rose-400 line-through' : 'text-emerald-600 dark:text-emerald-400' }}">
                            Rp {{ number_format($t->total_tagihan, 0, ',', '.') }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-5 py-8 text-center text-xs text-slate-400">
                            Tidak ada transaksi yang sesuai dengan filter periode dan status yang dipilih.
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot class="bg-slate-50/90 dark:bg-slate-900/70 border-t-2 border-slate-200 dark:border-slate-700">
                @if($statusFilter === 'batal')
                    <tr>
                        <td colspan="6" class="px-4 py-3 text-right text-xs font-bold text-rose-700 dark:text-rose-400">
                            Total Dibatalkan ({{ $jumlahBatal }} Nota — tidak dihitung sebagai pemasukan)
                        </td>
                        <td class="px-4 py-3 text-right font-mono text-sm font-bold text-rose-600 dark:text-rose-400 tabular-nums whitespace-nowrap">
                            Rp {{ number_format($totalBatal, 0, ',', '.') }}
                        </td>
                    </tr>
                @else
                    <tr>
                        <td colspan="6" class="px-4 py-3 text-right text-xs font-bold text-slate-700 dark:text-slate-200">
                            Total Pemasukan Valid ({{ $jumlahValid }} Nota, tidak termasuk {{ $jumlahBatal }} nota batal)
                        </td>
                        <td class="px-4 py-3 text-right font-mono text-sm font-bold text-emerald-600 dark:text-emerald-400 tabular-nums whitespace-nowrap">
                            Rp {{ number_format($totalPemasukan, 0, ',', '.') }}
                        </td>
                    </tr>
                    @if($statusFilter === 'semua' && $jumlahBatal > 0)
                        <tr class="border-t border-slate-200 dark:border-slate-800">
                            <td colspan="6" class="px-4 py-2 text-right text-[11px] font-semibold text-rose-600 dark:text-rose-400">
                                Total Dibatalkan ({{ $jumlahBatal }} Nota — tidak dihitung sebagai pemasukan)
                            </td>
                            <td class="px-4 py-2 text-right font-mono text-xs font-semibold text-rose-600 dark:text-rose-400 line-through tabular-nums whitespace-nowrap">
                                Rp {{ number_format($totalBatal, 0, ',', '.') }}
                            </td>
                        </tr>
                    @endif
                @endif
            </tfoot>
        </table>
    </div>
</div>
@endsection