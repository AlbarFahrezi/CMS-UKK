@extends('layouts.app')

@section('title', 'Registrasi & Kasir')

@section('content')
@php
    $classList = collect($classes ?? [])->map(function ($c) {
        return [
            'id' => $c->id_class,
            'nama_kelas' => $c->nama_kelas,
            'nama_kursus' => $c->nama_kursus,
            'jadwal' => $c->jadwal_hari_jam,
            'ruangan' => $c->ruangan ?? '-',
            'harga' => (int) ($c->biaya ?? $c->harga ?? $c->biaya_kursus ?? 0),
            'sisa_kuota' => (int) ($c->sisa_kuota ?? 0),
        ];
    })->values();

    $studentList = collect($students ?? [])->map(function ($s) {
        return [
            'id' => $s->id_student,
            'nama' => $s->nama_peserta,
            'no_hp' => $s->no_hp ?? '-',
        ];
    })->values();

    $trxList = collect($transactions ?? [])->map(function ($t) {
        $digits = preg_replace('/\D/', '', (string) ($t->no_hp ?? ''));
        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        }

        $pesanWa = "Halo *{$t->nama_peserta}*, berikut bukti pembayaran resmi kursus Anda di *CMS Course Management System*:\n\n"
                 . "• No. Nota: *{$t->nomor_unik}*\n"
                 . "• Program: *{$t->nama_kursus}*\n"
                 . "• Kelas: *{$t->nama_kelas}*\n"
                 . "• Jadwal: *{$t->jadwal_hari_jam}*\n"
                 . "• Total Lunas: *Rp " . number_format($t->total_tagihan, 0, ',', '.') . "*\n\n"
                 . "Simpan pesan ini sebagai tanda kepesertaan kelas resmi. Terima kasih!";

        return [
            'nomor_unik' => $t->nomor_unik,
            'tgl_bayar' => $t->tgl_bayar,
            'id_student' => $t->id_student ?? null,
            'id_enrollment' => $t->id_enrollment ?? null,
            'nama_peserta' => $t->nama_peserta,
            'no_hp' => $t->no_hp ?? '-',
            'nama_kursus' => $t->nama_kursus,
            'nama_kelas' => $t->nama_kelas,
            'status_pendaftaran' => $t->status_pendaftaran ?? 'aktif',
            'alasan_batal' => $t->alasan_batal ?? null,
            'total_tagihan' => (int) $t->total_tagihan,
            'nota_url' => route('kasir.nota', $t->nomor_unik),
            'edit_peserta_url' => !empty($t->id_student) ? route('kasir.peserta.update', $t->id_student) : '',
            'batal_url' => !empty($t->id_enrollment) ? route('kasir.transaksi.batal', $t->id_enrollment) : '',
            'wa_url' => strlen($digits) >= 10 ? ('https://wa.me/' . $digits . '?text=' . rawurlencode($pesanWa)) : '',
        ];
    })->values();
@endphp

<div class="mb-6">
    <h1 class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Registrasi Peserta & Pembayaran Tunai</h1>
    <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">Pilih peserta dan jadwal kelas untuk memproses pendaftaran, kelola koreksi data, atau batalkan pendaftaran aktif.</p>
</div>

<div x-data="kasirForm(@js($classList), @js($studentList))" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <!-- Kolom Kiri: Form Registrasi -->
    <form method="POST" action="{{ route('kasir.transaksi.store') }}" @submit="validateBeforeSubmit($event)"
          class="lg:col-span-7 bg-white dark:bg-[#0F172A] rounded-2xl border border-slate-200/90 dark:border-slate-800 p-5 sm:p-7 shadow-xs space-y-6">
        @csrf
        <input type="hidden" name="tipe_peserta" :value="mode">

        <!-- 1. Identitas Peserta -->
        <div>
            <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                <span class="text-xs sm:text-sm font-bold text-slate-900 dark:text-white">1. Identitas Peserta</span>
                <div class="inline-flex rounded-lg p-0.5 bg-slate-100 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-xs">
                    <button type="button" @click="setMode('lama')"
                            :class="mode === 'lama' ? 'bg-slate-800 dark:bg-slate-700 text-white shadow-xs' : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200'"
                            class="px-3 py-1.5 rounded-md font-semibold transition cursor-pointer">
                        Peserta Lama
                    </button>
                    <button type="button" @click="setMode('baru')"
                            :class="mode === 'baru' ? 'bg-slate-800 dark:bg-slate-700 text-white shadow-xs' : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200'"
                            class="px-3 py-1.5 rounded-md font-semibold transition cursor-pointer">
                        + Peserta Baru
                    </button>
                </div>
            </div>

            <!-- Form Peserta Baru -->
            <div x-show="mode === 'baru'" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1.5">Nama Lengkap Peserta</label>
                    <input type="text" name="nama_peserta" x-model="namaPeserta" :required="mode === 'baru'"
                           placeholder="Nama lengkap"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-[#131C31] border border-slate-300 dark:border-slate-700 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition">
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300">Nomor HP / WhatsApp</label>
                        <span class="text-[11px] font-mono tabular-nums"
                              :class="digitCount >= 12 ? 'text-emerald-600 dark:text-emerald-400 font-semibold' : 'text-slate-400'"
                              x-text="digitCount + '/12+ digit'"></span>
                    </div>
                    <input type="text"
                           name="no_hp"
                           x-model="noHp"
                           @input="handlePhoneInput($event)"
                           inputmode="numeric"
                           autocomplete="off"
                           maxlength="16"
                           :required="mode === 'baru'"
                           placeholder="0822-6233-xxxx"
                           :class="phoneError
                               ? 'border-rose-500 focus:ring-rose-500 focus:border-rose-500'
                               : (digitCount >= 12
                                   ? 'border-emerald-500/70 focus:ring-emerald-500 focus:border-emerald-500'
                                   : 'border-slate-300 dark:border-slate-700 focus:ring-blue-500 focus:border-blue-500')"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-[#131C31] border text-sm font-mono tracking-wide text-slate-900 dark:text-white focus:outline-none focus:ring-2 transition">

                    <div class="mt-1.5 text-[11px] leading-tight">
                        <template x-if="phoneError">
                            <span class="text-rose-600 dark:text-rose-400 font-medium" x-text="phoneError"></span>
                        </template>
                        <template x-if="!phoneError && digitCount > 0 && digitCount < 12">
                            <span class="text-amber-600 dark:text-amber-400">
                                Kurang <span class="font-bold" x-text="12 - digitCount"></span> digit lagi (minimal 12 angka).
                            </span>
                        </template>
                        <template x-if="!phoneError && digitCount >= 12">
                            <span class="text-emerald-600 dark:text-emerald-400 font-medium">✓ Format nomor WhatsApp valid</span>
                        </template>
                        <template x-if="!phoneError && digitCount === 0">
                            <span class="text-slate-400">Otomatis tanda hubung (-) tiap 4 digit, minimal 12 angka.</span>
                        </template>
                    </div>
                </div>
            </div>

            <!-- Form Peserta Lama -->
            <div x-show="mode === 'lama'" x-cloak>
                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1.5">Pilih Peserta Terdaftar</label>
                <select name="id_student" x-model="selectedStudentId" :required="mode === 'lama'"
                        class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-[#131C31] border border-slate-300 dark:border-slate-700 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">-- Pilih nama peserta --</option>
                    <template x-for="st in students" :key="st.id">
                        <option :value="st.id" x-text="st.nama + ' (' + st.no_hp + ')'"></option>
                    </template>
                </select>
                <p class="mt-1.5 text-[11px] text-slate-400">Sistem otomatis menolak jika peserta masih terdaftar aktif di kelas yang dipilih.</p>
            </div>
        </div>

        <!-- 2. Pilih Jadwal Kelas -->
        <div>
            <label class="block text-xs sm:text-sm font-bold text-slate-900 dark:text-white mb-2.5">2. Pilih Jadwal Kelas</label>
            <select name="id_class" x-model="selectedClassId" @change="syncDefaultCash()" required
                    class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-[#131C31] border border-slate-300 dark:border-slate-700 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                <template x-for="cls in classes" :key="cls.id">
                    <option :value="cls.id"
                            :disabled="cls.sisa_kuota <= 0"
                            x-text="cls.nama_kelas + ' — ' + cls.nama_kursus + ' (Sisa Kuota: ' + cls.sisa_kuota + ')'"></option>
                </template>
            </select>
        </div>

        <!-- 3. Nominal Tunai Diterima -->
        <div>
            <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5">
                <label class="text-xs sm:text-sm font-bold text-slate-900 dark:text-white">3. Nominal Tunai Diterima (Rp)</label>
                <div class="flex flex-wrap items-center gap-1.5 text-xs">
                    <button type="button" @click="uangBayar = activeClass.harga"
                            class="px-2.5 py-1 rounded-lg bg-blue-600/15 text-blue-600 dark:text-blue-400 border border-blue-500/30 font-semibold hover:bg-blue-600 hover:text-white transition cursor-pointer">
                        Uang Pas
                    </button>
                    <button type="button" @click="uangBayar = 1000000"
                            class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700 font-mono text-[11px] hover:border-blue-500 transition cursor-pointer">
                        1.000.000
                    </button>
                    <button type="button" @click="uangBayar = 1500000"
                            class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700 font-mono text-[11px] hover:border-blue-500 transition cursor-pointer">
                        1.500.000
                    </button>
                    <button type="button" @click="uangBayar = 2000000"
                            class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700 font-mono text-[11px] hover:border-blue-500 transition cursor-pointer">
                        2.000.000
                    </button>
                </div>
            </div>

            <input type="number" name="uang_bayar" x-model.number="uangBayar" :min="activeClass.harga" required
                   class="w-full px-4 py-3 rounded-xl bg-slate-50 dark:bg-[#131C31] border border-slate-300 dark:border-slate-700 font-mono text-base font-bold text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500 tabular-nums">
        </div>

        <button type="submit"
                :disabled="activeClass.sisa_kuota <= 0 || uangBayar < activeClass.harga"
                class="w-full py-3 rounded-xl bg-blue-600 hover:bg-blue-500 disabled:bg-slate-400 dark:disabled:bg-slate-800 disabled:text-slate-200 dark:disabled:text-slate-500 text-white font-semibold text-sm transition cursor-pointer disabled:cursor-not-allowed">
            Proses Pendaftaran & Terbitkan Nota
        </button>
    </form>

    <!-- Kolom Kanan: Ringkasan Pendaftaran -->
    <div class="lg:col-span-5 bg-white dark:bg-[#0F172A] rounded-2xl border border-slate-200/90 dark:border-slate-800 p-5 sm:p-6 shadow-xs">
        <div class="flex items-center justify-between gap-2 pb-4 border-b border-slate-200/80 dark:border-slate-800">
            <h2 class="font-bold text-sm sm:text-base text-slate-900 dark:text-white">Ringkasan Pendaftaran</h2>
            <span class="px-2.5 py-1 rounded-full text-[11px] font-bold"
                  :class="activeClass.sisa_kuota > 0
                      ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-400 border border-emerald-500/30'
                      : 'bg-rose-500/15 text-rose-700 dark:text-rose-400 border border-rose-500/30'"
                  x-text="activeClass.sisa_kuota > 0 ? 'Tersedia (' + activeClass.sisa_kuota + ' kursi)' : 'Kuota Penuh'"></span>
        </div>

        <div class="py-4 space-y-3 text-xs">
            <div class="flex justify-between gap-4">
                <span class="text-slate-500 dark:text-slate-400">Nama Peserta</span>
                <span class="font-bold text-slate-900 dark:text-white text-right" x-text="displayNama"></span>
            </div>
            <div class="flex justify-between gap-4">
                <span class="text-slate-500 dark:text-slate-400">Nomor WhatsApp</span>
                <span class="font-mono font-semibold text-slate-800 dark:text-slate-200 text-right" x-text="displayHp"></span>
            </div>
            <div class="flex justify-between gap-4">
                <span class="text-slate-500 dark:text-slate-400">Program Kursus</span>
                <span class="font-semibold text-blue-600 dark:text-blue-400 text-right" x-text="activeClass.nama_kursus"></span>
            </div>
            <div class="flex justify-between gap-4">
                <span class="text-slate-500 dark:text-slate-400 shrink-0">Kelas & Jadwal</span>
                <span class="font-medium text-slate-800 dark:text-slate-200 text-right" x-text="activeClass.nama_kelas + ' • ' + activeClass.jadwal"></span>
            </div>
        </div>

        <div class="pt-4 border-t border-slate-200/80 dark:border-slate-800 space-y-2.5 text-xs">
            <div class="flex justify-between items-center">
                <span class="text-slate-500 dark:text-slate-400">Total Tagihan</span>
                <span class="font-mono font-bold text-sm text-slate-900 dark:text-white tabular-nums" x-text="formatRupiah(activeClass.harga)"></span>
            </div>
            <div class="flex justify-between items-center">
                <span class="text-slate-500 dark:text-slate-400">Tunai Diterima</span>
                <span class="font-mono font-semibold text-slate-700 dark:text-slate-200 tabular-nums" x-text="formatRupiah(uangBayar || 0)"></span>
            </div>

            <div class="mt-3 p-3.5 rounded-xl bg-slate-50 dark:bg-[#131C31] border border-slate-200 dark:border-slate-800 flex items-center justify-between">
                <span class="font-semibold text-slate-700 dark:text-slate-300">Uang Kembalian</span>
                <span class="font-mono text-base font-extrabold tabular-nums"
                      :class="kembalian >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'"
                      x-text="kembalian >= 0 ? formatRupiah(kembalian) : 'Kurang ' + formatRupiah(Math.abs(kembalian))"></span>
            </div>
        </div>
    </div>
</div>

<!-- Bagian Bawah: Riwayat Transaksi, Edit Peserta & Pembatalan -->
<div x-data="riwayatKasir(@js($trxList))"
     @keydown.escape.window="closeAllModals()"
     class="mt-8 bg-white dark:bg-[#0F172A] rounded-2xl border border-slate-200/90 dark:border-slate-800 overflow-hidden shadow-xs">
    
    <div class="p-5 border-b border-slate-200/80 dark:border-slate-800 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="font-bold text-sm sm:text-base text-slate-900 dark:text-white">Riwayat Transaksi, Edit Peserta & Pembatalan</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Cari nota, perbaiki salah ketik nama/WA, cetak ulang, atau batalkan pendaftaran aktif.</p>
            </div>

            <div class="relative w-full sm:w-72">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                <input type="text" x-model="search" placeholder="Cari nama, WA, atau INV-..."
                       class="w-full pl-9 pr-3.5 py-2 rounded-xl bg-slate-50 dark:bg-[#131C31] border border-slate-300 dark:border-slate-700 text-xs text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
        </div>

        <!-- Filter Status -->
        <div class="flex flex-wrap items-center gap-1.5 text-xs">
            <template x-for="tab in statusTabs" :key="tab.value">
                <button type="button" @click="statusFilter = tab.value"
                        :class="statusFilter === tab.value
                            ? 'bg-slate-900 dark:bg-blue-600 text-white border-slate-900 dark:border-blue-600'
                            : 'bg-slate-50 dark:bg-slate-900/60 text-slate-600 dark:text-slate-400 border-slate-200 dark:border-slate-800 hover:bg-slate-100 dark:hover:bg-slate-800'"
                        class="px-3 py-1.5 rounded-lg border font-semibold transition cursor-pointer inline-flex items-center gap-1.5">
                    <span x-text="tab.label"></span>
                    <span class="px-1.5 py-0.5 rounded-md text-[10px] font-mono tabular-nums"
                          :class="statusFilter === tab.value ? 'bg-white/20 text-white' : 'bg-slate-200/80 dark:bg-slate-800 text-slate-600 dark:text-slate-400'"
                          x-text="countByStatus(tab.value)"></span>
                </button>
            </template>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50/90 dark:bg-slate-900/60 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 border-b border-slate-200/80 dark:border-slate-800">
                <tr>
                    <th class="px-5 py-3">No. Nota</th>
                    <th class="px-5 py-3">Waktu Bayar</th>
                    <th class="px-5 py-3">Peserta</th>
                    <th class="px-5 py-3">Program & Kelas</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3 text-right">Nominal</th>
                    <th class="px-5 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80 text-xs">
                <template x-if="filteredItems.length === 0">
                    <tr>
                        <td colspan="7" class="px-5 py-8 text-center text-slate-400">
                            Tidak ada transaksi yang cocok dengan filter atau pencarian Anda.
                        </td>
                    </tr>
                </template>
                <template x-for="trx in filteredItems" :key="trx.nomor_unik">
                    <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40"
                        :class="trx.status_pendaftaran === 'batal' ? 'opacity-75' : ''">
                        <td class="px-5 py-3 font-mono font-bold text-emerald-600 dark:text-emerald-400 whitespace-nowrap" x-text="trx.nomor_unik"></td>
                        <td class="px-5 py-3 text-slate-500 dark:text-slate-400 tabular-nums whitespace-nowrap" x-text="trx.tgl_bayar"></td>
                        <td class="px-5 py-3">
                            <div class="font-semibold text-slate-900 dark:text-white" x-text="trx.nama_peserta"></div>
                            <div class="font-mono text-[11px] text-slate-400" x-text="trx.no_hp"></div>
                        </td>
                        <td class="px-5 py-3">
                            <div class="font-semibold text-slate-800 dark:text-slate-200" x-text="trx.nama_kursus"></div>
                            <div class="text-[11px] text-slate-500 dark:text-slate-400" x-text="trx.nama_kelas"></div>
                        </td>
                        <td class="px-5 py-3 whitespace-nowrap">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wide border"
                                  :class="trx.status_pendaftaran === 'aktif'
                                      ? 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-400 border-emerald-500/30'
                                      : (trx.status_pendaftaran === 'selesai'
                                          ? 'bg-slate-200/80 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border-slate-300 dark:border-slate-700'
                                          : 'bg-rose-500/12 text-rose-700 dark:text-rose-400 border-rose-500/30')"
                                  x-text="trx.status_pendaftaran"></span>
                            <template x-if="trx.status_pendaftaran === 'batal' && trx.alasan_batal">
                                <div class="text-[10px] text-rose-600/90 dark:text-rose-400/90 mt-1 max-w-[140px] truncate"
                                     :title="trx.alasan_batal"
                                     x-text="trx.alasan_batal"></div>
                            </template>
                        </td>
                        <td class="px-5 py-3 text-right font-mono font-bold tabular-nums whitespace-nowrap"
                            :class="trx.status_pendaftaran === 'batal' ? 'line-through text-slate-400' : 'text-slate-900 dark:text-white'"
                            x-text="'Rp ' + Number(trx.total_tagihan).toLocaleString('id-ID')"></td>
                        <td class="px-5 py-3 text-right whitespace-nowrap">
                            <div class="inline-flex items-center justify-end gap-1.5">
                                <template x-if="trx.edit_peserta_url">
                                    <button type="button" @click="openEdit(trx)"
                                            class="inline-flex items-center px-2.5 py-1.5 rounded-lg bg-amber-500/12 hover:bg-amber-500 text-amber-700 dark:text-amber-400 hover:text-white border border-amber-500/30 font-semibold transition cursor-pointer"
                                            title="Edit Nama & No. WhatsApp Peserta">
                                        Edit
                                    </button>
                                </template>
                                <template x-if="trx.wa_url && trx.status_pendaftaran !== 'batal'">
                                    <a :href="trx.wa_url" target="_blank" rel="noopener"
                                       class="inline-flex items-center px-2.5 py-1.5 rounded-lg bg-emerald-600/12 hover:bg-emerald-600 text-emerald-700 dark:text-emerald-400 hover:text-white border border-emerald-600/30 font-semibold transition"
                                       title="Kirim Nota ke WhatsApp">
                                        WA
                                    </a>
                                </template>
                                <a :href="trx.nota_url"
                                   class="inline-flex items-center px-2.5 py-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-blue-600 text-slate-700 dark:text-slate-200 hover:text-white border border-slate-300 dark:border-slate-700 font-semibold transition">
                                    Nota
                                </a>
                                <template x-if="trx.status_pendaftaran === 'aktif' && trx.batal_url">
                                    <button type="button" @click="openBatal(trx)"
                                            class="inline-flex items-center px-2.5 py-1.5 rounded-lg bg-rose-600/12 hover:bg-rose-600 text-rose-700 dark:text-rose-400 hover:text-white border border-rose-600/30 font-semibold transition cursor-pointer"
                                            title="Batalkan Pendaftaran & Kembalikan Kuota">
                                        Batal
                                    </button>
                                </template>
                            </div>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>

    <!-- Modal Edit Cepat Data Peserta -->
    <div x-show="editModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div x-show="editModalOpen"
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-100"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @click="editModalOpen = false"
             class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs"></div>

        <div x-show="editModalOpen"
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0 scale-95 translate-y-2"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             x-transition:leave="transition ease-in duration-100"
             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
             x-transition:leave-end="opacity-0 scale-95 translate-y-2"
             class="relative w-full max-w-md rounded-2xl bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-700/90 p-6 shadow-2xl z-10">

            <div class="flex items-start gap-3.5">
                <div class="w-10 h-10 rounded-xl bg-amber-500/15 border border-amber-500/30 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z"/>
                    </svg>
                </div>
                <div class="min-w-0 flex-1">
                    <h3 class="text-base font-bold text-slate-900 dark:text-white">Edit Data Peserta</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        Perbarui nama lengkap atau nomor WhatsApp untuk nota <span class="font-mono font-semibold text-slate-700 dark:text-slate-200" x-text="editNota"></span>.
                    </p>
                </div>
            </div>

            <form :action="editUrl" method="POST" @submit="validateEdit($event)" class="mt-5 space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1.5">Nama Lengkap Peserta</label>
                    <input type="text" name="edit_nama_peserta" x-model="editNama" required maxlength="100"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-[#131C31] border border-slate-300 dark:border-slate-700 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300">Nomor HP / WhatsApp</label>
                        <span class="text-[11px] font-mono tabular-nums"
                              :class="editDigitCount >= 12 ? 'text-emerald-600 dark:text-emerald-400 font-semibold' : 'text-amber-600 dark:text-amber-400'"
                              x-text="editDigitCount + '/12+ digit'"></span>
                    </div>
                    <input type="text" name="edit_no_hp" x-model="editHp" @input="handleEditPhoneInput($event)"
                           inputmode="numeric" autocomplete="off" maxlength="16" required placeholder="0822-6233-xxxx"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-[#131C31] border border-slate-300 dark:border-slate-700 font-mono text-sm tracking-wide text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">

                    <div class="mt-1.5 text-[11px]">
                        <template x-if="editPhoneError">
                            <span class="text-rose-600 dark:text-rose-400 font-medium" x-text="editPhoneError"></span>
                        </template>
                        <template x-if="!editPhoneError && editDigitCount < 12">
                            <span class="text-amber-600 dark:text-amber-400">
                                Kurang <span class="font-bold" x-text="12 - editDigitCount"></span> digit lagi (minimal 12 angka).
                            </span>
                        </template>
                        <template x-if="!editPhoneError && editDigitCount >= 12">
                            <span class="text-emerald-600 dark:text-emerald-400 font-medium">✓ Format nomor WhatsApp valid</span>
                        </template>
                    </div>
                </div>

                <div class="pt-2 flex items-center justify-end gap-2.5">
                    <button type="button" @click="editModalOpen = false"
                            class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800/80 text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700 text-xs font-semibold transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-semibold shadow-xs transition cursor-pointer">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Konfirmasi Pembatalan Pendaftaran -->
    <div x-show="batalModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div x-show="batalModalOpen"
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-100"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @click="batalModalOpen = false"
             class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs"></div>

        <div x-show="batalModalOpen"
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0 scale-95 translate-y-2"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             x-transition:leave="transition ease-in duration-100"
             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
             x-transition:leave-end="opacity-0 scale-95 translate-y-2"
             class="relative w-full max-w-md rounded-2xl bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-700/90 p-6 shadow-2xl z-10">

            <div class="flex items-start gap-3.5">
                <div class="w-10 h-10 rounded-xl bg-rose-500/15 border border-rose-500/30 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/>
                    </svg>
                </div>
                <div class="min-w-0 flex-1">
                    <h3 class="text-base font-bold text-slate-900 dark:text-white">Batalkan Pendaftaran?</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 leading-relaxed">
                        Status diubah menjadi <span class="font-bold text-rose-600 dark:text-rose-400">BATAL</span> tanpa menghapus riwayat transaksi, dan <span class="font-semibold text-slate-700 dark:text-slate-200">1 kuota kursi otomatis dibuka kembali</span>.
                    </p>
                </div>
            </div>

            <div class="mt-4 p-3.5 rounded-xl bg-slate-50 dark:bg-[#131C31] border border-slate-200 dark:border-slate-800 space-y-1.5 text-xs">
                <div class="flex justify-between gap-2">
                    <span class="text-slate-500 dark:text-slate-400">Nama Peserta</span>
                    <span class="font-bold text-slate-900 dark:text-white text-right" x-text="batalTarget.nama_peserta"></span>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-slate-500 dark:text-slate-400">Kelas</span>
                    <span class="font-medium text-slate-800 dark:text-slate-200 text-right" x-text="batalTarget.nama_kelas"></span>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-slate-500 dark:text-slate-400">Nomor Nota</span>
                    <span class="font-mono font-semibold text-rose-600 dark:text-rose-400" x-text="batalTarget.nomor_unik"></span>
                </div>
            </div>

            <form :action="batalTarget.batal_url" method="POST" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1.5">Alasan Pembatalan</label>
                    <textarea name="alasan_batal" x-model="alasanBatal" rows="2" required minlength="3" maxlength="255"
                              placeholder="Contoh: Salah pilih jadwal / peserta mengundurkan diri"
                              class="w-full px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-[#131C31] border border-slate-300 dark:border-slate-700 text-xs text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-rose-500"></textarea>
                </div>

                <div class="flex items-center justify-end gap-2.5">
                    <button type="button" @click="batalModalOpen = false"
                            class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800/80 text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700 text-xs font-semibold transition cursor-pointer">
                        Tutup
                    </button>
                    <button type="submit"
                            class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-semibold shadow-xs transition cursor-pointer">
                        Ya, Batalkan Pendaftaran
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function kasirForm(classes, students) {
        const firstAvailable = classes.find(c => c.sisa_kuota > 0) || classes[0] || {
            id: '', nama_kelas: '-', nama_kursus: '-', jadwal: '-', harga: 0, sisa_kuota: 0
        };

        return {
            classes: classes,
            students: students,
            mode: @js(old('tipe_peserta', 'baru')),
            namaPeserta: @js(old('nama_peserta', '')),
            noHp: @js(old('no_hp', '')),
            phoneError: '',
            selectedStudentId: @js((string) old('id_student', '')),
            selectedClassId: @js((string) old('id_class', '')) || String(firstAvailable.id),
            uangBayar: Number(@js(old('uang_bayar', 0))) || firstAvailable.harga,

            get digitCount() {
                return (this.noHp || '').replace(/\D/g, '').length;
            },
            get activeClass() {
                return this.classes.find(c => String(c.id) === String(this.selectedClassId)) || firstAvailable;
            },
            get displayNama() {
                if (this.mode === 'baru') {
                    return this.namaPeserta.trim() !== '' ? this.namaPeserta.trim() : '-';
                }
                const st = this.students.find(s => String(s.id) === String(this.selectedStudentId));
                return st ? st.nama : '-';
            },
            get displayHp() {
                if (this.mode === 'baru') {
                    return this.noHp.trim() !== '' ? this.noHp : '-';
                }
                const st = this.students.find(s => String(s.id) === String(this.selectedStudentId));
                return st ? st.no_hp : '-';
            },
            get kembalian() {
                return (Number(this.uangBayar) || 0) - (Number(this.activeClass.harga) || 0);
            },
            setMode(newMode) {
                this.mode = newMode;
                this.phoneError = '';
            },
            handlePhoneInput(e) {
                const digits = e.target.value.replace(/\D/g, '').slice(0, 13);
                const grouped = digits.match(/.{1,4}/g);
                this.noHp = grouped ? grouped.join('-') : '';
                e.target.value = this.noHp;

                if (digits.length >= 12) {
                    this.phoneError = '';
                }
            },
            syncDefaultCash() {
                this.uangBayar = this.activeClass.harga;
            },
            formatRupiah(angka) {
                return 'Rp ' + Number(angka || 0).toLocaleString('id-ID');
            },
            validateBeforeSubmit(e) {
                if (this.mode === 'baru') {
                    const digits = (this.noHp || '').replace(/\D/g, '');
                    if (digits.length < 12) {
                        e.preventDefault();
                        this.phoneError = `Nomor WhatsApp minimal 12 digit angka (saat ini baru ${digits.length} digit).`;
                        return false;
                    }
                }
                this.phoneError = '';
                return true;
            }
        };
    }

    function riwayatKasir(items) {
        return {
            items: items,
            search: '',
            statusFilter: 'semua',
            statusTabs: [
                { value: 'semua', label: 'Semua' },
                { value: 'aktif', label: 'Aktif' },
                { value: 'selesai', label: 'Selesai' },
                { value: 'batal', label: 'Batal' },
            ],
            editModalOpen: false,
            editUrl: '',
            editNama: '',
            editHp: '',
            editNota: '',
            editPhoneError: '',
            batalModalOpen: false,
            batalTarget: { nama_peserta: '', nama_kelas: '', nomor_unik: '', batal_url: '' },
            alasanBatal: '',

            get editDigitCount() {
                return (this.editHp || '').replace(/\D/g, '').length;
            },
            countByStatus(st) {
                if (st === 'semua') return this.items.length;
                return this.items.filter(i => i.status_pendaftaran === st).length;
            },
            get filteredItems() {
                const q = this.search.trim().toLowerCase();
                return this.items.filter(i => {
                    const matchStatus = this.statusFilter === 'semua' || i.status_pendaftaran === this.statusFilter;
                    if (!matchStatus) return false;
                    if (!q) return true;
                    return i.nomor_unik.toLowerCase().includes(q) ||
                        i.nama_peserta.toLowerCase().includes(q) ||
                        i.nama_kursus.toLowerCase().includes(q) ||
                        i.nama_kelas.toLowerCase().includes(q) ||
                        (i.no_hp || '').toLowerCase().includes(q);
                });
            },
            openEdit(trx) {
                this.editUrl = trx.edit_peserta_url;
                this.editNama = trx.nama_peserta;
                const digits = (trx.no_hp || '').replace(/\D/g, '').slice(0, 13);
                const grouped = digits.match(/.{1,4}/g);
                this.editHp = grouped ? grouped.join('-') : '';
                this.editNota = trx.nomor_unik;
                this.editPhoneError = '';
                this.editModalOpen = true;
            },
            handleEditPhoneInput(e) {
                const digits = e.target.value.replace(/\D/g, '').slice(0, 13);
                const grouped = digits.match(/.{1,4}/g);
                this.editHp = grouped ? grouped.join('-') : '';
                e.target.value = this.editHp;
                if (digits.length >= 12) {
                    this.editPhoneError = '';
                }
            },
            validateEdit(e) {
                if (!this.editNama.trim()) {
                    e.preventDefault();
                    return false;
                }
                const digits = (this.editHp || '').replace(/\D/g, '');
                if (digits.length < 12 || digits.length > 13) {
                    e.preventDefault();
                    this.editPhoneError = `Nomor WhatsApp wajib 12-13 digit angka (saat ini baru ${digits.length} digit).`;
                    return false;
                }
                this.editPhoneError = '';
                return true;
            },
            openBatal(trx) {
                this.batalTarget = trx;
                this.alasanBatal = '';
                this.batalModalOpen = true;
            },
            closeAllModals() {
                this.editModalOpen = false;
                this.batalModalOpen = false;
            }
        };
    }
</script>
@endsection