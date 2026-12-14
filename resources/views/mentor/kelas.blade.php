@extends('layouts.app')

@section('title', 'Kelas & Peserta Saya')

@section('content')
<div class="mb-6">
    <h1 class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Kelas & Peserta Saya</h1>
    <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">Daftar jadwal kelas yang Anda ampu beserta daftar peserta aktif.</p>
</div>

<div class="space-y-6">
    @forelse($mentorClasses as $mc)
        <div class="bg-white dark:bg-[#0F172A] rounded-xl border border-slate-200/90 dark:border-slate-800 overflow-hidden shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
            <div class="p-5 border-b border-slate-200/80 dark:border-slate-800 flex flex-wrap justify-between items-center gap-3">
                <div>
                    <div class="text-xs font-semibold text-blue-600 dark:text-blue-400 mb-0.5">{{ $mc->nama_kursus }}</div>
                    <h2 class="font-bold text-slate-900 dark:text-white text-base">{{ $mc->nama_kelas }}</h2>
                    <div class="text-xs text-slate-500 dark:text-slate-400 mt-1">{{ $mc->jadwal_hari_jam }} • {{ $mc->ruangan }}</div>
                </div>
                <span class="px-3 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-semibold tabular-nums">
                    Peserta Aktif: {{ $mc->terisi }} / {{ $mc->kapasitas_maks }}
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50/90 dark:bg-slate-900/60 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 border-b border-slate-200/80 dark:border-slate-800">
                        <tr>
                            <th class="px-5 py-3">No</th>
                            <th class="px-5 py-3">Nama Peserta</th>
                            <th class="px-5 py-3">No. HP</th>
                            <th class="px-5 py-3">No. Nota</th>
                            <th class="px-5 py-3">Tanggal Daftar</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                        @forelse($mc->students as $i => $en)
                            <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                                <td class="px-5 py-3 font-mono text-xs text-slate-400">{{ $i + 1 }}</td>
                                <td class="px-5 py-3 font-semibold text-slate-900 dark:text-white">{{ $en->student->nama_peserta }}</td>
                                <td class="px-5 py-3 text-xs text-slate-600 dark:text-slate-300">{{ $en->student->no_hp }}</td>
                                <td class="px-5 py-3 font-mono text-xs text-emerald-600 dark:text-emerald-400 font-semibold">{{ $en->payment->nomor_unik ?? '-' }}</td>
                                <td class="px-5 py-3 text-xs text-slate-500">{{ $en->tgl_pendaftaran }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-6 text-center text-xs text-slate-400">Belum ada peserta terdaftar di kelas ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @empty
        <div class="bg-white dark:bg-[#0F172A] p-6 rounded-xl border border-slate-200 dark:border-slate-800 text-sm text-slate-500">Belum ada kelas yang ditugaskan kepada Anda.</div>
    @endforelse
</div>
@endsection