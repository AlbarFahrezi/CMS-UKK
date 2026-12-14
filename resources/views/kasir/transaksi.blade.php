@extends('layouts.app')

@section('title', 'Registrasi & Kasir')

@section('content')
@php $firstClass = $classes->first(); @endphp

<div x-data="{
    mode: 'existing',
    studentId: '',
    studentName: '',
    newNama: '',
    newHp: '',
    className: '{{ $firstClass->nama_kelas ?? '' }}',
    courseName: '{{ $firstClass->nama_kursus ?? '' }}',
    jadwal: '{{ $firstClass->jadwal_hari_jam ?? '' }}',
    sisaKuota: {{ $firstClass->sisa_kuota ?? 0 }},
    biaya: {{ $firstClass->biaya_kursus ?? 0 }},
    bayar: {{ $firstClass->biaya_kursus ?? 0 }},
    searchNota: '',
    pilihKelas(e) {
        const opt = e.target.selectedOptions[0];
        this.biaya = Number(opt.dataset.biaya || 0);
        this.bayar = this.biaya;
        this.className = opt.dataset.kelas || '';
        this.courseName = opt.dataset.kursus || '';
        this.jadwal = opt.dataset.jadwal || '';
        this.sisaKuota = Number(opt.dataset.sisa || 0);
    },
    pilihPeserta(e) {
        const opt = e.target.selectedOptions[0];
        this.studentName = opt.value ? opt.dataset.nama : '';
    }
}">
    <div class="mb-6">
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Registrasi Peserta & Pembayaran Tunai</h1>
        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">Pilih peserta dan jadwal kelas untuk memproses pendaftaran sekaligus menerbitkan bukti bayar resmi.</p>
    </div>

    <div class="grid lg:grid-cols-12 gap-6 mb-8">
        <!-- Form Pendaftaran -->
        <div class="lg:col-span-7 bg-white dark:bg-[#0F172A] p-6 rounded-xl border border-slate-200/90 dark:border-slate-800 shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
            <form method="POST" action="{{ route('kasir.transaksi.store') }}" class="space-y-5 text-sm">
                @csrf

                <div>
                    <div class="flex items-center justify-between mb-2">
                        <label class="text-xs font-bold text-slate-700 dark:text-slate-300">1. Identitas Peserta</label>
                        <div class="inline-flex rounded-lg bg-slate-100 dark:bg-slate-800 p-0.5 text-xs font-medium">
                            <button type="button" @click="mode = 'existing'; newNama = ''; newHp = ''"
                                    :class="mode === 'existing' ? 'bg-white dark:bg-slate-900 text-slate-900 dark:text-white shadow-2xs font-semibold' : 'text-slate-500 dark:text-slate-400'"
                                    class="px-2.5 py-1 rounded-md transition">Peserta Lama</button>
                            <button type="button" @click="mode = 'new'; studentId = ''; studentName = ''"
                                    :class="mode === 'new' ? 'bg-white dark:bg-slate-900 text-slate-900 dark:text-white shadow-2xs font-semibold' : 'text-slate-500 dark:text-slate-400'"
                                    class="px-2.5 py-1 rounded-md transition">+ Peserta Baru</button>
                        </div>
                    </div>

                    <div x-show="mode === 'existing'">
                        <select name="id_student" x-model="studentId" @change="pilihPeserta($event)"
                                class="w-full px-3.5 py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600 text-xs sm:text-sm">
                            <option value="">-- Pilih Nama Peserta Terdaftar --</option>
                            @foreach($students as $s)
                                <option value="{{ $s->id_student }}" data-nama="{{ $s->nama_peserta }}">{{ $s->nama_peserta }} ({{ $s->no_hp }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div x-show="mode === 'new'" x-cloak class="grid sm:grid-cols-2 gap-3 p-4 rounded-lg bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700">
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Nama Lengkap Peserta</label>
                            <input type="text" name="new_nama" x-model="newNama" placeholder="Nama lengkap" class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Nomor HP / WhatsApp</label>
                            <input type="text" name="new_hp" x-model="newHp" placeholder="0812..." class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs">
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">2. Pilih Jadwal Kelas</label>
                    <select name="id_class" required @change="pilihKelas($event)"
                            class="w-full px-3.5 py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 font-medium focus:outline-none focus:ring-2 focus:ring-blue-600 text-xs sm:text-sm">
                        @foreach($classes as $cls)
                            <option value="{{ $cls->id_class }}"
                                    data-biaya="{{ $cls->biaya_kursus }}"
                                    data-kelas="{{ $cls->nama_kelas }}"
                                    data-kursus="{{ $cls->nama_kursus }}"
                                    data-jadwal="{{ $cls->jadwal_hari_jam }}"
                                    data-sisa="{{ $cls->sisa_kuota }}">
                                {{ $cls->nama_kelas }} — {{ $cls->nama_kursus }} (Sisa Kuota: {{ $cls->sisa_kuota }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                        <label class="text-xs font-bold text-slate-700 dark:text-slate-300">3. Nominal Tunai Diterima (Rp)</label>
                        <div class="flex gap-1.5 text-[11px] font-semibold">
                            <button type="button" @click="bayar = biaya" class="px-2.5 py-1 rounded-md bg-blue-50 dark:bg-blue-950 text-blue-700 dark:text-blue-300 hover:bg-blue-100">Uang Pas</button>
                            <button type="button" @click="bayar = 1000000" class="px-2.5 py-1 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-mono">1.000.000</button>
                            <button type="button" @click="bayar = 1500000" class="px-2.5 py-1 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-mono">1.500.000</button>
                            <button type="button" @click="bayar = 2000000" class="px-2.5 py-1 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-mono">2.000.000</button>
                        </div>
                    </div>
                    <input type="number" name="uang_bayar" x-model.number="bayar" required
                           class="w-full px-3.5 py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 font-mono text-base font-bold text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-600">
                </div>

                <button type="submit" class="w-full py-2.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold text-sm transition-colors">
                    Proses Pendaftaran & Terbitkan Nota
                </button>
            </form>
        </div>

        <!-- Ringkasan Pembayaran -->
        <div class="lg:col-span-5 bg-white dark:bg-[#0F172A] p-6 rounded-xl border border-slate-200/90 dark:border-slate-800 flex flex-col justify-between shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
            <div>
                <div class="flex items-center justify-between pb-4 border-b border-slate-100 dark:border-slate-800 mb-4">
                    <h2 class="font-bold text-slate-900 dark:text-white text-sm">Ringkasan Pendaftaran</h2>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold"
                          :class="sisaKuota > 0 ? 'bg-emerald-50 dark:bg-emerald-950/80 text-emerald-700 dark:text-emerald-300' : 'bg-rose-50 dark:bg-rose-950/80 text-rose-700 dark:text-rose-300'"
                          x-text="sisaKuota > 0 ? 'Tersedia (' + sisaKuota + ' kursi)' : 'Kelas Penuh'"></span>
                </div>

                <div class="space-y-3 text-xs">
                    <div class="flex justify-between gap-4">
                        <span class="text-slate-500 dark:text-slate-400">Nama Peserta</span>
                        <span class="font-semibold text-slate-900 dark:text-white text-right" x-text="mode === 'new' ? (newNama || '-') : (studentName || '-')"></span>
                    </div>
                    <div class="flex justify-between gap-4">
                        <span class="text-slate-500 dark:text-slate-400">Program Kursus</span>
                        <span class="font-semibold text-blue-600 dark:text-blue-400 text-right" x-text="courseName"></span>
                    </div>
                    <div class="flex justify-between gap-4">
                        <span class="text-slate-500 dark:text-slate-400">Kelas & Jadwal</span>
                        <span class="font-medium text-slate-800 dark:text-slate-200 text-right" x-text="className + ' • ' + jadwal"></span>
                    </div>
                </div>
            </div>

            <div class="mt-6 pt-4 border-t border-slate-100 dark:border-slate-800 space-y-2.5 text-xs">
                <div class="flex justify-between">
                    <span class="text-slate-500 dark:text-slate-400">Total Tagihan</span>
                    <span class="font-mono font-bold text-slate-900 dark:text-white tabular-nums" x-text="'Rp ' + biaya.toLocaleString('id-ID')"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500 dark:text-slate-400">Tunai Diterima</span>
                    <span class="font-mono font-medium text-slate-700 dark:text-slate-300 tabular-nums" x-text="'Rp ' + (bayar || 0).toLocaleString('id-ID')"></span>
                </div>
                <div class="p-3 rounded-lg bg-slate-50 dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 flex justify-between items-center">
                    <span class="font-semibold text-slate-700 dark:text-slate-300">Uang Kembalian</span>
                    <span class="font-mono text-sm font-bold tabular-nums"
                          :class="(bayar - biaya) < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400'"
                          x-text="(bayar - biaya) < 0 ? 'Nominal Kurang' : 'Rp ' + (bayar - biaya).toLocaleString('id-ID')"></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Riwayat Nota -->
    <div class="bg-white dark:bg-[#0F172A] rounded-xl border border-slate-200/90 dark:border-slate-800 overflow-hidden shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
        <div class="p-5 border-b border-slate-200/80 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <h2 class="font-bold text-slate-900 dark:text-white text-sm">Riwayat Nota Pembayaran</h2>
            <div class="relative">
                <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                <input type="text" x-model="searchNota" placeholder="Cari no. nota atau peserta..."
                       class="pl-8 pr-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-xs focus:outline-none focus:ring-2 focus:ring-blue-600">
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50/90 dark:bg-slate-900/60 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 border-b border-slate-200/80 dark:border-slate-800">
                    <tr>
                        <th class="px-5 py-3">No. Nota</th>
                        <th class="px-5 py-3">Peserta</th>
                        <th class="px-5 py-3">Program & Kelas</th>
                        <th class="px-5 py-3 whitespace-nowrap">Total Tunai</th>
                        <th class="px-5 py-3 text-right">Bukti</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                    @foreach($transactions as $t)
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40"
                            x-show="'{{ strtolower($t->nomor_unik . ' ' . $t->nama_peserta . ' ' . $t->nama_kelas) }}'.includes(searchNota.toLowerCase())">
                            <td class="px-5 py-3.5 font-mono text-xs font-semibold text-blue-600 dark:text-blue-400 whitespace-nowrap">{{ $t->nomor_unik }}</td>
                            <td class="px-5 py-3.5 font-semibold text-slate-900 dark:text-white">{{ $t->nama_peserta }}</td>
                            <td class="px-5 py-3.5 text-xs">
                                <div class="font-medium text-slate-800 dark:text-slate-200">{{ $t->nama_kursus }}</div>
                                <div class="text-slate-400">{{ $t->nama_kelas }}</div>
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs font-semibold text-emerald-600 dark:text-emerald-400 tabular-nums whitespace-nowrap">
                                Rp {{ number_format($t->total_tagihan, 0, ',', '.') }}
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <a href="{{ route('kasir.nota', $t->nomor_unik) }}" target="_blank"
                                   class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md border border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 text-xs font-semibold text-slate-700 dark:text-slate-200">
                                    <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                                    <span>Cetak Nota</span>
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection