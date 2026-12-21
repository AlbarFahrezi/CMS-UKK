@extends('layouts.app')

@section('title', 'Program & Jadwal Kelas')

@section('content')
@php
    $courseItems = collect($courses)->map(fn ($c) => [
        'id_course'        => (int) $c->id_course,
        'nama_kursus'      => $c->nama_kursus,
        'deskripsi'        => $c->deskripsi ?? '',
        'durasi_pertemuan' => (int) $c->durasi_pertemuan,
        'biaya_kursus'     => (int) $c->biaya_kursus,
        'total_kelas'      => (int) ($c->total_kelas ?? 0),
        'update_url'       => route('admin.courses.update', $c->id_course),
        'delete_url'       => route('admin.courses.destroy', $c->id_course),
    ])->values();

    $classItems = collect($classes)->map(fn ($cls) => [
        'id_class'        => (int) $cls->id_class,
        'id_course'       => (int) $cls->id_course,
        'id_mentor'       => (int) $cls->id_mentor,
        'nama_kelas'      => $cls->nama_kelas,
        'nama_kursus'     => $cls->nama_kursus,
        'nama_mentor'     => $cls->nama_mentor,
        'jadwal_hari_jam' => $cls->jadwal_hari_jam,
        'ruangan'         => $cls->ruangan,
        'kapasitas_maks'  => (int) $cls->kapasitas_maks,
        'terisi'          => (int) ($cls->terisi ?? 0),
        'sisa_kuota'      => (int) ($cls->sisa_kuota ?? 0),
        'total_riwayat'   => (int) ($cls->total_riwayat ?? 0),
        'update_url'      => route('admin.classes.update', $cls->id_class),
        'delete_url'      => route('admin.classes.destroy', $cls->id_class),
    ])->values();

    // Daftar pilihan ruangan bawaan + ruangan yang sudah dipakai di database
    $defaultRooms = ['Lab Komputer 1', 'Lab Komputer 2', 'Lab Multimedia', 'Ruang Teori 1', 'Ruang Teori 2'];
    $existingRooms = collect($classes)->pluck('ruangan')->filter()->all();
    $roomOptions = collect(array_merge($defaultRooms, $existingRooms))->unique()->values()->all();

    $dayOptions = [
        'Senin & Rabu',
        'Selasa & Kamis',
        'Rabu & Jumat',
        'Sabtu',
        'Minggu',
        'Sabtu & Minggu',
    ];

    $timeOptions = [
        '09:00 - 11:30',
        '09:00 - 13:00',
        '13:00 - 15:30',
        '16:00 - 18:30',
        '19:00 - 21:00',
    ];
@endphp

<div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div>
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Program & Jadwal Kelas</h1>
        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">Kelola katalog program kursus, biaya, mentor pengajar, ruangan, serta kapasitas kursi kelas.</p>
    </div>
    <div class="flex items-center gap-2 text-xs">
        <a href="{{ route('admin.mentors') }}"
           class="px-3 py-2 rounded-xl bg-white dark:bg-[#0F172A] border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-300 hover:border-orange-500 font-semibold transition inline-flex items-center gap-1.5">
            <i data-lucide="user-plus" class="w-3.5 h-3.5"></i>
            <span>Kelola / Tambah Mentor</span>
        </a>
    </div>
</div>

