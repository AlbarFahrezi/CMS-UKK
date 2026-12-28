@extends('layouts.app')

@section('title', 'Kelola Akun Pengguna')

@section('content')
<div x-data="{ selectedRole: 'kasir', editUserModal: false, editUser: {}, editPassword: '', showEditPass: false, showAddPass: false, searchUser: '' }">
    <div class="mb-6">
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Kelola Akun Pengguna</h1>
        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">Tambahkan akun staff, kasir, mentor, atau direktur serta atur status aktif login.</p>
    </div>

    <div class="grid lg:grid-cols-12 gap-6">
        <div class="lg:col-span-4 bg-white dark:bg-[#0F172A] p-6 rounded-xl border border-slate-200/90 dark:border-slate-800 h-fit shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
            <h2 class="font-bold text-slate-900 dark:text-white text-sm mb-4">Tambah Akun Baru</h2>
            <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-3.5 text-sm">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Nama Lengkap</label>
                    <input type="text" name="nama_lengkap" required class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-xs sm:text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Username</label>
                    <input type="text" name="username" required class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 font-mono text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Password Awal (Min. 6 Karakter)</label>
                    <div class="relative">
                        <input :type="showAddPass ? 'text' : 'password'"
                               name="password"
                               required
                               minlength="6"
                               autocomplete="new-password"
                               placeholder="Min. 6 karakter"
                               oninvalid="this.setCustomValidity('Password wajib diisi minimal 6 karakter.')"
                               oninput="this.setCustomValidity('')"
                               class="w-full px-3 py-2 pr-10 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-xs sm:text-sm">
                        <button type="button"
                                @click="showAddPass = !showAddPass"
                                aria-label="Tampilkan atau sembunyikan password"
                                class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-300 cursor-pointer">
                            <span x-show="!showAddPass" class="flex items-center">
                                <i data-lucide="eye" class="w-4 h-4"></i>
                            </span>
                            <span x-show="showAddPass" x-cloak class="flex items-center">
                                <i data-lucide="eye-off" class="w-4 h-4"></i>
                            </span>
                        </button>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Role Hak Akses</label>
                    <select name="role" x-model="selectedRole" required class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-xs sm:text-sm">
                        <option value="kasir">Kasir</option>
                        <option value="mentor">Mentor</option>
                        <option value="admin">Administrator</option>
                        <option value="owner">Owner</option>
                    </select>
                </div>
                <div x-show="selectedRole === 'mentor'" x-cloak class="p-3 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-lg space-y-2">
                    <div class="text-xs font-semibold text-slate-700 dark:text-slate-300">Profil Tambahan Mentor</div>
                    <input type="text" name="spesialisasi" placeholder="Spesialisasi (Contoh: Laravel / UI-UX)" class="w-full px-3 py-1.5 border border-slate-200 dark:border-slate-700 rounded-md bg-white dark:bg-slate-800 text-xs">
                    <input type="text" name="no_hp" placeholder="No. HP Mentor" class="w-full px-3 py-1.5 border border-slate-200 dark:border-slate-700 rounded-md bg-white dark:bg-slate-800 text-xs">
                </div>
                <button type="submit" class="w-full py-2.5 rounded-lg bg-slate-900 dark:bg-blue-600 hover:bg-blue-600 text-white font-semibold text-xs transition-colors">
                    Buat Akun Pengguna
                </button>
            </form>
        </div>

        <div class="lg:col-span-8 bg-white dark:bg-[#0F172A] rounded-xl border border-slate-200/90 dark:border-slate-800 overflow-hidden shadow-[0_1px_2px_rgba(15,23,42,0.03)]">
            <div class="p-5 border-b border-slate-200/80 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <h2 class="font-bold text-slate-900 dark:text-white text-sm">Daftar Pengguna Terdaftar</h2>
                <div class="relative">
                    <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                    <input type="text" x-model="searchUser" placeholder="Cari nama atau username..."
                           class="pl-8 pr-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-xs focus:outline-none focus:ring-2 focus:ring-blue-600">
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-slate-50/90 dark:bg-slate-900/60 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 border-b border-slate-200/80 dark:border-slate-800">
                        <tr>
                            <th class="px-5 py-3">Pengguna</th>
                            <th class="px-5 py-3">Role</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                        @foreach($users as $u)
                            <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40"
                                x-show="'{{ strtolower($u->nama_lengkap . ' ' . $u->username . ' ' . $u->role) }}'.includes(searchUser.toLowerCase())">
                                <td class="px-5 py-3.5">
                                    <div class="font-semibold text-slate-900 dark:text-white">{{ $u->nama_lengkap }}</div>
                                    <div class="font-mono text-xs text-slate-400">{{ $u->username }}</div>
                                </td>
                                <td class="px-5 py-3.5 uppercase text-xs font-bold text-slate-700 dark:text-slate-300">{{ $u->role }}</td>
                                <td class="px-5 py-3.5">
                                    @if($u->is_active)
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 dark:bg-emerald-950/80 text-emerald-700 dark:text-emerald-300 border border-emerald-200/70 dark:border-emerald-800">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-50 dark:bg-rose-950/80 text-rose-700 dark:text-rose-300 border border-rose-200/70 dark:border-rose-800">
                                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> Nonaktif
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button"
                                                @click="editUser = {{ json_encode($u) }}; editPassword = ''; showEditPass = false; editUserModal = true; $nextTick(() => { if ($refs.editPassInput) $refs.editPassInput.setCustomValidity(''); })"
                                                class="px-2.5 py-1 rounded-md border border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 text-xs font-semibold text-slate-700 dark:text-slate-200">
                                            Edit
                                        </button>
                                        @if($u->id_user !== auth()->id())
                                            <form method="POST" action="{{ route('admin.users.toggle', $u->id_user) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="px-2.5 py-1 rounded-md text-xs font-semibold {{ $u->is_active ? 'bg-amber-50 dark:bg-amber-950/70 text-amber-700 dark:text-amber-300' : 'bg-emerald-50 dark:bg-emerald-950/70 text-emerald-700 dark:text-emerald-300' }}">
                                                    {{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-xs text-slate-400 px-2">Akun Anda</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div x-show="editUserModal" x-cloak class="fixed inset-0 z-50 bg-slate-950/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white dark:bg-[#0F172A] rounded-xl max-w-md w-full p-6 border border-slate-200 dark:border-slate-800 shadow-xl" @click.away="editUserModal = false">
            <h3 class="font-bold text-slate-900 dark:text-white text-base mb-4">Perbarui Data Pengguna</h3>
            <form method="POST" :action="'/admin/users/' + editUser.id_user" class="space-y-3.5 text-sm">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Nama Lengkap</label>
                    <input type="text" name="nama_lengkap" x-model="editUser.nama_lengkap" required class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-xs sm:text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Username</label>
                    <input type="text" name="username" x-model="editUser.username" required class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 font-mono text-xs sm:text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Role Hak Akses</label>
                    <select name="role" x-model="editUser.role" required class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-xs sm:text-sm">
                        <option value="kasir">Kasir</option>
                        <option value="mentor">Mentor</option>
                        <option value="admin">Administrator</option>
                        <option value="owner">Owner</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Password Baru (Min. 6 karakter, kosongkan jika tetap)</label>
                    <div class="relative">
                        <input x-ref="editPassInput"
                               :type="showEditPass ? 'text' : 'password'"
                               name="password"
                               x-model="editPassword"
                               minlength="6"
                               autocomplete="new-password"
                               placeholder="••••••"
                               oninvalid="this.setCustomValidity('Password baru minimal 6 karakter.')"
                               oninput="this.setCustomValidity('')"
                               class="w-full px-3 py-2 pr-10 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-xs sm:text-sm">
                        <button type="button"
                                @click="showEditPass = !showEditPass"
                                aria-label="Tampilkan atau sembunyikan password"
                                class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-300 cursor-pointer">
                            <span x-show="!showEditPass" class="flex items-center">
                                <i data-lucide="eye" class="w-4 h-4"></i>
                            </span>
                            <span x-show="showEditPass" x-cloak class="flex items-center">
                                <i data-lucide="eye-off" class="w-4 h-4"></i>
                            </span>
                        </button>
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="editUserModal = false" class="px-4 py-2 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-semibold">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 text-white text-xs font-semibold">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection