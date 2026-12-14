@extends('layouts.app')

@section('title', 'Program & Jadwal Kelas')

@section('content')
@php
    $avgBiaya = $courses->count() > 0 ? $courses->avg('biaya_kursus') : 0;
    $totalKursi = $classes->sum('kapasitas_maks');
@endphp

<div x-data="{ tab: 'courses', editModal: false, editCourse: {}, searchCourse: '' }">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Program Kursus & Jadwal Kelas</h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">Kelola paket kurikulum, biaya pendidikan, dan alokasi ruangan belajar.</p>
        </div>
        <div class="inline-flex rounded-lg bg-slate-200/80 dark:bg-slate-800 p-0.5 text-xs font-medium self-start sm:self-auto">
            <button type="button" @click="tab = 'courses'"
                    :class="tab === 'courses' ? 'bg-white dark:bg-slate-900 text-slate-900 dark:text-white shadow-2xs font-semibold' : 'text-slate-600 dark:text-slate-400'"
                    class="px-3.5 py-1.5 rounded-md transition">Program Kursus ({{ $courses->count() }})</button>
            <button type="button" @click="tab = 'classes'"
                    :class="tab === 'classes' ? 'bg-white dark:bg-slate-900 text-slate-900 dark:text-white shadow-2xs font-semibold' : 'text-slate-600 dark:text-slate-400'"
                    class="px-3.5 py-1.5 rounded-md transition">Jadwal Kelas ({{ $classes->count() }})</button>
        </div>
    </div>

    <!-- Unified Metric Strip -->
    <div class="bg-white dark:bg-[#0F172A] rounded-xl border border-slate-200/90 dark:border-slate-800 grid grid-cols-1 sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-slate-200/90 dark:divide-slate-800 mb-6 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
        <div class="p-4 sm:p-5">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Program Kursus</div>
            <div class="text-xl font-bold text-slate-900 dark:text-white mt-1 tabular-nums">{{ $courses->count() }} <span class="text-xs font-normal text-slate-400">Paket Aktif</span></div>
        </div>
        <div class="p-4 sm:p-5">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Batch & Kapasitas</div>
            <div class="text-xl font-bold text-slate-900 dark:text-white mt-1 tabular-nums">{{ $classes->count() }} Kelas <span class="text-xs font-normal text-slate-400">({{ $totalKursi }} Kursi)</span></div>
        </div>
        <div class="p-4 sm:p-5">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Rata-rata Biaya Paket</div>
            <div class="font-mono text-lg sm:text-xl font-bold text-emerald-600 dark:text-emerald-400 mt-1 tabular-nums">Rp {{ number_format($avgBiaya, 0, ',', '.') }}</div>
        </div>
    </div>

    <!-- Tab Program Kursus -->
    <div x-show="tab === 'courses'" class="grid lg:grid-cols-12 gap-6">
        <div class="lg:col-span-4 bg-white dark:bg-[#0F172A] p-6 rounded-xl border border-slate-200/90 dark:border-slate-800 h-fit shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
            <h2 class="font-bold text-slate-900 dark:text-white text-sm mb-4">Tambah Program Baru</h2>
            <form method="POST" action="{{ route('admin.courses.store') }}" class="space-y-3.5 text-sm">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Nama Program Kursus</label>
                    <input type="text" name="nama_kursus" required placeholder="Contoh: Backend Golang & REST API"
                           class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-600 text-xs sm:text-sm">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Pertemuan</label>
                        <input type="number" name="durasi_pertemuan" value="10" min="1" required
                               class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 font-mono text-xs sm:text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Biaya (Rp)</label>
                        <input type="number" name="biaya_kursus" required placeholder="1400000"
                               class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 font-mono text-xs sm:text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Deskripsi Silabus</label>
                    <textarea name="deskripsi" rows="3" placeholder="Ringkasan materi yang dipelajari peserta..."
                              class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 focus:bg-white dark:focus:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-600 text-xs sm:text-sm"></textarea>
                </div>
                <button type="submit" class="w-full py-2.5 rounded-lg bg-slate-900 dark:bg-blue-600 hover:bg-blue-600 dark:hover:bg-blue-500 text-white font-semibold text-xs transition-colors">
                    Simpan Program Kursus
                </button>
            </form>
        </div>

        <div class="lg:col-span-8 bg-white dark:bg-[#0F172A] rounded-xl border border-slate-200/90 dark:border-slate-800 overflow-hidden shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
            <div class="p-5 border-b border-slate-200/80 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <h2 class="font-bold text-slate-900 dark:text-white text-sm">Daftar Program Kursus</h2>
                <div class="relative">
                    <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                    <input type="text" x-model="searchCourse" placeholder="Cari program..."
                           class="pl-8 pr-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-xs focus:outline-none focus:ring-2 focus:ring-blue-600">
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50/90 dark:bg-slate-900/60 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 border-b border-slate-200/80 dark:border-slate-800">
                        <tr>
                            <th class="px-5 py-3">Nama Kursus</th>
                            <th class="px-5 py-3 whitespace-nowrap">Durasi</th>
                            <th class="px-5 py-3 whitespace-nowrap">Biaya</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                        @foreach($courses as $c)
                            <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition-colors"
                                x-show="'{{ strtolower($c->nama_kursus . ' ' . $c->deskripsi) }}'.includes(searchCourse.toLowerCase())">
                                <td class="px-5 py-3.5">
                                    <div class="font-semibold text-slate-900 dark:text-white">{{ $c->nama_kursus }}</div>
                                    <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 line-clamp-1">{{ $c->deskripsi ?: 'Program pelatihan tatap muka' }}</div>
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap text-xs font-medium text-slate-600 dark:text-slate-300">
                                    {{ $c->durasi_pertemuan }} Pertemuan
                                </td>
                                <td class="px-5 py-3.5 font-mono text-xs font-semibold text-slate-900 dark:text-slate-100 tabular-nums whitespace-nowrap">
                                    Rp {{ number_format($c->biaya_kursus, 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button"
                                                @click="editCourse = {{ json_encode($c) }}; editModal = true"
                                                class="px-2.5 py-1 rounded-md border border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 text-xs font-semibold text-slate-700 dark:text-slate-200">
                                            Edit
                                        </button>
                                        <form method="POST" action="{{ route('admin.courses.destroy', $c->id_course) }}" onsubmit="return confirm('Yakin menghapus program kursus ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1 rounded-md bg-rose-50 dark:bg-rose-950/70 hover:bg-rose-100 text-rose-700 dark:text-rose-300 text-xs font-semibold">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Tab Jadwal Kelas -->
    <div x-show="tab === 'classes'" x-cloak class="grid lg:grid-cols-12 gap-6">
        <div class="lg:col-span-4 bg-white dark:bg-[#0F172A] p-6 rounded-xl border border-slate-200/90 dark:border-slate-800 h-fit shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
            <h2 class="font-bold text-slate-900 dark:text-white text-sm mb-4">Buka Jadwal Kelas Baru</h2>
            <form method="POST" action="{{ route('admin.classes.store') }}" class="space-y-3.5 text-sm">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Program Kursus</label>
                    <select name="id_course" required class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-xs sm:text-sm">
                        @foreach($courses as $c)
                            <option value="{{ $c->id_course }}">{{ $c->nama_kursus }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Mentor Pengajar</label>
                    <select name="id_mentor" required class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-xs sm:text-sm">
                        @foreach($mentors as $m)
                            <option value="{{ $m->id_mentor }}">{{ $m->nama_mentor }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Nama Kelas</label>
                        <input type="text" name="nama_kelas" required placeholder="Laravel Malam C" class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-xs sm:text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Kapasitas Maks</label>
                        <input type="number" name="kapasitas_maks" value="15" min="1" required class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 font-mono text-xs sm:text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Jadwal Hari & Jam</label>
                    <input type="text" name="jadwal_hari_jam" required placeholder="Senin & Kamis, 19:00" class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-xs sm:text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Ruangan</label>
                    <input type="text" name="ruangan" required placeholder="Lab Komputer 2" class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-xs sm:text-sm">
                </div>
                <button type="submit" class="w-full py-2.5 rounded-lg bg-slate-900 dark:bg-blue-600 hover:bg-blue-600 text-white font-semibold text-xs transition-colors">
                    Simpan Jadwal Kelas
                </button>
            </form>
        </div>

        <div class="lg:col-span-8 bg-white dark:bg-[#0F172A] rounded-xl border border-slate-200/90 dark:border-slate-800 overflow-hidden shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
            <div class="px-5 py-4 border-b border-slate-200/80 dark:border-slate-800 font-bold text-slate-900 dark:text-white text-sm">
                Jadwal Kelas Aktif
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50/90 dark:bg-slate-900/60 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 border-b border-slate-200/80 dark:border-slate-800">
                        <tr>
                            <th class="px-5 py-3">Nama Kelas</th>
                            <th class="px-5 py-3">Mentor</th>
                            <th class="px-5 py-3">Jadwal & Ruang</th>
                            <th class="px-5 py-3 whitespace-nowrap">Kapasitas</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                        @foreach($classes as $k)
                            <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                                <td class="px-5 py-3.5">
                                    <div class="font-semibold text-slate-900 dark:text-white">{{ $k->nama_kelas }}</div>
                                    <div class="text-xs text-slate-500 dark:text-slate-400">{{ $k->course->nama_kursus ?? '-' }}</div>
                                </td>
                                <td class="px-5 py-3.5 text-xs font-medium">{{ $k->mentor->nama_mentor ?? '-' }}</td>
                                <td class="px-5 py-3.5 text-xs">
                                    <div class="font-medium text-slate-800 dark:text-slate-200">{{ $k->jadwal_hari_jam }}</div>
                                    <div class="text-slate-400">{{ $k->ruangan }}</div>
                                </td>
                                <td class="px-5 py-3.5 font-mono text-xs font-semibold whitespace-nowrap">{{ $k->kapasitas_maks }} Kursi</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal Edit Program -->
    <div x-show="editModal" x-cloak class="fixed inset-0 z-50 bg-slate-950/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white dark:bg-[#0F172A] rounded-xl max-w-md w-full p-6 border border-slate-200 dark:border-slate-800 shadow-xl" @click.away="editModal = false">
            <h3 class="font-bold text-slate-900 dark:text-white text-base mb-4">Edit Program Kursus</h3>
            <form method="POST" :action="'/admin/courses/' + editCourse.id_course" class="space-y-3.5 text-sm">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Nama Program Kursus</label>
                    <input type="text" name="nama_kursus" x-model="editCourse.nama_kursus" required class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Durasi Pertemuan</label>
                        <input type="number" name="durasi_pertemuan" x-model="editCourse.durasi_pertemuan" required class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Biaya (Rp)</label>
                        <input type="number" name="biaya_kursus" x-model="editCourse.biaya_kursus" required class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 font-mono">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Deskripsi</label>
                    <textarea name="deskripsi" x-model="editCourse.deskripsi" rows="2" class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900"></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="editModal = false" class="px-4 py-2 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-semibold">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 text-white text-xs font-semibold">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection