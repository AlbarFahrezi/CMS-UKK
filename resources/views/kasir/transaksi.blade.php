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

    $formAction = \Illuminate\Support\Facades\Route::has('kasir.transaksi.store')
        ? route('kasir.transaksi.store')
        : (\Illuminate\Support\Facades\Route::has('kasir.proses')
            ? route('kasir.proses')
            : url('/kasir/transaksi'));
@endphp

<div class="mb-6">
    <h1 class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Registrasi Peserta & Pembayaran Tunai</h1>
    <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">Pilih peserta dan jadwal kelas untuk memproses pendaftaran sekaligus menerbitkan bukti bayar resmi.</p>
</div>

<div x-data="kasirForm(@js($classList), @js($studentList))" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <!-- Kolom Kiri: Form Registrasi -->
    <form method="POST" action="{{ $formAction }}" @submit="validateBeforeSubmit($event)"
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
                            class="px-3 py-1.5 rounded-md font-semibold transition">
                        Peserta Lama
                    </button>
                    <button type="button" @click="setMode('baru')"
                            :class="mode === 'baru' ? 'bg-slate-800 dark:bg-slate-700 text-white shadow-xs' : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200'"
                            class="px-3 py-1.5 rounded-md font-semibold transition">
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

                    <!-- Indikator Validasi Real-Time -->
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
                            <span class="text-emerald-600 dark:text-emerald-400 font-medium">
                                ✓ Format nomor WhatsApp valid
                            </span>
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
                            class="px-2.5 py-1 rounded-lg bg-blue-600/15 text-blue-600 dark:text-blue-400 border border-blue-500/30 font-semibold hover:bg-blue-600 hover:text-white transition">
                        Uang Pas
                    </button>
                    <button type="button" @click="uangBayar = 1000000"
                            class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700 font-mono text-[11px] hover:border-blue-500 transition">
                        1.000.000
                    </button>
                    <button type="button" @click="uangBayar = 1500000"
                            class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700 font-mono text-[11px] hover:border-blue-500 transition">
                        1.500.000
                    </button>
                    <button type="button" @click="uangBayar = 2000000"
                            class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700 font-mono text-[11px] hover:border-blue-500 transition">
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

<script>
    function kasirForm(classes, students) {
        const firstAvailable = classes.find(c => c.sisa_kuota > 0) || classes[0] || {
            id: '', nama_kelas: '-', nama_kursus: '-', jadwal: '-', harga: 0, sisa_kuota: 0
        };

        return {
            classes: classes,
            students: students,
            mode: 'baru',
            namaPeserta: '{{ old("nama_peserta", "") }}',
            noHp: '{{ old("no_hp", "") }}',
            phoneError: '',
            selectedStudentId: '{{ old("id_student", "") }}',
            selectedClassId: '{{ old("id_class", "") }}' || firstAvailable.id,
            uangBayar: Number('{{ old("uang_bayar", "") }}') || firstAvailable.harga,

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
                // Ambil hanya angka, maksimal 13 digit
                const digits = e.target.value.replace(/\D/g, '').slice(0, 13);
                // Sisipkan '-' otomatis setiap 4 digit (contoh: 0822-6233-1234)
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
</script>
@endsection