<div x-data="adminCoursesPage(@js($courseItems), @js($classItems), @js($roomOptions))"
     @keydown.escape.window="closeAll()"
     class="space-y-8">

    <!-- Form Tambah Program & Jadwal Kelas -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
        <!-- Tambah Program Kursus -->
        <form method="POST" action="{{ route('admin.courses.store') }}"
              class="bg-white dark:bg-[#0F172A] rounded-2xl border border-slate-200/90 dark:border-slate-800 p-5 sm:p-6 shadow-xs space-y-4">
            @csrf
            <div class="flex items-center gap-2.5 pb-3 border-b border-slate-200/80 dark:border-slate-800">
                <div class="w-8 h-8 rounded-lg bg-orange-500/15 text-orange-600 dark:text-orange-400 flex items-center justify-center">
                    <i data-lucide="book-plus" class="w-4 h-4"></i>
                </div>
                <div>
                    <h2 class="font-bold text-sm text-slate-900 dark:text-white">Tambah Program Kursus</h2>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Nama program, durasi pertemuan, dan biaya (katalog).</p>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1.5">Nama Program Kursus</label>
                <input type="text" name="nama_kursus" required maxlength="120" placeholder="Contoh: Digital Marketing Dasar"
                       class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-[#131C31] border border-slate-300 dark:border-slate-700 text-xs sm:text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-orange-500">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1.5">Durasi (Pertemuan)</label>
                    <input type="number" name="durasi_pertemuan" required min="1" max="200" placeholder="12"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-[#131C31] border border-slate-300 dark:border-slate-700 text-xs sm:text-sm font-mono text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-orange-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1.5">Biaya Kursus (Rp)</label>
                    <input type="number" name="biaya_kursus" required min="0" step="1000" placeholder="1500000"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-[#131C31] border border-slate-300 dark:border-slate-700 text-xs sm:text-sm font-mono text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-orange-500">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1.5">Deskripsi Singkat (Opsional)</label>
                <textarea name="deskripsi" rows="2" maxlength="1000" placeholder="Ringkasan materi yang dipelajari peserta..."
                          class="w-full px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-[#131C31] border border-slate-300 dark:border-slate-700 text-xs text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-orange-500"></textarea>
            </div>

            <button type="submit"
                    class="w-full py-2.5 rounded-xl bg-slate-900 dark:bg-orange-600 hover:bg-orange-600 dark:hover:bg-orange-500 text-white text-xs sm:text-sm font-semibold transition cursor-pointer">
                Simpan Program Kursus
            </button>
        </form>

        <!-- Buka Jadwal Kelas Baru -->
        <form method="POST" action="{{ route('admin.classes.store') }}"
              class="bg-white dark:bg-[#0F172A] rounded-2xl border border-slate-200/90 dark:border-slate-800 p-5 sm:p-6 shadow-xs space-y-4">
            @csrf
            <div class="flex items-center gap-2.5 pb-3 border-b border-slate-200/80 dark:border-slate-800">
                <div class="w-8 h-8 rounded-lg bg-blue-500/15 text-blue-600 dark:text-blue-400 flex items-center justify-center">
                    <i data-lucide="calendar-plus" class="w-4 h-4"></i>
                </div>
                <div>
                    <h2 class="font-bold text-sm text-slate-900 dark:text-white">Buka Jadwal Kelas Baru</h2>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Pilih program, mentor, hari/jam, ruangan & kuota.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1.5">Program Kursus</label>
                    <select name="id_course" required
                            class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-[#131C31] border border-slate-300 dark:border-slate-700 text-xs text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">-- Pilih Program --</option>
                        @foreach($courses as $c)
                            <option value="{{ $c->id_course }}">{{ $c->nama_kursus }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300">Mentor Pengajar</label>
                        <a href="{{ route('admin.mentors') }}" class="text-[11px] font-semibold text-blue-600 dark:text-blue-400 hover:underline">+ Mentor Baru</a>
                    </div>
                    <select name="id_mentor" required
                            class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-[#131C31] border border-slate-300 dark:border-slate-700 text-xs text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">-- Pilih Mentor --</option>
                        @foreach($mentors as $m)
                            <option value="{{ $m->id_mentor }}">{{ $m->nama_mentor }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1.5">Nama Kelas</label>
                <input type="text" name="nama_kelas" required maxlength="100" placeholder="Contoh: Laravel Web Malam C"
                       class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-[#131C31] border border-slate-300 dark:border-slate-700 text-xs sm:text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <!-- Jadwal Hari & Jam Terstruktur -->
            <div>
                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1.5">Jadwal Hari & Jam</label>
                <input type="hidden" name="jadwal_hari_jam" :value="newJadwalValue">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <select x-model="newDay"
                            class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-[#131C31] border border-slate-300 dark:border-slate-700 text-xs text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        @foreach($dayOptions as $d)
                            <option value="{{ $d }}">{{ $d }}</option>
                        @endforeach
                    </select>
                    <select x-model="newTime"
                            class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-[#131C31] border border-slate-300 dark:border-slate-700 text-xs font-mono text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        @foreach($timeOptions as $t)
                            <option value="{{ $t }}">{{ $t }}</option>
                        @endforeach
                        <option value="__custom__">+ Jam lainnya...</option>
                    </select>
                </div>
                <input x-show="newTime === '__custom__'" x-cloak type="text" x-model="newTimeCustom" placeholder="Contoh: 18:30 - 20:30"
                       class="mt-2 w-full px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-[#131C31] border border-slate-300 dark:border-slate-700 text-xs font-mono text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                <p class="text-[10px] text-slate-400 mt-1">Tersimpan sebagai: <span class="font-mono text-slate-600 dark:text-slate-300" x-text="newJadwalValue"></span></p>
            </div>

            <!-- Ruangan Dropdown + Kapasitas -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1.5">Ruangan</label>
                    <input type="hidden" name="ruangan" :value="newRoomValue">
                    <select x-model="newRoom"
                            class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-[#131C31] border border-slate-300 dark:border-slate-700 text-xs text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <template x-for="r in roomOptions" :key="r">
                            <option :value="r" x-text="r"></option>
                        </template>
                        <option value="__custom__">+ Ruangan lainnya...</option>
                    </select>
                    <input x-show="newRoom === '__custom__'" x-cloak type="text" x-model="newRoomCustom" :required="newRoom === '__custom__'" maxlength="80"
                           placeholder="Ketik nama ruangan baru"
                           class="mt-2 w-full px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-[#131C31] border border-slate-300 dark:border-slate-700 text-xs text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1.5">Kapasitas Maks</label>
                    <input type="number" name="kapasitas_maks" required min="1" max="200" value="10"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-[#131C31] border border-slate-300 dark:border-slate-700 text-xs font-mono text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
            </div>

            <button type="submit"
                    class="w-full py-2.5 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs sm:text-sm font-semibold transition cursor-pointer">
                Simpan Jadwal Kelas
            </button>
        </form>
    </div>

    <!-- Tabel Program Kursus -->
    <div class="bg-white dark:bg-[#0F172A] rounded-2xl border border-slate-200/90 dark:border-slate-800 overflow-hidden shadow-xs">
        <div class="p-5 border-b border-slate-200/80 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 class="font-bold text-sm sm:text-base text-slate-900 dark:text-white">Daftar Program Kursus ({{ count($courseItems) }})</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Perubahan biaya/nama program otomatis tersinkron ke Kasir & Laporan.</p>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-slate-50/90 dark:bg-slate-900/60 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 border-b border-slate-200/80 dark:border-slate-800">
                    <tr>
                        <th class="px-4 py-3">Program Kursus</th>
                        <th class="px-4 py-3">Durasi</th>
                        <th class="px-4 py-3">Biaya</th>
                        <th class="px-4 py-3">Kelas</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80 text-xs">
                    <template x-if="courses.length === 0">
                        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">Belum ada program kursus.</td></tr>
                    </template>
                    <template x-for="c in courses" :key="c.id_course">
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900 dark:text-white" x-text="c.nama_kursus"></div>
                                <div class="text-[11px] text-slate-500 dark:text-slate-400 line-clamp-1 max-w-md" x-text="c.deskripsi || '-'"></div>
                            </td>
                            <td class="px-4 py-3 font-mono whitespace-nowrap" x-text="c.durasi_pertemuan + ' Sesi'"></td>
                            <td class="px-4 py-3 font-mono font-bold text-slate-900 dark:text-white whitespace-nowrap tabular-nums"
                                x-text="'Rp ' + Number(c.biaya_kursus).toLocaleString('id-ID')"></td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-700"
                                      x-text="c.total_kelas + ' Kelas'"></span>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button" @click="openEditCourse(c)"
                                            class="px-2.5 py-1.5 rounded-lg bg-amber-500/12 hover:bg-amber-500 text-amber-700 dark:text-amber-400 hover:text-white border border-amber-500/30 font-semibold transition cursor-pointer">
                                        Edit
                                    </button>
                                    <button type="button" @click="openDeleteCourse(c)"
                                            class="px-2.5 py-1.5 rounded-lg border font-semibold transition"
                                            :class="c.total_kelas > 0
                                                ? 'bg-slate-100 dark:bg-slate-900 text-slate-400 border-slate-200 dark:border-slate-800 cursor-not-allowed'
                                                : 'bg-rose-600/12 hover:bg-rose-600 text-rose-700 dark:text-rose-400 hover:text-white border-rose-600/30 cursor-pointer'"
                                            :disabled="c.total_kelas > 0"
                                            :title="c.total_kelas > 0 ? 'Tidak bisa dihapus selama masih dipakai jadwal kelas' : 'Hapus Program Kursus'">
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Tabel Jadwal Kelas -->
    <div class="bg-white dark:bg-[#0F172A] rounded-2xl border border-slate-200/90 dark:border-slate-800 overflow-hidden shadow-xs">
        <div class="p-5 border-b border-slate-200/80 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="font-bold text-sm sm:text-base text-slate-900 dark:text-white">Daftar Jadwal Kelas ({{ count($classItems) }})</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Edit jadwal, ruangan, mentor, atau sesuaikan kapasitas kursi.</p>
            </div>
            <div class="relative w-full sm:w-64">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                <input type="text" x-model="classSearch" placeholder="Cari kelas, mentor, ruang..."
                       class="w-full pl-9 pr-3 py-2 rounded-xl bg-slate-50 dark:bg-[#131C31] border border-slate-300 dark:border-slate-700 text-xs text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-slate-50/90 dark:bg-slate-900/60 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 border-b border-slate-200/80 dark:border-slate-800">
                    <tr>
                        <th class="px-4 py-3">Kelas & Program</th>
                        <th class="px-4 py-3">Mentor</th>
                        <th class="px-4 py-3">Jadwal & Ruangan</th>
                        <th class="px-4 py-3">Kuota Aktif</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80 text-xs">
                    <template x-if="filteredClasses.length === 0">
                        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">Tidak ada jadwal kelas yang cocok.</td></tr>
                    </template>
                    <template x-for="cls in filteredClasses" :key="cls.id_class">
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900 dark:text-white" x-text="cls.nama_kelas"></div>
                                <div class="text-[11px] text-orange-600 dark:text-orange-400 font-medium" x-text="cls.nama_kursus"></div>
                            </td>
                            <td class="px-4 py-3 font-medium text-slate-800 dark:text-slate-200 whitespace-nowrap" x-text="cls.nama_mentor"></td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-slate-800 dark:text-slate-200" x-text="cls.jadwal_hari_jam"></div>
                                <div class="text-[11px] font-mono text-slate-500 dark:text-slate-400" x-text="cls.ruangan"></div>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <div class="font-mono font-bold text-slate-900 dark:text-white tabular-nums"
                                     x-text="cls.terisi + ' / ' + cls.kapasitas_maks + ' terisi'"></div>
                                <div class="text-[10px] font-semibold"
                                     :class="cls.sisa_kuota > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'"
                                     x-text="cls.sisa_kuota > 0 ? 'Sisa ' + cls.sisa_kuota + ' kursi' : 'Penuh'"></div>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button" @click="openEditClass(cls)"
                                            class="px-2.5 py-1.5 rounded-lg bg-amber-500/12 hover:bg-amber-500 text-amber-700 dark:text-amber-400 hover:text-white border border-amber-500/30 font-semibold transition cursor-pointer">
                                        Edit
                                    </button>
                                    <button type="button" @click="openDeleteClass(cls)"
                                            class="px-2.5 py-1.5 rounded-lg border font-semibold transition"
                                            :class="cls.total_riwayat > 0
                                                ? 'bg-slate-100 dark:bg-slate-900 text-slate-400 border-slate-200 dark:border-slate-800 cursor-not-allowed'
                                                : 'bg-rose-600/12 hover:bg-rose-600 text-rose-700 dark:text-rose-400 hover:text-white border-rose-600/30 cursor-pointer'"
                                            :disabled="cls.total_riwayat > 0"
                                            :title="cls.total_riwayat > 0 ? 'Tidak bisa dihapus karena sudah ada ' + cls.total_riwayat + ' riwayat pendaftaran' : 'Hapus Jadwal Kelas'">
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Edit Program Kursus -->
    <div x-show="editCourseModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div @click="editCourseModal = false" class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs"></div>
        <div class="relative w-full max-w-md rounded-2xl bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-700 p-6 shadow-2xl z-10">
            <h3 class="text-base font-bold text-slate-900 dark:text-white">Edit Program Kursus</h3>
            <form :action="editCourse.update_url" method="POST" class="mt-4 space-y-3.5">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Nama Program</label>
                    <input type="text" name="edit_nama_kursus" x-model="editCourse.nama_kursus" required maxlength="120"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-[#131C31] border border-slate-300 dark:border-slate-700 text-xs sm:text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Durasi (Sesi)</label>
                        <input type="number" name="edit_durasi_pertemuan" x-model.number="editCourse.durasi_pertemuan" required min="1" max="200"
                               class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-[#131C31] border border-slate-300 dark:border-slate-700 text-xs font-mono text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Biaya (Rp)</label>
                        <input type="number" name="edit_biaya_kursus" x-model.number="editCourse.biaya_kursus" required min="0"
                               class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-[#131C31] border border-slate-300 dark:border-slate-700 text-xs font-mono text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Deskripsi</label>
                    <textarea name="edit_deskripsi" x-model="editCourse.deskripsi" rows="3" maxlength="1000"
                              class="w-full px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-[#131C31] border border-slate-300 dark:border-slate-700 text-xs text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                </div>
                <div class="pt-2 flex justify-end gap-2">
                    <button type="button" @click="editCourseModal = false"
                            class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 text-xs font-semibold text-slate-700 dark:text-slate-300 cursor-pointer">Batal</button>
                    <button type="submit"
                            class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-semibold cursor-pointer">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Hapus Program Kursus -->
    <div x-show="deleteCourseModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div @click="deleteCourseModal = false" class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs"></div>
        <div class="relative w-full max-w-sm rounded-2xl bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-700 p-6 shadow-2xl z-10">
            <h3 class="text-base font-bold text-slate-900 dark:text-white">Hapus Program Kursus?</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1.5">
                Program <span class="font-bold text-slate-900 dark:text-white" x-text="deleteTarget.nama_kursus"></span> akan dihapus permanen.
            </p>
            <form :action="deleteTarget.delete_url" method="POST" class="mt-5 flex justify-end gap-2">
                @csrf
                @method('DELETE')
                <button type="button" @click="deleteCourseModal = false"
                        class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 text-xs font-semibold text-slate-700 dark:text-slate-300 cursor-pointer">Batal</button>
                <button type="submit"
                        class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-semibold cursor-pointer">Ya, Hapus</button>
            </form>
        </div>
    </div>

    <!-- Modal Edit Jadwal Kelas -->
    <div x-show="editClassModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div @click="editClassModal = false" class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs"></div>
        <div class="relative w-full max-w-md rounded-2xl bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-700 p-6 shadow-2xl z-10">
            <h3 class="text-base font-bold text-slate-900 dark:text-white">Edit Jadwal Kelas</h3>
            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                Peserta aktif saat ini: <span class="font-mono font-bold text-slate-800 dark:text-slate-200" x-text="editClass.terisi + ' orang'"></span>
            </p>
            <form :action="editClass.update_url" method="POST" class="mt-4 space-y-3.5">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Program Kursus</label>
                    <select name="edit_id_course" x-model="editClass.id_course" required
                            class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-[#131C31] border border-slate-300 dark:border-slate-700 text-xs text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        @foreach($courses as $c)
                            <option value="{{ $c->id_course }}">{{ $c->nama_kursus }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Mentor Pengajar</label>
                    <select name="edit_id_mentor" x-model="editClass.id_mentor" required
                            class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-[#131C31] border border-slate-300 dark:border-slate-700 text-xs text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        @foreach($mentors as $m)
                            <option value="{{ $m->id_mentor }}">{{ $m->nama_mentor }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Nama Kelas</label>
                    <input type="text" name="edit_nama_kelas" x-model="editClass.nama_kelas" required maxlength="100"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-[#131C31] border border-slate-300 dark:border-slate-700 text-xs text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Jadwal Hari & Jam</label>
                    <input type="text" name="edit_jadwal_hari_jam" x-model="editClass.jadwal_hari_jam" required maxlength="120"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-[#131C31] border border-slate-300 dark:border-slate-700 text-xs text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div class="col-span-2">
                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Ruangan</label>
                        <select x-model="editClassRoomChoice" @change="if(editClassRoomChoice !== '__custom__') editClass.ruangan = editClassRoomChoice"
                                class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-[#131C31] border border-slate-300 dark:border-slate-700 text-xs text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <template x-for="r in roomOptions" :key="r">
                                <option :value="r" x-text="r"></option>
                            </template>
                            <option value="__custom__">+ Ruangan lainnya...</option>
                        </select>
                        <input x-show="editClassRoomChoice === '__custom__'" x-cloak type="text" name="edit_ruangan" x-model="editClass.ruangan" required maxlength="80"
                               class="mt-2 w-full px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-[#131C31] border border-slate-300 dark:border-slate-700 text-xs text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <template x-if="editClassRoomChoice !== '__custom__'">
                            <input type="hidden" name="edit_ruangan" :value="editClass.ruangan">
                        </template>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Kapasitas</label>
                        <input type="number" name="edit_kapasitas_maks" x-model.number="editClass.kapasitas_maks"
                               :min="editClass.terisi > 0 ? editClass.terisi : 1" max="200" required
                               class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-[#131C31] border border-slate-300 dark:border-slate-700 text-xs font-mono text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>
                <div class="pt-2 flex justify-end gap-2">
                    <button type="button" @click="editClassModal = false"
                            class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 text-xs font-semibold text-slate-700 dark:text-slate-300 cursor-pointer">Batal</button>
                    <button type="submit"
                            class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-semibold cursor-pointer">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Hapus Jadwal Kelas -->
    <div x-show="deleteClassModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div @click="deleteClassModal = false" class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs"></div>
        <div class="relative w-full max-w-sm rounded-2xl bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-700 p-6 shadow-2xl z-10">
            <h3 class="text-base font-bold text-slate-900 dark:text-white">Hapus Jadwal Kelas?</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1.5">
                Kelas <span class="font-bold text-slate-900 dark:text-white" x-text="deleteTarget.nama_kelas"></span> akan dihapus permanen.
            </p>
            <form :action="deleteTarget.delete_url" method="POST" class="mt-5 flex justify-end gap-2">
                @csrf
                @method('DELETE')
                <button type="button" @click="deleteClassModal = false"
                        class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 text-xs font-semibold text-slate-700 dark:text-slate-300 cursor-pointer">Batal</button>
                <button type="submit"
                        class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-semibold cursor-pointer">Ya, Hapus</button>
            </form>
        </div>
    </div>
</div>

<script>
    function adminCoursesPage(courses, classes, roomOptions) {
        return {
            courses: courses,
            classes: classes,
            roomOptions: roomOptions,
            classSearch: '',

            // State pilihan terstruktur untuk form Buka Jadwal Kelas Baru
            newDay: 'Selasa & Kamis',
            newTime: '19:00 - 21:00',
            newTimeCustom: '',
            newRoom: roomOptions[0] || 'Lab Komputer 1',
            newRoomCustom: '',

            editCourseModal: false,
            deleteCourseModal: false,
            editClassModal: false,
            deleteClassModal: false,
            editClassRoomChoice: '',
            editCourse: { id_course: '', nama_kursus: '', deskripsi: '', durasi_pertemuan: 1, biaya_kursus: 0, update_url: '' },
            editClass: { id_class: '', id_course: '', id_mentor: '', nama_kelas: '', jadwal_hari_jam: '', ruangan: '', kapasitas_maks: 1, terisi: 0, update_url: '' },
            deleteTarget: { nama_kursus: '', nama_kelas: '', delete_url: '' },

            get newJadwalValue() {
                const jam = this.newTime === '__custom__' ? this.newTimeCustom.trim() : this.newTime;
                return jam ? `${this.newDay}, ${jam}` : this.newDay;
            },
            get newRoomValue() {
                return this.newRoom === '__custom__' ? this.newRoomCustom.trim() : this.newRoom;
            },
            get filteredClasses() {
                const q = this.classSearch.trim().toLowerCase();
                if (!q) return this.classes;
                return this.classes.filter(c =>
                    c.nama_kelas.toLowerCase().includes(q) ||
                    c.nama_kursus.toLowerCase().includes(q) ||
                    c.nama_mentor.toLowerCase().includes(q) ||
                    c.ruangan.toLowerCase().includes(q)
                );
            },
            openEditCourse(c) {
                this.editCourse = { ...c };
                this.editCourseModal = true;
            },
            openDeleteCourse(c) {
                this.deleteTarget = { nama_kursus: c.nama_kursus, delete_url: c.delete_url };
                this.deleteCourseModal = true;
            },
            openEditClass(cls) {
                this.editClass = {
                    ...cls,
                    id_course: String(cls.id_course),
                    id_mentor: String(cls.id_mentor),
                };
                this.editClassRoomChoice = this.roomOptions.includes(cls.ruangan) ? cls.ruangan : '__custom__';
                this.editClassModal = true;
            },
            openDeleteClass(cls) {
                this.deleteTarget = { nama_kelas: cls.nama_kelas, delete_url: cls.delete_url };
                this.deleteClassModal = true;
            },
            closeAll() {
                this.editCourseModal = false;
                this.deleteCourseModal = false;
                this.editClassModal = false;
                this.deleteClassModal = false;
            }
        };
    }
</script>
@endsection