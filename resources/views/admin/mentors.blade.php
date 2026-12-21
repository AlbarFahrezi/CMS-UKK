@extends('layouts.app')

@section('title', 'Data Mentor Pengajar')

@section('content')
@php
    $mentorItems = collect($mentors)->map(fn ($m) => [
        'id_mentor'       => (int) $m->id_mentor,
        'id_user'         => $hasIdUser && $m->id_user ? (string) $m->id_user : '',
        'nama_mentor'     => $m->nama_mentor,
        'spesialisasi'    => $m->spesialisasi ?? '',
        'no_hp'           => $m->no_hp ?? '',
        'alamat'          => $m->alamat ?? '',
        'total_kelas'     => (int) ($m->total_kelas ?? 0),
        'linked_username' => $m->linked_username ?? null,
        'linked_active'   => $m->linked_active,
        'update_url'      => route('admin.mentors.update', $m->id_mentor),
        'delete_url'      => route('admin.mentors.destroy', $m->id_mentor),
    ])->values();
@endphp

<div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div>
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Data Mentor Pengajar</h1>
        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">Kelola profil keahlian, kontak WhatsApp, serta buat atau tautkan akun login mentor sekaligus.</p>
    </div>
    <a href="{{ route('admin.courses') }}"
       class="px-3.5 py-2 rounded-xl bg-white dark:bg-[#0F172A] border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-300 hover:border-orange-500 text-xs font-semibold transition inline-flex items-center gap-1.5 self-start sm:self-auto">
        <i data-lucide="calendar-plus" class="w-3.5 h-3.5"></i>
        <span>Ke Program & Jadwal Kelas</span>
    </a>
</div>

<div x-data="adminMentorsPage(@js($mentorItems))"
     @keydown.escape.window="closeAll()"
     class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

    <!-- Form Tambah Mentor + Akun Login Satu Pintu -->
    <form method="POST" action="{{ route('admin.mentors.store') }}"
          class="lg:col-span-4 bg-white dark:bg-[#0F172A] rounded-2xl border border-slate-200/90 dark:border-slate-800 p-5 sm:p-6 shadow-xs space-y-4">
        @csrf
        <div class="pb-3 border-b border-slate-200/80 dark:border-slate-800">
            <h2 class="font-bold text-sm text-slate-900 dark:text-white">Tambah Profil Mentor</h2>
            <p class="text-[11px] text-slate-500 dark:text-slate-400">Mentor baru langsung muncul di pilihan jadwal kelas.</p>
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1.5">Nama Lengkap & Gelar</label>
            <input type="text" name="nama_mentor" value="{{ old('nama_mentor') }}" required maxlength="100" placeholder="Rizky Ramadhan, S.Kom"
                   class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-[#131C31] border border-slate-300 dark:border-slate-700 text-xs sm:text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-orange-500">
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1.5">Spesialisasi</label>
            <input type="text" name="spesialisasi" value="{{ old('spesialisasi') }}" required maxlength="120" placeholder="Digital Marketing / Laravel"
                   class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-[#131C31] border border-slate-300 dark:border-slate-700 text-xs sm:text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-orange-500">
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1.5">Nomor HP / WhatsApp</label>
            <input type="text" name="no_hp" x-model="newHp" @input="formatPhone($event, 'newHp')"
                   inputmode="numeric" maxlength="16" required placeholder="0812-3456-7890"
                   class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-[#131C31] border border-slate-300 dark:border-slate-700 text-xs font-mono text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-orange-500">
            <p class="text-[10px] text-slate-400 mt-1">12–13 digit angka (otomatis tanda hubung).</p>
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1.5">Alamat (Opsional)</label>
            <textarea name="alamat" rows="2" maxlength="255" placeholder="Jl. Merdeka No. 10, Bandung"
                      class="w-full px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-[#131C31] border border-slate-300 dark:border-slate-700 text-xs text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-orange-500">{{ old('alamat') }}</textarea>
        </div>

        <!-- Toggle Buat Akun Login Baru Sekaligus -->
        <div class="pt-3 border-t border-slate-200/80 dark:border-slate-800 space-y-3">
            <label class="flex items-start gap-2.5 cursor-pointer select-none">
                <input type="checkbox" name="buat_akun_baru" value="1" x-model="buatAkunBaru"
                       class="mt-0.5 rounded border-slate-300 dark:border-slate-600 text-orange-600 focus:ring-orange-500">
                <span class="text-xs">
                    <span class="font-bold text-slate-800 dark:text-slate-200 block">Sekaligus buatkan akun login mentor</span>
                    <span class="text-[11px] text-slate-500 dark:text-slate-400">Tidak perlu bolak-balik ke Kelola Akun Pengguna.</span>
                </span>
            </label>

            <div x-show="buatAkunBaru" x-cloak class="space-y-3 p-3.5 rounded-xl bg-orange-500/8 dark:bg-orange-500/10 border border-orange-500/25">
                <div>
                    <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-300 mb-1">Username Login</label>
                    <input type="text" name="username" value="{{ old('username') }}" :required="buatAkunBaru" maxlength="50"
                           placeholder="contoh: mentor_rizky"
                           class="w-full px-3 py-2 rounded-lg bg-white dark:bg-[#131C31] border border-slate-300 dark:border-slate-700 text-xs font-mono text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-orange-500">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-slate-700 dark:text-slate-300 mb-1">Password Awal</label>
                    <input type="text" name="password" value="{{ old('password', '123456') }}" :required="buatAkunBaru" minlength="6" maxlength="100"
                           placeholder="Minimal 6 karakter"
                           class="w-full px-3 py-2 rounded-lg bg-white dark:bg-[#131C31] border border-slate-300 dark:border-slate-700 text-xs font-mono text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-orange-500">
                </div>
            </div>

            @if($hasIdUser)
            <div x-show="!buatAkunBaru" x-cloak>
                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1.5">Atau Tautkan Akun yang Sudah Ada</label>
                <select name="id_user"
                        class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-[#131C31] border border-slate-300 dark:border-slate-700 text-xs text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-orange-500">
                    <option value="">-- Belum ditautkan --</option>
                    @foreach($mentorUsers as $u)
                        <option value="{{ $u->id_user }}" @selected(old('id_user') == $u->id_user)>{{ $u->username }} — {{ $u->nama_lengkap }}</option>
                    @endforeach
                </select>
            </div>
            @endif
        </div>

        <button type="submit"
                class="w-full py-2.5 rounded-xl bg-slate-900 dark:bg-orange-600 hover:bg-orange-600 dark:hover:bg-orange-500 text-white text-xs sm:text-sm font-semibold transition cursor-pointer">
            <span x-text="buatAkunBaru ? 'Simpan Mentor & Buat Akun' : 'Simpan Mentor'"></span>
        </button>
    </form>

    <!-- Tabel Daftar Mentor -->
    <div class="lg:col-span-8 bg-white dark:bg-[#0F172A] rounded-2xl border border-slate-200/90 dark:border-slate-800 overflow-hidden shadow-xs">
        <div class="p-5 border-b border-slate-200/80 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="font-bold text-sm sm:text-base text-slate-900 dark:text-white">Daftar Mentor ({{ count($mentorItems) }})</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Mentor yang sedang mengampu kelas dilindungi dari penghapusan.</p>
            </div>
            <div class="relative w-full sm:w-56">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                <input type="text" x-model="search" placeholder="Cari mentor / keahlian..."
                       class="w-full pl-9 pr-3 py-2 rounded-xl bg-slate-50 dark:bg-[#131C31] border border-slate-300 dark:border-slate-700 text-xs text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-slate-50/90 dark:bg-slate-900/60 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 border-b border-slate-200/80 dark:border-slate-800">
                    <tr>
                        <th class="px-4 py-3">Mentor & Spesialisasi</th>
                        <th class="px-4 py-3">Kontak</th>
                        <th class="px-4 py-3">Akun Login</th>
                        <th class="px-4 py-3">Kelas</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80 text-xs">
                    <template x-if="filtered.length === 0">
                        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">Belum ada data mentor yang cocok.</td></tr>
                    </template>
                    <template x-for="m in filtered" :key="m.id_mentor">
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900 dark:text-white" x-text="m.nama_mentor"></div>
                                <div class="text-[11px] text-orange-600 dark:text-orange-400 font-medium" x-text="m.spesialisasi || '-'"></div>
                                <div class="text-[10px] text-slate-400 mt-0.5 line-clamp-1" x-text="m.alamat || ''"></div>
                            </td>
                            <td class="px-4 py-3 font-mono text-slate-700 dark:text-slate-300 whitespace-nowrap" x-text="m.no_hp || '-'"></td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <template x-if="m.linked_username">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-mono font-bold border"
                                          :class="m.linked_active
                                              ? 'bg-emerald-500/12 text-emerald-700 dark:text-emerald-400 border-emerald-500/30'
                                              : 'bg-rose-500/12 text-rose-700 dark:text-rose-400 border-rose-500/30'"
                                          x-text="m.linked_username + (m.linked_active ? '' : ' (Nonaktif)')"></span>
                                </template>
                                <template x-if="!m.linked_username">
                                    <span class="text-[11px] text-slate-400">Belum ditautkan</span>
                                </template>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap font-mono font-semibold" x-text="m.total_kelas + ' Kelas'"></td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button" @click="openEdit(m)"
                                            class="px-2.5 py-1.5 rounded-lg bg-amber-500/12 hover:bg-amber-500 text-amber-700 dark:text-amber-400 hover:text-white border border-amber-500/30 font-semibold transition cursor-pointer">
                                        Edit
                                    </button>
                                    <button type="button" @click="openDelete(m)"
                                            class="px-2.5 py-1.5 rounded-lg border font-semibold transition"
                                            :class="m.total_kelas > 0
                                                ? 'bg-slate-100 dark:bg-slate-900 text-slate-400 border-slate-200 dark:border-slate-800 cursor-not-allowed'
                                                : 'bg-rose-600/12 hover:bg-rose-600 text-rose-700 dark:text-rose-400 hover:text-white border-rose-600/30 cursor-pointer'"
                                            :disabled="m.total_kelas > 0"
                                            :title="m.total_kelas > 0 ? 'Mentor masih mengampu jadwal kelas' : 'Hapus Mentor'">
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

    <!-- Modal Edit Mentor -->
    <div x-show="editModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div @click="editModal = false" class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs"></div>
        <div class="relative w-full max-w-md rounded-2xl bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-700 p-6 shadow-2xl z-10">
            <h3 class="text-base font-bold text-slate-900 dark:text-white">Edit Profil Mentor</h3>
            <form :action="editMentor.update_url" method="POST" class="mt-4 space-y-3.5">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Nama Lengkap & Gelar</label>
                    <input type="text" name="edit_nama_mentor" x-model="editMentor.nama_mentor" required maxlength="100"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-[#131C31] border border-slate-300 dark:border-slate-700 text-xs sm:text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Spesialisasi</label>
                    <input type="text" name="edit_spesialisasi" x-model="editMentor.spesialisasi" required maxlength="120"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-[#131C31] border border-slate-300 dark:border-slate-700 text-xs text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Nomor HP / WhatsApp</label>
                    <input type="text" name="edit_no_hp" x-model="editMentor.no_hp" @input="formatEditPhone($event)"
                           inputmode="numeric" maxlength="16" required
                           class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-[#131C31] border border-slate-300 dark:border-slate-700 text-xs font-mono text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Alamat</label>
                    <textarea name="edit_alamat" x-model="editMentor.alamat" rows="2" maxlength="255"
                              class="w-full px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-[#131C31] border border-slate-300 dark:border-slate-700 text-xs text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                </div>
                @if($hasIdUser)
                <div>
                    <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Tautan Akun Login</label>
                    <select name="edit_id_user" x-model="editMentor.id_user"
                            class="w-full px-3 py-2.5 rounded-xl bg-slate-50 dark:bg-[#131C31] border border-slate-300 dark:border-slate-700 text-xs text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">-- Belum ditautkan --</option>
                        @foreach($mentorUsers as $u)
                            <option value="{{ $u->id_user }}">{{ $u->username }} — {{ $u->nama_lengkap }}</option>
                        @endforeach
                    </select>
                </div>
                @endif
                <div class="pt-2 flex justify-end gap-2">
                    <button type="button" @click="editModal = false"
                            class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 text-xs font-semibold text-slate-700 dark:text-slate-300 cursor-pointer">Batal</button>
                    <button type="submit"
                            class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-semibold cursor-pointer">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Hapus Mentor -->
    <div x-show="deleteModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div @click="deleteModal = false" class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs"></div>
        <div class="relative w-full max-w-sm rounded-2xl bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-700 p-6 shadow-2xl z-10">
            <h3 class="text-base font-bold text-slate-900 dark:text-white">Hapus Profil Mentor?</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1.5">
                Mentor <span class="font-bold text-slate-900 dark:text-white" x-text="deleteTarget.nama_mentor"></span> akan dihapus dari daftar pengajar.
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
    function adminMentorsPage(items) {
        return {
            items: items,
            search: '',
            newHp: @js(old('no_hp', '')),
            buatAkunBaru: @js(old('buat_akun_baru') == '1'),
            editModal: false,
            deleteModal: false,
            editMentor: { id_mentor: '', id_user: '', nama_mentor: '', spesialisasi: '', no_hp: '', alamat: '', update_url: '' },
            deleteTarget: { nama_mentor: '', delete_url: '' },

            get filtered() {
                const q = this.search.trim().toLowerCase();
                if (!q) return this.items;
                return this.items.filter(m =>
                    m.nama_mentor.toLowerCase().includes(q) ||
                    (m.spesialisasi || '').toLowerCase().includes(q) ||
                    (m.no_hp || '').toLowerCase().includes(q) ||
                    (m.linked_username || '').toLowerCase().includes(q)
                );
            },
            formatPhone(e, target) {
                const digits = e.target.value.replace(/\D/g, '').slice(0, 13);
                const grouped = digits.match(/.{1,4}/g);
                this[target] = grouped ? grouped.join('-') : '';
                e.target.value = this[target];
            },
            formatEditPhone(e) {
                const digits = e.target.value.replace(/\D/g, '').slice(0, 13);
                const grouped = digits.match(/.{1,4}/g);
                this.editMentor.no_hp = grouped ? grouped.join('-') : '';
                e.target.value = this.editMentor.no_hp;
            },
            openEdit(m) {
                const digits = (m.no_hp || '').replace(/\D/g, '').slice(0, 13);
                const grouped = digits.match(/.{1,4}/g);
                this.editMentor = {
                    ...m,
                    no_hp: grouped ? grouped.join('-') : '',
                    id_user: m.id_user || '',
                };
                this.editModal = true;
            },
            openDelete(m) {
                this.deleteTarget = { nama_mentor: m.nama_mentor, delete_url: m.delete_url };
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