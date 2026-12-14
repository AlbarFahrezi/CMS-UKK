@extends('layouts.app')

@section('title', 'Laporan Keuangan')

@section('content')
<div class="flex flex-wrap justify-between items-center gap-4 mb-6">
    <div>
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Laporan Transaksi & Keuangan</h1>
        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">Rekapitulasi pendapatan kursus berdasarkan periode tanggal pembayaran.</p>
    </div>
    <button onclick="window.print()" class="px-3.5 py-2 rounded-lg bg-slate-900 dark:bg-slate-800 hover:bg-blue-600 text-white text-xs font-semibold transition-colors no-print">Cetak Laporan</button>
</div>

<form method="GET" action="{{ route('owner.laporan') }}" class="bg-white dark:bg-[#0F172A] p-4 rounded-xl border border-slate-200/90 dark:border-slate-800 mb-6 flex flex-wrap items-end gap-4 no-print shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
    <div>
        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">Dari Tanggal</label>
        <input type="date" name="start_date" value="{{ $startDate }}" class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-xs">
    </div>
    <div>
        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">Sampai Tanggal</label>
        <input type="date" name="end_date" value="{{ $endDate }}" class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-xs">
    </div>
    <button type="submit" class="px-4 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs">Terapkan Filter</button>
    <a href="{{ route('owner.laporan') }}" class="px-3.5 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-semibold text-slate-600 dark:text-slate-300">Reset</a>
</form>

<div class="bg-white dark:bg-[#0F172A] rounded-xl border border-slate-200/90 dark:border-slate-800 overflow-hidden shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
    <div class="px-5 py-4 border-b border-slate-200/80 dark:border-slate-800 flex flex-wrap justify-between items-center gap-2">
        <span class="font-bold text-slate-900 dark:text-white text-sm">Rekap Transaksi ({{ $transactions->count() }} Nota)</span>
        <span class="font-mono font-bold text-emerald-600 dark:text-emerald-400 text-sm tabular-nums">Total: Rp {{ number_format($totalPemasukan, 0, ',', '.') }}</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50/90 dark:bg-slate-900/60 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 border-b border-slate-200/80 dark:border-slate-800">
                <tr>
                    <th class="px-5 py-3">No. Nota</th>
                    <th class="px-5 py-3">Tanggal</th>
                    <th class="px-5 py-3">Peserta</th>
                    <th class="px-5 py-3">Program & Kelas</th>
                    <th class="px-5 py-3">Kasir</th>
                    <th class="px-5 py-3 text-right whitespace-nowrap">Nominal Tunai</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                @forelse($transactions as $t)
                    <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                        <td class="px-5 py-3.5 font-mono text-xs font-semibold text-blue-600 dark:text-blue-400 whitespace-nowrap">{{ $t->nomor_unik }}</td>
                        <td class="px-5 py-3.5 text-xs text-slate-500 whitespace-nowrap">{{ $t->tgl_bayar }}</td>
                        <td class="px-5 py-3.5 font-semibold text-slate-900 dark:text-white">{{ $t->nama_peserta }}</td>
                        <td class="px-5 py-3.5 text-xs">{{ $t->nama_kursus }} <span class="text-slate-400">({{ $t->nama_kelas }})</span></td>
                        <td class="px-5 py-3.5 text-xs text-slate-600 dark:text-slate-300">{{ $t->nama_kasir }}</td>
                        <td class="px-5 py-3.5 font-mono text-xs font-semibold text-emerald-600 dark:text-emerald-400 text-right tabular-nums whitespace-nowrap">Rp {{ number_format($t->total_tagihan, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-8 text-center text-xs text-slate-400">Tidak ada transaksi pada periode tanggal yang dipilih.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection