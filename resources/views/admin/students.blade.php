@extends('layouts.app')

@section('title', 'Master Data Peserta')

@section('content')
@php
    $studentItems = collect($students)->map(function ($s) {
        $digits = preg_replace('/\D/', '', (string) ($s->no_hp ?? ''));
        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        }

        return [
            'id_student'    => (int) $s->id_student,
            'nama_peserta'  => $s->nama_peserta,
            'no_hp'         => $s->no_hp ?? '-',
            'email'         => $s->email ?? '',
            'total_riwayat' => (int) ($s->total_riwayat ?? 0),
            'aktif_count'   => (int) ($s->aktif_count ?? 0),
            'selesai_count' => (int) ($s->selesai_count ?? 0),
            'batal_count'   => (int) ($s->batal_count ?? 0),
            'kelas_list'    => $s->kelas_list ?? [],
            'wa_url'        => strlen($digits) >= 10 ? ('https://wa.me/' . $digits) : '',
            'update_url'    => route('admin.students.update', $s->id_student),
            'delete_url'    => route('admin.students.destroy', $s->id_student),
        ];
    })->values();
@endphp

<div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div>
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Master Data Peserta</h1>
        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">Daftar seluruh peserta kursus lintas kelas, riwayat status kepesertaan, dan koreksi biodata.</p>
    </div>
    <a href="{{ route('kasir.transaksi') }}"
       class="px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-semibold transition inline-flex items-center gap-1.5 self-start sm:self-auto">
        <i data-lucide="plus" class="w-3.5 h-3.5"></i>
        <span>Daftarkan di Kasir</span>
    </a>
</div>

<div x-data="adminStudentsPage(@js($studentItems))"
     @keydown.escape.window="closeAll()"
     class="bg-white dark:bg-[#0F172A] rounded-2xl border border-slate-200/90 dark:border-slate-800 overflow-hidden shadow-xs">

    <div class="p-5 border-b border-slate-200/80 dark:border-slate-800 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <h2 class="font-bold text-sm sm:text-base text-slate-900 dark:text-white">
                Seluruh Peserta ({{ count($studentItems) }})
            </h2>
            <div class="relative w-full sm:w-72">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                <input type="text" x-model="search" placeholder="Cari nama, WA, atau email..."
                       class="w-full pl-9 pr-3 py-2 rounded-xl bg-slate-50 dark:bg-[#131C31] border border-slate-300 dark:border-slate-700 text-xs text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-1.5 text-xs">
            <template x-for="tab in tabs" :key="tab.value">
                <button type="button" @click="filter = tab.value"
                        :class="filter === tab.value
                            ? 'bg-slate-900 dark:bg-blue-600 text-white border-slate-900 dark:border-blue-600'
                            : 'bg-slate-50 dark:bg-slate-900/60 text-slate-600 dark:text-slate-400 border-slate-200 dark:border-slate-800 hover:bg-slate-100 dark:hover:bg-slate-800'"
                        class="px-3 py-1.5 rounded-lg border font-semibold transition cursor-pointer inline-flex items-center gap-1.5">
                    <span x-text="tab.label"></span>
                    <span class="px-1.5 py-0.5 rounded text-[10px] font-mono tabular-nums"
                          :class="filter === tab.value ? 'bg-white/20 text-white' : 'bg-slate-200/80 dark:bg-slate-800 text-slate-600 dark:text-slate-400'"
                          x-text="countByFilter(tab.value)"></span>
                </button>
            </template>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left">
            <thead class="bg-slate-50/90 dark:bg-slate-900/60 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 border-b border-slate-200/80 dark:border-slate-800">
                <tr>
                    <th class="px-4 py-3">Peserta & Email</th>
                    <th class="px-4 py-3">No. WhatsApp</th>
                    <th class="px-4 py-3">Riwayat Kelas</th>
                    <th class="px-4 py-3">Ringkasan</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80 text-xs">
                <template x-if="filtered.length === 0">
                    <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">Tidak ada peserta yang cocok.</td></tr>
                </template>
                <template x-for="s in filtered" :key="s.id_student">
                    <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                        <td class="px-4 py-3">
                            <div class="font-bold text-slate-900 dark:text-white" x-text="s.nama_peserta"></div>
                            <div class="text-[11px] text-slate-500 dark:text-slate-400" x-text="s.email || 'Belum ada email'"></div>
                        </td>
                        <td class="px-4 py-3 font-mono text-slate-700 dark:text-slate-300 whitespace-nowrap" x-text="s.no_hp"></td>
                        <td class="px-4 py-3">
                            <template x-if="s.kelas_list.length === 0">
                                <span class="text-[11px] text-slate-400">Belum pernah daftar kelas</span>
                            </template>
                            <div class="flex flex-wrap gap-1">
                                <template x-for="(k, idx) in s.kelas_list" :key="idx">
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold border whitespace-nowrap"
                                          :class="k.status === 'aktif'
                                              ? 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-400 border-emerald-500/30'
                                              : (k.status === 'selesai'
                                                  ? 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border-slate-300 dark:border-slate-700'
                                                  : 'bg-rose-500/12 text-rose-700 dark:text-rose-400 border-rose-500/30')"
                                          x-text="k.nama_kelas + ' (' + k.status + ')'"></span>
                                </template>
                            </div>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap font-mono text-[11px]">
                            <span class="text-emerald-600 dark:text-emerald-400 font-bold" x-text="s.aktif_count + 'A'"></span>
                            <span class="text-slate-400 mx-0.5">/</span>
                            <span class="text-slate-600 dark:text-slate-300" x-text="s.selesai_count + 'S'"></span>
                            <span class="text-slate-400 mx-0.5">/</span>
                            <span class="text-rose-600 dark:text-rose-400" x-text="s.batal_count + 'B'"></span>
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                <template x-if="s.wa_url">
                                    <a :href="s.wa_url" target="_blank" rel="noopener"
                                       class="px-2.5 py-1.5 rounded-lg bg-emerald-600/12 hover:bg-emerald-600 text-emerald-700 dark:text-emerald-400 hover:text-white border border-emerald-600/30 font-semibold transition">
                                        WA
                                    </a>
                                </template>
                                <button type="button" @click="openEdit(s)"
                                        class="px-2.5 py-1.5 rounded-lg bg-amber-500/12 hover:bg-amber-500 text-amber-700 dark:text-amber-400 hover:text-white border border-amber-500/30 font-semibold transition cursor-pointer">
                                    Edit
                                </button>
                                <button type="button" @click="openDelete(s)"
                                        class="px-2.5 py-1.5 rounded-lg border font-semibold transition"
                                        :class="s.total_riwayat > 0
                                            ? 'bg-slate-100 dark:bg-slate-900 text-slate-400 border-slate-200 dark:border-slate-800 cursor-not-allowed'
                                            : 'bg-rose-600/12 hover:bg-rose-600 text-rose-700 dark:text-rose-400 hover:text-white border-rose-600/30 cursor-pointer'"
                                        :disabled="s.total_riwayat > 0"
                                        :title="s.total_riwayat > 0 ? 'Tidak bisa dihapus karena memiliki riwayat pendaftaran' : 'Hapus Peserta'">
                                    Hapus
                                </button>
                            </div>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>

    <!-- Modal Edit Peserta -->
    <div x-show="editModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div @click="editModal = false" class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs"></div>
        <div class="relative w-full max-w-md rounded-2xl bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-700 p-6 shadow-2xl z-10">
            <h3 class="text-base font-bold text-slate-900 dark:text-white">Edit Biodata Peserta</h3>
            <form :action="editStudent.update_url" method="POST" class="mt-4 space-y-3.5">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Nama Lengkap</label>
                    <input type="text" name="edit_nama_peserta" x-model="editStudent.nama_peserta" required maxlength="100"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-[#131C31] border border-slate-300 dark:border-slate-700 text-xs sm:text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Nomor HP / WhatsApp</label>
                    <input type="text" name="edit_no_hp" x-model="editStudent.no_hp" @input="formatEditPhone($event)"
                           inputmode="numeric" maxlength="16" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-[#131C31] border border-slate-300 dark:border-slate-700 text-xs font-mono text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Email (Opsional)</label>
                    <input type="email" name="edit_email" x-model="editStudent.email" maxlength="120" placeholder="nama@email.com"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-[#131C31] border border-slate-300 dark:border-slate-700 text-xs text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div class="pt-2 flex justify-end gap-2">
                    <button type="button" @click="editModal = false"
                            class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 text-xs font-semibold text-slate-700 dark:text-slate-300 cursor-pointer">Batal</button>
                    <button type="submit"
                            class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-semibold cursor-pointer">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Hapus Peserta -->
    <div x-show="deleteModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div @click="deleteModal = false" class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs"></div>
        <div class="relative w-full max-w-sm rounded-2xl bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-700 p-6 shadow-2xl z-10">
            <h3 class="text-base font-bold text-slate-900 dark:text-white">Hapus Data Peserta?</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1.5">
                Peserta <span class="font-bold text-slate-900 dark:text-white" x-text="deleteTarget.nama_peserta"></span> belum memiliki riwayat transaksi dan akan dihapus permanen.
            </p>
            <form :action="deleteTarget.delete_url" method="POST" class="mt-5 flex justify-end gap-2">
                @csrf
                @method('DELETE')
                <button type="button" @click="deleteModal = false"
                        class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 text-xs font-semibold text-slate-700 dark:text-slate-300 cursor-pointer">Batal</button>
                <button type="submit"
                        class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-semibold cursor-pointer">Ya, Hapus</button>
            </form>
        </div>
    </div>
</div>

<script>
    function adminStudentsPage(items) {
        return {
            items: items,
            search: '',
            filter: 'semua',
            tabs: [
                { value: 'semua', label: 'Semua' },
                { value: 'aktif', label: 'Ada Kelas Aktif' },
                { value: 'alumni', label: 'Pernah Selesai' },
                { value: 'belum', label: 'Belum Daftar Kelas' },
            ],
            editModal: false,
            deleteModal: false,
            editStudent: { id_student: '', nama_peserta: '', no_hp: '', email: '', update_url: '' },
            deleteTarget: { nama_peserta: '', delete_url: '' },

            countByFilter(val) {
                if (val === 'semua') return this.items.length;
                if (val === 'aktif') return this.items.filter(s => s.aktif_count > 0).length;
                if (val === 'alumni') return this.items.filter(s => s.selesai_count > 0).length;
                return this.items.filter(s => s.total_riwayat === 0).length;
            },
            get filtered() {
                const q = this.search.trim().toLowerCase();
                return this.items.filter(s => {
                    const matchTab = this.filter === 'semua'
                        || (this.filter === 'aktif' && s.aktif_count > 0)
                        || (this.filter === 'alumni' && s.selesai_count > 0)
                        || (this.filter === 'belum' && s.total_riwayat === 0);
                    if (!matchTab) return false;
                    if (!q) return true;
                    return s.nama_peserta.toLowerCase().includes(q)
                        || (s.no_hp || '').toLowerCase().includes(q)
                        || (s.email || '').toLowerCase().includes(q);
                });
            },
            formatEditPhone(e) {
                const digits = e.target.value.replace(/\D/g, '').slice(0, 13);
                const grouped = digits.match(/.{1,4}/g);
                this.editStudent.no_hp = grouped ? grouped.join('-') : '';
                e.target.value = this.editStudent.no_hp;
            },
            openEdit(s) {
                const digits = (s.no_hp || '').replace(/\D/g, '').slice(0, 13);
                const grouped = digits.match(/.{1,4}/g);
                this.editStudent = {
                    ...s,
                    no_hp: grouped ? grouped.join('-') : '',
                    email: s.email || '',
                };
                this.editModal = true;
            },
            openDelete(s) {
                this.deleteTarget = { nama_peserta: s.nama_peserta, delete_url: s.delete_url };
                this.deleteModal = true;
            },
            closeAll() {
                this.editModal = false;
                this.deleteModal = false;
            }
        };
    }
</script>
@endsection