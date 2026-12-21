@extends('layouts.app')

@section('title', 'Kelas & Peserta Saya')

@section('content')
@php
    $nowWib = now()->timezone('Asia/Jakarta');
    $todayStr = $nowWib->toDateString();
    $hariMap = [0 => 'Minggu', 1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu'];
    $hariIni = $hariMap[$nowWib->dayOfWeek];
@endphp

<div x-data="mentorPage()"
     @keydown.escape.window="closeModals()">

    <div class="mb-6">
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Kelas & Peserta Saya</h1>
        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">Kelola presensi & catatan materi pertemuan, koreksi kehadiran, kirim pengingat WA, dan pantau status belajar peserta.</p>
    </div>

    <div class="space-y-6">
        @forelse($mentorClasses as $mc)
            @php
                $isToday = stripos($mc->jadwal_hari_jam, $hariIni) !== false;
                $studentIds = $mc->students->map(fn ($e) => (string) $e->getKey())->values()->all();
                $durasiOpt = max(1, (int) ($mc->durasi_pertemuan ?? 1));
                $maxPertemuanOpt = min(200, max($durasiOpt, (int) ($mc->max_pertemuan ?? 0)));
                $classConfig = [
                    'idClass'      => (int) $mc->id_class,
                    'defaultDate'  => $todayStr,
                    'pertemuanKe'  => (string) $mc->next_pertemuan,
                    'studentIds'   => $studentIds,
                    'meetingMap'   => (object) ($mc->meeting_map ?? []),
                ];
            @endphp
            <div x-data="mentorClassCard(@js($classConfig))"
                 @open-presensi-edit.window="if ($event.detail.idClass === idClass) openMeetingForEdit($event.detail.pertemuan)"
                 class="bg-white dark:bg-[#0F172A] rounded-xl border {{ $isToday ? 'border-orange-400 dark:border-orange-500/60' : 'border-slate-200/90 dark:border-slate-800' }} overflow-hidden shadow-[0_1px_2px_rgba(15,23,42,0.03)]">

                <!-- Header Kartu Kelas -->
                <div class="p-5 border-b border-slate-200/80 dark:border-slate-800 flex flex-wrap justify-between items-center gap-3">
                    <div>
                        <div class="flex flex-wrap items-center gap-2 mb-1">
                            <span class="text-xs font-semibold text-blue-600 dark:text-blue-400">{{ $mc->nama_kursus }}</span>
                            <span class="text-[11px] font-mono text-slate-400">• {{ $durasiOpt }} sesi</span>
                            @if($isToday)
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-orange-100 dark:bg-orange-500/20 text-orange-700 dark:text-orange-300 text-[11px] font-bold">
                                    <span class="w-1.5 h-1.5 rounded-full bg-orange-500"></span> Mengajar Hari Ini
                                </span>
                            @endif
                        </div>
                        <h2 class="font-bold text-slate-900 dark:text-white text-base">{{ $mc->nama_kelas }}</h2>
                        <div class="text-xs text-slate-500 dark:text-slate-400 mt-1">{{ $mc->jadwal_hari_jam }} • {{ $mc->ruangan }}</div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        @if($mc->students->count() > 0)
                            <button type="button" @click="togglePresensi()"
                                    :class="showPresensi ? 'bg-blue-600 text-white border-blue-600' : 'bg-blue-600/12 text-blue-700 dark:text-blue-400 border-blue-600/30 hover:bg-blue-600 hover:text-white'"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border text-xs font-semibold transition cursor-pointer">
                                <i data-lucide="clipboard-check" class="w-3.5 h-3.5"></i>
                                <span x-text="showPresensi ? 'Tutup Presensi' : 'Input / Koreksi Presensi'"></span>
                            </button>
                        @endif

                        @if($mc->alumni->count() > 0)
                            <button type="button" @click="showAlumni = !showAlumni"
                                    class="px-3 py-1.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/80 text-slate-600 dark:text-slate-300 text-xs font-semibold hover:bg-slate-200/70 dark:hover:bg-slate-700 transition cursor-pointer">
                                <span x-text="showAlumni ? 'Sembunyikan Alumni' : 'Riwayat Selesai ({{ $mc->alumni->count() }})'"></span>
                            </button>
                        @endif

                        <span class="px-3 py-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-semibold tabular-nums">
                            Peserta Aktif: {{ $mc->terisi }} / {{ $mc->kapasitas_maks }}
                        </span>
                    </div>
                </div>

                <!-- Panel Input / Koreksi Presensi Pertemuan -->
                @if($mc->students->count() > 0)
                    <div x-show="showPresensi" x-cloak x-ref="presensiForm"
                         class="p-5 bg-blue-500/5 dark:bg-blue-950/20 border-b border-slate-200 dark:border-slate-800">
                        <form method="POST" action="{{ route('mentor.presensi.store') }}" class="space-y-4">
                            @csrf
                            <input type="hidden" name="id_class" value="{{ $mc->id_class }}">

                            <div class="flex flex-wrap items-end justify-between gap-3">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-bold text-xs sm:text-sm text-slate-900 dark:text-white">Form Presensi Pertemuan</span>
                                        <span x-show="isEditMode" x-cloak
                                              class="px-2 py-0.5 rounded-full bg-amber-500/15 border border-amber-500/30 text-amber-700 dark:text-amber-300 text-[10px] font-bold">
                                            Mode Koreksi — Data Lama Dimuat
                                        </span>
                                    </div>
                                    <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                                        Menampilkan {{ $durasiOpt }} sesi sesuai durasi program. Pilih sesi lama jika ingin mengoreksi.
                                    </div>
                                </div>
                                <div class="flex flex-wrap items-center gap-2.5 text-xs">
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Pertemuan Ke</label>
                                        <select name="pertemuan_ke" x-model="pertemuanKe" @change="onChangeMeeting()"
                                                class="px-3 py-1.5 rounded-lg bg-white dark:bg-[#0F172A] border border-slate-300 dark:border-slate-700 font-semibold text-slate-800 dark:text-white">
                                            @for($p = 1; $p <= $maxPertemuanOpt; $p++)
                                                @php $sudahDiisi = isset($mc->meeting_map[(string) $p]); @endphp
                                                <option value="{{ $p }}">
                                                    Pertemuan {{ $p }}{{ $sudahDiisi ? ' (Sudah diisi)' : '' }}
                                                </option>
                                            @endfor
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Tanggal</label>
                                        <input type="date" name="tgl_pertemuan" x-model="tglPertemuan" required
                                               class="px-3 py-1.5 rounded-lg bg-white dark:bg-[#0F172A] border border-slate-300 dark:border-slate-700 font-mono text-slate-800 dark:text-white">
                                    </div>
                                </div>
                            </div>

                            <!-- Input Catatan Materi -->
                            @if($hasCatatan)
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300 mb-1">
                                        Catatan / Topik Materi Pertemuan <span class="text-slate-400 font-normal">(Opsional)</span>
                                    </label>
                                    <input type="text" name="catatan" x-model="catatan" maxlength="255"
                                           placeholder="Contoh: Routing, Controller & Validasi Form Laravel"
                                           class="w-full px-3.5 py-2 rounded-lg bg-white dark:bg-[#0F172A] border border-slate-300 dark:border-slate-700 text-xs text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                                </div>
                            @elseif($hasAttendanceTable)
                                <div class="p-2.5 rounded-lg bg-amber-500/10 border border-amber-500/25 text-[11px] text-amber-800 dark:text-amber-200">
                                    Kolom <code class="font-mono font-semibold">catatan</code> belum tersedia di tabel <code class="font-mono font-semibold">attendances</code>. Tambahkan lewat phpMyAdmin agar topik materi pertemuan ikut tersimpan.
                                </div>
                            @endif

                            <!-- Daftar Radio Kehadiran Peserta -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5">
                                @foreach($mc->students as $en)
                                    @php $enId = (string) $en->getKey(); @endphp
                                    <div class="p-3 rounded-xl bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-800 flex items-center justify-between gap-2 text-xs">
                                        <span class="font-semibold text-slate-900 dark:text-white truncate">{{ $en->student->nama_peserta ?? 'Peserta' }}</span>
                                        <div class="flex items-center gap-1 shrink-0">
                                            @foreach([
                                                'Hadir' => 'peer-checked:bg-emerald-600 peer-checked:border-emerald-600',
                                                'Izin'  => 'peer-checked:bg-amber-500 peer-checked:border-amber-500',
                                                'Sakit' => 'peer-checked:bg-sky-600 peer-checked:border-sky-600',
                                                'Alpa'  => 'peer-checked:bg-rose-600 peer-checked:border-rose-600',
                                            ] as $stOpt => $activeCls)
                                                <label class="cursor-pointer">
                                                    <input type="radio" name="absensi[{{ $enId }}]" value="{{ $stOpt }}"
                                                           x-model="formStatus['{{ $enId }}']"
                                                           class="peer sr-only">
                                                    <span class="px-2 py-1 rounded-md border border-slate-200 dark:border-slate-700 text-[11px] font-semibold text-slate-500 dark:text-slate-400 peer-checked:text-white transition {{ $activeCls }}">
                                                        {{ $stOpt }}
                                                    </span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-[11px] text-slate-500 dark:text-slate-400">
                                    Sesi tercatat: <strong class="font-mono text-slate-700 dark:text-slate-200">{{ count($mc->meeting_map) }} / {{ $durasiOpt }}</strong>
                                    @if($mc->semua_sesi_terisi)
                                        <span class="ml-1.5 text-emerald-600 dark:text-emerald-400 font-semibold">(Lengkap)</span>
                                    @endif
                                </span>
                                <button type="submit"
                                        :class="isEditMode ? 'bg-amber-500 hover:bg-amber-600' : 'bg-blue-600 hover:bg-blue-500'"
                                        class="px-4 py-2 rounded-lg text-white text-xs font-semibold transition cursor-pointer">
                                    <span x-text="isEditMode ? 'Simpan Koreksi Presensi' : 'Simpan Presensi Pertemuan'"></span>
                                </button>
                            </div>
                        </form>
                    </div>
                @endif

                <!-- Tabel Peserta Aktif -->
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-slate-50/90 dark:bg-slate-900/60 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 border-b border-slate-200/80 dark:border-slate-800">
                            <tr>
                                <th class="px-4 py-3">No</th>
                                <th class="px-4 py-3">Nama Peserta</th>
                                <th class="px-4 py-3">No. WhatsApp</th>
                                <th class="px-4 py-3">Kehadiran</th>
                                <th class="px-4 py-3">Batas Masa Belajar</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                            @forelse($mc->students as $i => $en)
                                @php
                                    $enKey = $en->getKey();
                                    $tglSelesai = $en->tgl_selesai ? \Carbon\Carbon::parse($en->tgl_selesai)->timezone('Asia/Jakarta') : null;
                                    $sisaHari = $tglSelesai ? (int) $nowWib->copy()->startOfDay()->diffInDays($tglSelesai->copy()->startOfDay(), false) : null;
                                    $actionUrl = route('mentor.peserta.selesai', $enKey);
                                    $notaStr = $en->payment->nomor_unik ?? '-';
                                    $namaPeserta = $en->student->nama_peserta ?? 'Peserta';
                                    $noHp = $en->student->no_hp ?? '-';

                                    $rekap = $mc->rekap_status[$enKey] ?? ['Hadir' => 0, 'Izin' => 0, 'Sakit' => 0, 'Alpa' => 0, 'total' => 0];
                                    $riwayat = $mc->riwayat_presensi[$enKey] ?? [];

                                    $detailPayload = [
                                        'idClass'   => (int) $mc->id_class,
                                        'nama'      => $namaPeserta,
                                        'kelas'     => $mc->nama_kelas,
                                        'nota'      => $notaStr,
                                        'status'    => 'aktif',
                                        'allowEdit' => true,
                                        'rekap'     => $rekap,
                                        'riwayat'   => $riwayat,
                                    ];

                                    $waDigits = preg_replace('/\D/', '', (string) $noHp);
                                    if (str_starts_with($waDigits, '0')) {
                                        $waDigits = '62' . substr($waDigits, 1);
                                    }
                                    $pesanWa = "Halo *{$namaPeserta}*, salam dari Mentor *{$mc->nama_mentor}*.\n\n"
                                             . "Mengingatkan jadwal kelas tatap muka *{$mc->nama_kursus} — {$mc->nama_kelas}*:\n"
                                             . "• Jadwal: *{$mc->jadwal_hari_jam}*\n"
                                             . "• Ruangan: *{$mc->ruangan}*\n\n"
                                             . "Mohon hadir tepat waktu ya. Terima kasih!";
                                    $waUrl = strlen($waDigits) >= 10 ? ('https://wa.me/' . $waDigits . '?text=' . rawurlencode($pesanWa)) : null;
                                @endphp
                                <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                                    <td class="px-4 py-3 font-mono text-xs text-slate-400">{{ $i + 1 }}</td>
                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-slate-900 dark:text-white">{{ $namaPeserta }}</div>
                                        <div class="font-mono text-[11px] text-slate-400">{{ $notaStr }}</div>
                                    </td>
                                    <td class="px-4 py-3 font-mono text-xs text-slate-600 dark:text-slate-300 whitespace-nowrap">{{ $noHp }}</td>
                                    <td class="px-4 py-3 text-xs whitespace-nowrap">
                                        <button type="button" @click="openDetail(@js($detailPayload))"
                                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-blue-500/12 hover:bg-blue-600 text-blue-700 dark:text-blue-300 hover:text-white border border-blue-500/25 font-semibold tabular-nums transition cursor-pointer"
                                                title="Lihat detail riwayat & catatan materi">
                                            <span>{{ $rekap['Hadir'] }}/{{ $durasiOpt }} Hadir</span>
                                            <span class="text-[10px] opacity-75">• Detail</span>
                                        </button>
                                    </td>
                                    <td class="px-4 py-3 text-xs whitespace-nowrap">
                                        @if($tglSelesai)
                                            <div class="font-medium text-slate-800 dark:text-slate-200">{{ $tglSelesai->format('d M Y') }}</div>
                                            <div class="text-[11px] {{ $sisaHari <= 3 ? 'text-amber-600 dark:text-amber-400 font-semibold' : 'text-slate-400' }}">
                                                {{ $sisaHari <= 0 ? 'Berakhir hari ini' : 'Sisa ' . $sisaHari . ' hari' }}
                                            </div>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            @if($waUrl)
                                                <a href="{{ $waUrl }}" target="_blank" rel="noopener"
                                                   class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-sky-600/12 hover:bg-sky-600 text-sky-700 dark:text-sky-400 hover:text-white border border-sky-600/30 text-xs font-semibold transition"
                                                   title="Kirim Pengingat Jadwal via WhatsApp">
                                                    <span>WA</span>
                                                </a>
                                            @endif
                                            <button type="button"
                                                    @click="openConfirm(@js($actionUrl), @js($namaPeserta), @js($mc->nama_kelas), @js($notaStr))"
                                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-600/12 hover:bg-emerald-600 text-emerald-700 dark:text-emerald-400 hover:text-white border border-emerald-600/30 text-xs font-semibold transition cursor-pointer">
                                                <i data-lucide="check-circle" class="w-3.5 h-3.5"></i>
                                                <span>Selesai</span>
                                            </button>
                                        </div>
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
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                            <div class="text-xs font-bold text-slate-600 dark:text-slate-300">
                                Riwayat Peserta yang Telah Menyelesaikan Kelas ({{ $mc->alumni->count() }} Orang)
                            </div>
                            <span class="text-[11px] font-mono text-slate-500 dark:text-slate-400">
                                Sisa kuota kelas: {{ $mc->sisa_kuota }} kursi
                            </span>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-2.5 text-xs">
                            @foreach($mc->alumni as $al)
                                @php
                                    $alKey = $al->getKey();
                                    $alNama = $al->student->nama_peserta ?? 'Peserta';
                                    $alNota = $al->payment->nomor_unik ?? '-';
                                    $alRekap = $mc->rekap_status[$alKey] ?? ['Hadir' => 0, 'Izin' => 0, 'Sakit' => 0, 'Alpa' => 0, 'total' => 0];
                                    $alRiwayat = $mc->riwayat_presensi[$alKey] ?? [];
                                    $alDetail = [
                                        'idClass'   => (int) $mc->id_class,
                                        'nama'      => $alNama,
                                        'kelas'     => $mc->nama_kelas,
                                        'nota'      => $alNota,
                                        'status'    => 'selesai',
                                        'allowEdit' => false,
                                        'rekap'     => $alRekap,
                                        'riwayat'   => $alRiwayat,
                                    ];
                                    $reactivateUrl = route('mentor.peserta.aktifkan', $alKey);
                                    $kuotaPenuh = $mc->sisa_kuota <= 0;
                                @endphp
                                <div class="p-3 rounded-lg bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-800 space-y-2.5">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <div class="font-semibold text-slate-800 dark:text-slate-200 truncate">{{ $alNama }}</div>
                                            <div class="text-[11px] font-mono text-slate-400">{{ $alNota }}</div>
                                        </div>
                                        <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 text-[10px] font-bold shrink-0">
                                            SELESAI
                                        </span>
                                    </div>
                                    <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                                        <button type="button" @click="openDetail(@js($alDetail))"
                                                class="px-2 py-1 rounded-md border border-slate-200 dark:border-slate-700 text-[11px] font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer">
                                            Detail ({{ $alRekap['Hadir'] }}/{{ $durasiOpt }} Hadir)
                                        </button>
                                        <button type="button"
                                                @click="openReactivate(@js($reactivateUrl), @js($alNama), @js($mc->nama_kelas), @js($alNota), {{ $mc->sisa_kuota }})"
                                                @disabled($kuotaPenuh)
                                                title="{{ $kuotaPenuh ? 'Kuota kelas penuh, tidak bisa mengaktifkan kembali' : 'Aktifkan kembali jika salah klik Selesai' }}"
                                                class="px-2 py-1 rounded-md border text-[11px] font-semibold transition {{ $kuotaPenuh ? 'bg-slate-100 dark:bg-slate-900 text-slate-400 border-slate-200 dark:border-slate-800 cursor-not-allowed' : 'bg-amber-500/12 hover:bg-amber-500 text-amber-700 dark:text-amber-400 hover:text-white border-amber-500/30 cursor-pointer' }}">
                                            Aktifkan Lagi
                                        </button>
                                    </div>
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

    <!-- Modal Detail Riwayat Presensi & Catatan Materi -->
    <div x-show="detailOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div @click="detailOpen = false" class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs"></div>
        <div class="relative w-full max-w-2xl rounded-2xl bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-700 p-6 shadow-2xl z-10 max-h-[85vh] flex flex-col">
            <div class="flex items-start justify-between gap-3 pb-4 border-b border-slate-200 dark:border-slate-800">
                <div class="min-w-0">
                    <h3 class="text-base font-bold text-slate-900 dark:text-white truncate" x-text="detailData.nama"></h3>
                    <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        <span x-text="detailData.kelas"></span> • <span class="font-mono" x-text="detailData.nota"></span>
                    </div>
                </div>
                <button type="button" @click="detailOpen = false" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-white cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <!-- Ringkasan Status -->
            <div class="grid grid-cols-4 gap-2 my-4 text-center text-xs">
                <div class="p-2.5 rounded-xl bg-emerald-500/10 border border-emerald-500/20">
                    <div class="font-mono font-bold text-base text-emerald-700 dark:text-emerald-400" x-text="detailData.rekap.Hadir"></div>
                    <div class="text-[11px] font-semibold text-slate-600 dark:text-slate-300">Hadir</div>
                </div>
                <div class="p-2.5 rounded-xl bg-amber-500/10 border border-amber-500/20">
                    <div class="font-mono font-bold text-base text-amber-700 dark:text-amber-400" x-text="detailData.rekap.Izin"></div>
                    <div class="text-[11px] font-semibold text-slate-600 dark:text-slate-300">Izin</div>
                </div>
                <div class="p-2.5 rounded-xl bg-sky-500/10 border border-sky-500/20">
                    <div class="font-mono font-bold text-base text-sky-700 dark:text-sky-400" x-text="detailData.rekap.Sakit"></div>
                    <div class="text-[11px] font-semibold text-slate-600 dark:text-slate-300">Sakit</div>
                </div>
                <div class="p-2.5 rounded-xl bg-rose-500/10 border border-rose-500/20">
                    <div class="font-mono font-bold text-base text-rose-700 dark:text-rose-400" x-text="detailData.rekap.Alpa"></div>
                    <div class="text-[11px] font-semibold text-slate-600 dark:text-slate-300">Alpa</div>
                </div>
            </div>

            <!-- Tabel Riwayat Pertemuan -->
            <div class="overflow-y-auto flex-1 border border-slate-200 dark:border-slate-800 rounded-xl">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 dark:bg-slate-900/70 text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-800 sticky top-0">
                        <tr>
                            <th class="px-3.5 py-2.5">Pertemuan</th>
                            <th class="px-3.5 py-2.5">Tanggal</th>
                            <th class="px-3.5 py-2.5">Status</th>
                            <th class="px-3.5 py-2.5">Catatan Materi</th>
                            <th class="px-3.5 py-2.5 text-right" x-show="detailData.allowEdit">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                        <template x-if="detailData.riwayat.length === 0">
                            <tr>
                                <td :colspan="detailData.allowEdit ? 5 : 4" class="px-4 py-8 text-center text-slate-400">
                                    Belum ada riwayat presensi untuk peserta ini.
                                </td>
                            </tr>
                        </template>
                        <template x-for="row in detailData.riwayat" :key="row.pertemuan_ke">
                            <tr>
                                <td class="px-3.5 py-2.5 font-mono font-bold whitespace-nowrap" x-text="'P' + row.pertemuan_ke"></td>
                                <td class="px-3.5 py-2.5 font-mono text-slate-600 dark:text-slate-300 whitespace-nowrap" x-text="row.tgl_pertemuan"></td>
                                <td class="px-3.5 py-2.5 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border"
                                          :class="statusBadge(row.status_hadir)"
                                          x-text="row.status_hadir"></span>
                                </td>
                                <td class="px-3.5 py-2.5 text-slate-600 dark:text-slate-300" x-text="row.catatan || '-'"></td>
                                <td class="px-3.5 py-2.5 text-right whitespace-nowrap" x-show="detailData.allowEdit">
                                    <button type="button" @click="triggerEditMeeting(detailData.idClass, row.pertemuan_ke)"
                                            class="px-2.5 py-1 rounded-md bg-amber-500/12 hover:bg-amber-500 text-amber-700 dark:text-amber-400 hover:text-white border border-amber-500/30 text-[11px] font-semibold transition cursor-pointer">
                                        Koreksi
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <div class="mt-4 flex justify-end">
                <button type="button" @click="detailOpen = false"
                        class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 text-xs font-semibold text-slate-700 dark:text-slate-300 cursor-pointer">
                    Tutup
                </button>
            </div>
        </div>
    </div>

    <!-- Modal Konfirmasi Selesai -->
    <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div @click="modalOpen = false" class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs"></div>
        <div class="relative w-full max-w-md rounded-2xl bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-700/90 p-6 shadow-2xl z-10">
            <div class="flex items-start gap-4">
                <div class="w-10 h-10 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <div class="flex-1 min-w-0">
                    <h3 class="text-base font-bold text-slate-900 dark:text-white">Selesaikan Masa Belajar?</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 leading-relaxed">
                        Peserta akan dipindahkan ke daftar riwayat selesai dan <span class="font-semibold text-slate-700 dark:text-slate-200">1 kuota kursi kelas otomatis dibuka kembali</span> untuk pendaftar baru.
                    </p>
                </div>
            </div>

            <div class="mt-4 p-3.5 rounded-xl bg-slate-50 dark:bg-[#131C31] border border-slate-200 dark:border-slate-800 space-y-2 text-xs">
                <div class="flex justify-between gap-2">
                    <span class="text-slate-500 dark:text-slate-400">Nama Peserta</span>
                    <span class="font-bold text-slate-900 dark:text-white text-right" x-text="targetNama"></span>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-slate-500 dark:text-slate-400">Kelas</span>
                    <span class="font-medium text-slate-800 dark:text-slate-200 text-right" x-text="targetKelas"></span>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-slate-500 dark:text-slate-400">Nomor Nota</span>
                    <span class="font-mono font-semibold text-emerald-600 dark:text-emerald-400" x-text="targetNota"></span>
                </div>
            </div>

            <div class="mt-6 flex items-center justify-end gap-2.5">
                <button type="button" @click="modalOpen = false"
                        class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800/80 text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700 text-xs font-semibold transition cursor-pointer">
                    Batal
                </button>
                <form :action="targetUrl" method="POST">
                    @csrf
                    <button type="submit"
                            class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-semibold shadow-xs transition cursor-pointer">
                        Ya, Tandai Selesai
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Konfirmasi Aktifkan Kembali -->
    <div x-show="reactivateOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div @click="reactivateOpen = false" class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs"></div>
        <div class="relative w-full max-w-md rounded-2xl bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-700/90 p-6 shadow-2xl z-10">
            <div class="flex items-start gap-4">
                <div class="w-10 h-10 rounded-xl bg-amber-500/15 border border-amber-500/30 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99"/>
                    </svg>
                </div>
                <div class="flex-1 min-w-0">
                    <h3 class="text-base font-bold text-slate-900 dark:text-white">Aktifkan Kembali Peserta?</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 leading-relaxed">
                        Status peserta kembali menjadi <strong class="text-slate-700 dark:text-slate-200">aktif</strong> dan akan memakai 1 kursi dari sisa kuota (<span class="font-mono font-bold" x-text="reactivateSisa"></span> kursi tersedia).
                    </p>
                </div>
            </div>

            <div class="mt-4 p-3.5 rounded-xl bg-slate-50 dark:bg-[#131C31] border border-slate-200 dark:border-slate-800 space-y-2 text-xs">
                <div class="flex justify-between gap-2">
                    <span class="text-slate-500 dark:text-slate-400">Nama Peserta</span>
                    <span class="font-bold text-slate-900 dark:text-white text-right" x-text="targetNama"></span>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-slate-500 dark:text-slate-400">Kelas</span>
                    <span class="font-medium text-slate-800 dark:text-slate-200 text-right" x-text="targetKelas"></span>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-slate-500 dark:text-slate-400">Nomor Nota</span>
                    <span class="font-mono font-semibold text-amber-600 dark:text-amber-400" x-text="targetNota"></span>
                </div>
            </div>

            <div class="mt-6 flex items-center justify-end gap-2.5">
                <button type="button" @click="reactivateOpen = false"
                        class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800/80 text-slate-700 dark:text-slate-300 text-xs font-semibold cursor-pointer">
                    Batal
                </button>
                <form :action="targetUrl" method="POST">
                    @csrf
                    <button type="submit"
                            class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-semibold shadow-xs transition cursor-pointer">
                        Ya, Aktifkan Kembali
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    function mentorPage() {
        return {
            modalOpen: false,
            reactivateOpen: false,
            detailOpen: false,
            targetUrl: '',
            targetNama: '',
            targetKelas: '',
            targetNota: '',
            reactivateSisa: 0,
            detailData: {
                idClass: null,
                nama: '',
                kelas: '',
                nota: '',
                status: 'aktif',
                allowEdit: false,
                rekap: { Hadir: 0, Izin: 0, Sakit: 0, Alpa: 0, total: 0 },
                riwayat: [],
            },
            openConfirm(url, nama, kelas, nota) {
                this.targetUrl = url;
                this.targetNama = nama;
                this.targetKelas = kelas;
                this.targetNota = nota;
                this.modalOpen = true;
            },
            openReactivate(url, nama, kelas, nota, sisa) {
                this.targetUrl = url;
                this.targetNama = nama;
                this.targetKelas = kelas;
                this.targetNota = nota;
                this.reactivateSisa = sisa;
                this.reactivateOpen = true;
            },
            openDetail(payload) {
                this.detailData = payload;
                this.detailOpen = true;
            },
            statusBadge(st) {
                if (st === 'Hadir') return 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-400 border-emerald-500/30';
                if (st === 'Izin') return 'bg-amber-500/12 text-amber-700 dark:text-amber-400 border-amber-500/30';
                if (st === 'Sakit') return 'bg-sky-500/12 text-sky-700 dark:text-sky-400 border-sky-500/30';
                return 'bg-rose-500/12 text-rose-700 dark:text-rose-400 border-rose-500/30';
            },
            triggerEditMeeting(idClass, pertemuan) {
                this.detailOpen = false;
                window.dispatchEvent(new CustomEvent('open-presensi-edit', {
                    detail: { idClass: idClass, pertemuan: pertemuan }
                }));
            },
            closeModals() {
                this.modalOpen = false;
                this.reactivateOpen = false;
                this.detailOpen = false;
            }
        };
    }

    function mentorClassCard(cfg) {
        return {
            idClass: cfg.idClass,
            defaultDate: cfg.defaultDate,
            pertemuanKe: String(cfg.pertemuanKe),
            studentIds: cfg.studentIds,
            meetingMap: cfg.meetingMap || {},
            showAlumni: false,
            showPresensi: false,
            isEditMode: false,
            tglPertemuan: cfg.defaultDate,
            catatan: '',
            formStatus: {},

            init() {
                this.onChangeMeeting();
            },
            togglePresensi() {
                this.showPresensi = !this.showPresensi;
                if (this.showPresensi) {
                    this.onChangeMeeting();
                }
            },
            openMeetingForEdit(pertemuan) {
                this.pertemuanKe = String(pertemuan);
                this.showPresensi = true;
                this.onChangeMeeting();
                this.$nextTick(() => {
                    if (this.$refs.presensiForm) {
                        this.$refs.presensiForm.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                });
            },
            onChangeMeeting() {
                const key = String(this.pertemuanKe);
                const saved = this.meetingMap[key] || null;
                const nextStatus = {};

                if (saved) {
                    this.isEditMode = true;
                    this.tglPertemuan = saved.tgl_pertemuan || this.defaultDate;
                    this.catatan = saved.catatan || '';
                    this.studentIds.forEach(id => {
                        nextStatus[id] = (saved.absensi && saved.absensi[id]) ? saved.absensi[id] : 'Hadir';
                    });
                } else {
                    this.isEditMode = false;
                    this.tglPertemuan = this.defaultDate;
                    this.catatan = '';
                    this.studentIds.forEach(id => {
                        nextStatus[id] = 'Hadir';
                    });
                }
                this.formStatus = nextStatus;
            }
        };
    }
</script>
@endsection