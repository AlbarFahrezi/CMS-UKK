@extends('layouts.app')

@section('title', 'Kelas & Peserta Saya')

@section('content')
@php
    $nowWib = now()->timezone('Asia/Jakarta');
    $hariMap = [0 => 'Minggu', 1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu'];
    $hariIni = $hariMap[$nowWib->dayOfWeek];
@endphp

<div class="mb-6">
    <h1 class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Kelas & Peserta Saya</h1>
    <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">Daftar jadwal kelas yang Anda ampu beserta masa aktif belajar tiap peserta.</p>
</div>

<div class="space-y-6">
    @forelse($mentorClasses as $mc)
        @php
            $isToday = stripos($mc->jadwal_hari_jam, $hariIni) !== false;
        @endphp
        <div x-data="{ showAlumni: false }"
             class="bg-white dark:bg-[#0F172A] rounded-xl border {{ $isToday ? 'border-orange-400 dark:border-orange-500/60' : 'border-slate-200/90 dark:border-slate-800' }} overflow-hidden shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
            
            <!-- Header Kartu Kelas -->
            <div class="p-5 border-b border-slate-200/80 dark:border-slate-800 flex flex-wrap justify-between items-center gap-3">
                <div>
                    <div class="flex items-center gap-2 mb-1">
                        <span class="text-xs font-semibold text-blue-600 dark:text-blue-400">{{ $mc->nama_kursus }}</span>
                        @if($isToday)
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-orange-100 dark:bg-orange-500/20 text-orange-700 dark:text-orange-300 text-[11px] font-bold">
                                <span class="w-1.5 h-1.5 rounded-full bg-orange-500"></span> Mengajar Hari Ini
                            </span>
                        @endif
                    </div>
                    <h2 class="font-bold text-slate-900 dark:text-white text-base">{{ $mc->nama_kelas }}</h2>
                    <div class="text-xs text-slate-500 dark:text-slate-400 mt-1">{{ $mc->jadwal_hari_jam }} • {{ $mc->ruangan }}</div>
                </div>

                <div class="flex items-center gap-2">
                    @if($mc->alumni->count() > 0)
                        <button type="button" @click="showAlumni = !showAlumni"
                                class="px-3 py-1.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/80 text-slate-600 dark:text-slate-300 text-xs font-semibold hover:bg-slate-200/70 dark:hover:bg-slate-700 transition">
                            <span x-text="showAlumni ? 'Sembunyikan Alumni' : 'Riwayat Selesai ({{ $mc->alumni->count() }})'"></span>
                        </button>
                    @endif
                    <span class="px-3 py-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-semibold tabular-nums">
                        Peserta Aktif: {{ $mc->terisi }} / {{ $mc->kapasitas_maks }}
                    </span>
                </div>
            </div>

            <!-- Tabel Peserta Aktif -->
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50/90 dark:bg-slate-900/60 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 border-b border-slate-200/80 dark:border-slate-800">
                        <tr>
                            <th class="px-5 py-3">No</th>
                            <th class="px-5 py-3">Nama Peserta</th>
                            <th class="px-5 py-3">No. WhatsApp</th>
                            <th class="px-5 py-3">No. Nota</th>
                            <th class="px-5 py-3">Batas Masa Belajar</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                        @forelse($mc->students as $i => $en)
                            @php
                                $tglSelesai = $en->tgl_selesai ? \Carbon\Carbon::parse($en->tgl_selesai)->timezone('Asia/Jakarta') : null;
                                $sisaHari = $tglSelesai ? (int) $nowWib->copy()->startOfDay()->diffInDays($tglSelesai->copy()->startOfDay(), false) : null;
                            @endphp
                            <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                                <td class="px-5 py-3 font-mono text-xs text-slate-400">{{ $i + 1 }}</td>
                                <td class="px-5 py-3 font-semibold text-slate-900 dark:text-white">{{ $en->student->nama_peserta }}</td>
                                <td class="px-5 py-3 font-mono text-xs text-slate-600 dark:text-slate-300">{{ $en->student->no_hp }}</td>
                                <td class="px-5 py-3 font-mono text-xs text-emerald-600 dark:text-emerald-400 font-semibold">{{ $en->payment->nomor_unik ?? '-' }}</td>
                                <td class="px-5 py-3 text-xs">
                                    @if($tglSelesai)
                                        <div class="font-medium text-slate-800 dark:text-slate-200">{{ $tglSelesai->format('d M Y') }}</div>
                                        <div class="text-[11px] {{ $sisaHari <= 3 ? 'text-amber-600 dark:text-amber-400 font-semibold' : 'text-slate-400' }}">
                                            {{ $sisaHari === 0 ? 'Berakhir hari ini' : 'Sisa ' . $sisaHari . ' hari' }}
                                        </div>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <form method="POST" action="{{ route('mentor.peserta.selesai', $en->getKey()) }}"
                                          onsubmit="return confirm('Tandai masa belajar {{ $en->student->nama_peserta }} telah selesai? Kursi kelas akan otomatis dibuka kembali.')">
                                        @csrf
                                        <button type="submit"
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-600/12 hover:bg-emerald-600 text-emerald-700 dark:text-emerald-400 hover:text-white border border-emerald-600/30 text-xs font-semibold transition cursor-pointer">
                                            <i data-lucide="check-circle" class="w-3.5 h-3.5"></i>
                                            <span>Selesai</span>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-6 text-center text-xs text-slate-400">
                                    Tidak ada peserta aktif di kelas ini. Kuota kursi tersedia penuh.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Riwayat Peserta Selesai / Alumni (Expandable) -->
            @if($mc->alumni->count() > 0)
                <div x-show="showAlumni" x-cloak class="border-t border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-900/40 p-5">
                    <div class="text-xs font-bold text-slate-600 dark:text-slate-300 mb-3">
                        Riwayat Peserta yang Telah Menyelesaikan Kelas ({{ $mc->alumni->count() }} Orang)
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5 text-xs">
                        @foreach($mc->alumni as $al)
                            <div class="p-3 rounded-lg bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-800 flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="font-semibold text-slate-800 dark:text-slate-200 truncate">{{ $al->student->nama_peserta }}</div>
                                    <div class="text-[11px] font-mono text-slate-400">{{ $al->payment->nomor_unik ?? '-' }}</div>
                                </div>
                                <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 text-[10px] font-bold shrink-0">
                                    SELESAI
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    @empty
        <div class="bg-white dark:bg-[#0F172A] p-6 rounded-xl border border-slate-200 dark:border-slate-800 text-sm text-slate-500">
            Belum ada kelas yang ditugaskan kepada Anda.
        </div>
    @endforelse
</div>
@endsection