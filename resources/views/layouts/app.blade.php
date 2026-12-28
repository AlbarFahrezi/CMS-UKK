<!DOCTYPE html>
<html lang="id" class="h-full"
      x-data="{
          sidebarOpen: false,
          darkMode: localStorage.getItem('cms_dark') === 'true',
          toggleTheme() {
              this.darkMode = !this.darkMode;
              localStorage.setItem('cms_dark', this.darkMode);
          }
      }"
      :class="{ 'dark': darkMode }">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard') — CMS Course Management System</title>
    <link id="favicon" rel="icon" type="image/png" href="{{ asset('CMS.png') }}">
    <script>
        (function () {
            const img = new Image();
            img.src = "{{ asset('CMS.png') }}";
            img.onload = function () {
                const size = 128;
                const canvas = document.createElement('canvas');
                canvas.width = size;
                canvas.height = size;
                const ctx = canvas.getContext('2d');

                ctx.beginPath();
                ctx.arc(size / 2, size / 2, size / 2, 0, Math.PI * 2);
                ctx.closePath();
                ctx.clip();

                ctx.fillStyle = '#FFFFFF';
                ctx.fillRect(0, 0, size, size);

                // Kalibrasi zoom & geser sedikit ke kanan-bawah agar tulisan CMS + toga pas di tengah
                const scale = 1.48;
                const drawSize = size * scale;
                const offsetX = (size - drawSize) / 2 + (size * 0.045);
                const offsetY = (size - drawSize) / 2 + (size * 0.06);
                ctx.drawImage(img, offsetX, offsetY, drawSize, drawSize);

                const link = document.getElementById('favicon');
                if (link) link.href = canvas.toDataURL('image/png');
            };
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'system-ui', 'sans-serif'],
                        mono: ['"JetBrains Mono"', 'monospace'],
                    }
                }
            }
        }
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        [x-cloak] { display: none !important; }
        .tabular-nums { font-variant-numeric: tabular-nums; }

        /* Low-Glare Eye-Comfort Override untuk Light Mode */
        html:not(.dark) .bg-white {
            background-color: #F7F9FC !important;
        }
        html:not(.dark) .bg-slate-50,
        html:not(.dark) .bg-slate-50\/90,
        html:not(.dark) .bg-slate-50\/80,
        html:not(.dark) .bg-slate-50\/70 {
            background-color: #E9EEF5 !important;
        }
        html:not(.dark) .border-slate-200,
        html:not(.dark) .border-slate-200\/90,
        html:not(.dark) .border-slate-200\/80 {
            border-color: #CBD5E1 !important;
        }
        html:not(.dark) .divide-slate-200\/90 > :not([hidden]) ~ :not([hidden]),
        html:not(.dark) .divide-slate-100 > :not([hidden]) ~ :not([hidden]) {
            border-color: #D5DEE9 !important;
        }

        /* Global Inline Form Validation (Menggantikan popup bawaan browser) */
        .cms-input-error {
            border-color: #f43f5e !important;
            background-color: rgba(255, 241, 242, 0.5) !important;
            box-shadow: 0 0 0 3px rgba(244, 63, 94, 0.14) !important;
        }
        .cms-input-error:focus {
            outline: none !important;
        }
        .dark .cms-input-error {
            border-color: #fb7185 !important;
            background-color: rgba(136, 19, 55, 0.18) !important;
            box-shadow: 0 0 0 3px rgba(251, 113, 133, 0.16) !important;
        }
        .cms-inline-error {
            margin-top: 0.375rem;
            display: flex;
            align-items: center;
            gap: 0.375rem;
            font-size: 11px;
            line-height: 1.35;
            font-weight: 500;
            color: #e11d48;
        }
        .dark .cms-inline-error {
            color: #fb7185;
        }
        @keyframes cmsShakeX {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-4px); }
            75% { transform: translateX(4px); }
        }
        .cms-shake {
            animation: cmsShakeX 0.25s ease-in-out;
        }

        @media print {
            .no-print { display: none !important; }
            body, main { background: #fff !important; color: #000 !important; padding: 0 !important; }
        }
    </style>
</head>
<body class="h-full bg-[#DFE6F0] dark:bg-[#090D16] text-slate-800 dark:text-slate-200 antialiased transition-colors duration-150">
@php
    $user = auth()->user();
    $role = $user->role;
    $initials = collect(explode(' ', $user->nama_lengkap))->map(fn($w) => strtoupper(substr($w, 0, 1)))->take(2)->join('');
    $roleLabel = match($role) {
        'admin' => 'Administrator',
        'kasir' => 'Front Office & Kasir',
        'mentor' => 'Mentor Pengajar',
        'owner' => 'Owner / Direktur',
        default => ucfirst($role),
    };

    $mentorNotifs = collect();
    $nowWib = now()->timezone('Asia/Jakarta');
    $todayKey = $nowWib->format('Y-m-d');

    if ($role === 'mentor') {
        $hariMap = [0 => 'Minggu', 1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu'];
        $hariIni = $hariMap[$nowWib->dayOfWeek];
        $hariBesok = $hariMap[$nowWib->copy()->addDay()->dayOfWeek];

        $hasIdUser = \Illuminate\Support\Facades\Schema::hasColumn('mentors', 'id_user');
        $rawClasses = \Illuminate\Support\Facades\DB::table('classes')
            ->join('courses', 'classes.id_course', '=', 'courses.id_course')
            ->join('mentors', 'classes.id_mentor', '=', 'mentors.id_mentor')
            ->where(function ($q) use ($user, $hasIdUser) {
                if ($hasIdUser) {
                    $q->where('mentors.id_user', $user->id_user)
                      ->orWhere('mentors.nama_mentor', $user->nama_lengkap);
                } else {
                    $q->where('mentors.nama_mentor', $user->nama_lengkap);
                }
            })
            ->select('classes.id_class', 'classes.nama_kelas', 'classes.jadwal_hari_jam', 'classes.ruangan', 'courses.nama_kursus')
            ->get();

        $mentorNotifs = $rawClasses->map(function ($item) use ($hariIni, $hariBesok) {
            $isToday = stripos($item->jadwal_hari_jam, $hariIni) !== false;
            $isTomorrow = !$isToday && stripos($item->jadwal_hari_jam, $hariBesok) !== false;

            return [
                'id' => $item->id_class,
                'nama_kelas' => $item->nama_kelas,
                'nama_kursus' => $item->nama_kursus,
                'jadwal_hari_jam' => $item->jadwal_hari_jam,
                'ruangan' => $item->ruangan,
                'status' => $isToday ? 'today' : ($isTomorrow ? 'tomorrow' : 'regular'),
                'label' => $isToday ? 'Mengajar Hari Ini' : ($isTomorrow ? 'Jadwal Besok' : 'Jadwal Rutin'),
                'priority' => $isToday ? 1 : ($isTomorrow ? 2 : 3),
            ];
        })->sortBy('priority')->values();
    }

    $todaySchedules = $mentorNotifs->where('status', 'today')->values();
@endphp

<div class="min-h-screen flex">
    <!-- Mobile Backdrop -->
    <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false"
         class="fixed inset-0 z-40 bg-slate-950/50 backdrop-blur-xs lg:hidden"></div>

    <!-- Adaptive Low-Glare Light / Dark Sidebar -->
    <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
           class="fixed lg:sticky top-0 left-0 z-50 h-screen w-64 bg-[#EDF1F7] dark:bg-[#0F172A] text-slate-600 dark:text-slate-400 border-r border-slate-300/80 dark:border-slate-800/90 flex flex-col transition-colors duration-150 ease-out no-print shrink-0">
        
        <!-- Seamless Adaptive Brand Header -->
        <div class="h-20 px-4 border-b border-slate-300/80 dark:border-slate-800/90 flex items-center justify-between gap-2 shrink-0">
            <a href="{{ route('dashboard') }}" class="flex-1 h-full flex items-center justify-center overflow-hidden">
                <img src="{{ asset('CMS.png') }}"
                     alt="CMS Course Management System"
                     class="w-44 h-auto max-w-none object-contain mix-blend-multiply dark:invert dark:hue-rotate-180 dark:mix-blend-lighten transition-all duration-150">
            </a>
            <button @click="sidebarOpen = false" class="lg:hidden p-1.5 text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <!-- Menu -->
        <nav class="flex-1 overflow-y-auto px-3 py-5 space-y-6 text-[13px]">
            <div>
                <div class="px-3 mb-2 text-[10px] font-bold uppercase tracking-widest text-slate-500 dark:text-slate-500">Utama</div>
                <a href="{{ route('dashboard') }}"
                   class="group flex items-center justify-between px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('dashboard') ? 'bg-orange-500/12 dark:bg-white/10 text-orange-700 dark:text-white font-semibold' : 'text-slate-700 dark:text-slate-400 hover:bg-slate-200/70 dark:hover:bg-white/5 hover:text-slate-900 dark:hover:text-slate-200' }}">
                    <span class="flex items-center gap-2.5">
                        <i data-lucide="layout-grid" class="w-4 h-4 {{ request()->routeIs('dashboard') ? 'text-orange-600 dark:text-orange-400' : 'text-slate-500 dark:text-slate-500 group-hover:text-slate-800 dark:group-hover:text-slate-300' }}"></i>
                        <span>Dashboard & Kuota</span>
                    </span>
                    @if(request()->routeIs('dashboard'))
                        <span class="w-1.5 h-1.5 rounded-full bg-orange-500 dark:bg-orange-400"></span>
                    @endif
                </a>
            </div>

            @if($role === 'admin')
            <div>
                <div class="px-3 mb-2 text-[10px] font-bold uppercase tracking-widest text-slate-500 dark:text-slate-500">Akademik & Master</div>
                <div class="space-y-1">
                    <a href="{{ route('admin.courses') }}"
                       class="group flex items-center justify-between px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('admin.courses') ? 'bg-orange-500/12 dark:bg-white/10 text-orange-700 dark:text-white font-semibold' : 'text-slate-700 dark:text-slate-400 hover:bg-slate-200/70 dark:hover:bg-white/5 hover:text-slate-900 dark:hover:text-slate-200' }}">
                        <span class="flex items-center gap-2.5">
                            <i data-lucide="layers" class="w-4 h-4 {{ request()->routeIs('admin.courses') ? 'text-orange-600 dark:text-orange-400' : 'text-slate-500 dark:text-slate-500 group-hover:text-slate-800 dark:group-hover:text-slate-300' }}"></i>
                            <span>Program & Jadwal Kelas</span>
                        </span>
                        @if(request()->routeIs('admin.courses'))
                            <span class="w-1.5 h-1.5 rounded-full bg-orange-500 dark:bg-orange-400"></span>
                        @endif
                    </a>
                    <a href="{{ route('admin.mentors') }}"
                       class="group flex items-center justify-between px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('admin.mentors') ? 'bg-orange-500/12 dark:bg-white/10 text-orange-700 dark:text-white font-semibold' : 'text-slate-700 dark:text-slate-400 hover:bg-slate-200/70 dark:hover:bg-white/5 hover:text-slate-900 dark:hover:text-slate-200' }}">
                        <span class="flex items-center gap-2.5">
                            <i data-lucide="user-check" class="w-4 h-4 {{ request()->routeIs('admin.mentors') ? 'text-orange-600 dark:text-orange-400' : 'text-slate-500 dark:text-slate-500 group-hover:text-slate-800 dark:group-hover:text-slate-300' }}"></i>
                            <span>Data Mentor Pengajar</span>
                        </span>
                        @if(request()->routeIs('admin.mentors'))
                            <span class="w-1.5 h-1.5 rounded-full bg-orange-500 dark:bg-orange-400"></span>
                        @endif
                    </a>
                    <a href="{{ route('admin.students') }}"
                       class="group flex items-center justify-between px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('admin.students') ? 'bg-orange-500/12 dark:bg-white/10 text-orange-700 dark:text-white font-semibold' : 'text-slate-700 dark:text-slate-400 hover:bg-slate-200/70 dark:hover:bg-white/5 hover:text-slate-900 dark:hover:text-slate-200' }}">
                        <span class="flex items-center gap-2.5">
                            <i data-lucide="graduation-cap" class="w-4 h-4 {{ request()->routeIs('admin.students') ? 'text-orange-600 dark:text-orange-400' : 'text-slate-500 dark:text-slate-500 group-hover:text-slate-800 dark:group-hover:text-slate-300' }}"></i>
                            <span>Master Data Peserta</span>
                        </span>
                        @if(request()->routeIs('admin.students'))
                            <span class="w-1.5 h-1.5 rounded-full bg-orange-500 dark:bg-orange-400"></span>
                        @endif
                    </a>
                    <a href="{{ route('admin.users') }}"
                       class="group flex items-center justify-between px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('admin.users') ? 'bg-orange-500/12 dark:bg-white/10 text-orange-700 dark:text-white font-semibold' : 'text-slate-700 dark:text-slate-400 hover:bg-slate-200/70 dark:hover:bg-white/5 hover:text-slate-900 dark:hover:text-slate-200' }}">
                        <span class="flex items-center gap-2.5">
                            <i data-lucide="users" class="w-4 h-4 {{ request()->routeIs('admin.users') ? 'text-orange-600 dark:text-orange-400' : 'text-slate-500 dark:text-slate-500 group-hover:text-slate-800 dark:group-hover:text-slate-300' }}"></i>
                            <span>Kelola Akun Pengguna</span>
                        </span>
                        @if(request()->routeIs('admin.users'))
                            <span class="w-1.5 h-1.5 rounded-full bg-orange-500 dark:bg-orange-400"></span>
                        @endif
                    </a>
                </div>
            </div>
            @endif

            @if(in_array($role, ['kasir', 'admin']))
            <div>
                <div class="px-3 mb-2 text-[10px] font-bold uppercase tracking-widest text-slate-500 dark:text-slate-500">Pendaftaran</div>
                <a href="{{ route('kasir.transaksi') }}"
                   class="group flex items-center justify-between px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('kasir.transaksi') ? 'bg-orange-500/12 dark:bg-white/10 text-orange-700 dark:text-white font-semibold' : 'text-slate-700 dark:text-slate-400 hover:bg-slate-200/70 dark:hover:bg-white/5 hover:text-slate-900 dark:hover:text-slate-200' }}">
                    <span class="flex items-center gap-2.5">
                        <i data-lucide="receipt" class="w-4 h-4 {{ request()->routeIs('kasir.transaksi') ? 'text-orange-600 dark:text-orange-400' : 'text-slate-500 dark:text-slate-500 group-hover:text-slate-800 dark:group-hover:text-slate-300' }}"></i>
                        <span>Registrasi & Kasir</span>
                    </span>
                    @if(request()->routeIs('kasir.transaksi'))
                        <span class="w-1.5 h-1.5 rounded-full bg-orange-500 dark:bg-orange-400"></span>
                    @endif
                </a>
            </div>
            @endif

            @if($role === 'mentor')
            <div>
                <div class="px-3 mb-2 text-[10px] font-bold uppercase tracking-widest text-slate-500 dark:text-slate-500">Pengajaran</div>
                <a href="{{ route('mentor.kelas') }}"
                   class="group flex items-center justify-between px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('mentor.kelas') ? 'bg-orange-500/12 dark:bg-white/10 text-orange-700 dark:text-white font-semibold' : 'text-slate-700 dark:text-slate-400 hover:bg-slate-200/70 dark:hover:bg-white/5 hover:text-slate-900 dark:hover:text-slate-200' }}">
                    <span class="flex items-center gap-2.5">
                        <i data-lucide="book-open-check" class="w-4 h-4 {{ request()->routeIs('mentor.kelas') ? 'text-orange-600 dark:text-orange-400' : 'text-slate-500 dark:text-slate-500 group-hover:text-slate-800 dark:group-hover:text-slate-300' }}"></i>
                        <span>Kelas & Peserta Saya</span>
                    </span>
                    @if($todaySchedules->count() > 0)
                        <span class="px-1.5 py-0.5 rounded bg-orange-500 text-white text-[10px] font-bold leading-none">Hari Ini</span>
                    @elseif(request()->routeIs('mentor.kelas'))
                        <span class="w-1.5 h-1.5 rounded-full bg-orange-500 dark:bg-orange-400"></span>
                    @endif
                </a>
            </div>
            @endif

            @if(in_array($role, ['owner', 'admin']))
            <div>
                <div class="px-3 mb-2 text-[10px] font-bold uppercase tracking-widest text-slate-500 dark:text-slate-500">Laporan & Audit</div>
                <div class="space-y-1">
                    <a href="{{ route('owner.produk') }}"
                       class="group flex items-center justify-between px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('owner.produk') ? 'bg-orange-500/12 dark:bg-white/10 text-orange-700 dark:text-white font-semibold' : 'text-slate-700 dark:text-slate-400 hover:bg-slate-200/70 dark:hover:bg-white/5 hover:text-slate-900 dark:hover:text-slate-200' }}">
                        <span class="flex items-center gap-2.5">
                            <i data-lucide="book-marked" class="w-4 h-4 {{ request()->routeIs('owner.produk') ? 'text-orange-600 dark:text-orange-400' : 'text-slate-500 dark:text-slate-500 group-hover:text-slate-800 dark:group-hover:text-slate-300' }}"></i>
                            <span>Katalog Program Kursus</span>
                        </span>
                        @if(request()->routeIs('owner.produk'))
                            <span class="w-1.5 h-1.5 rounded-full bg-orange-500 dark:bg-orange-400"></span>
                        @endif
                    </a>
                    <a href="{{ route('owner.laporan') }}"
                       class="group flex items-center justify-between px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('owner.laporan') ? 'bg-orange-500/12 dark:bg-white/10 text-orange-700 dark:text-white font-semibold' : 'text-slate-700 dark:text-slate-400 hover:bg-slate-200/70 dark:hover:bg-white/5 hover:text-slate-900 dark:hover:text-slate-200' }}">
                        <span class="flex items-center gap-2.5">
                            <i data-lucide="bar-chart-2" class="w-4 h-4 {{ request()->routeIs('owner.laporan') ? 'text-orange-600 dark:text-orange-400' : 'text-slate-500 dark:text-slate-500 group-hover:text-slate-800 dark:group-hover:text-slate-300' }}"></i>
                            <span>Laporan Keuangan</span>
                        </span>
                        @if(request()->routeIs('owner.laporan'))
                            <span class="w-1.5 h-1.5 rounded-full bg-orange-500 dark:bg-orange-400"></span>
                        @endif
                    </a>
                    <a href="{{ route('owner.logs') }}"
                       class="group flex items-center justify-between px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('owner.logs') ? 'bg-orange-500/12 dark:bg-white/10 text-orange-700 dark:text-white font-semibold' : 'text-slate-700 dark:text-slate-400 hover:bg-slate-200/70 dark:hover:bg-white/5 hover:text-slate-900 dark:hover:text-slate-200' }}">
                        <span class="flex items-center gap-2.5">
                            <i data-lucide="history" class="w-4 h-4 {{ request()->routeIs('owner.logs') ? 'text-orange-600 dark:text-orange-400' : 'text-slate-500 dark:text-slate-500 group-hover:text-slate-800 dark:group-hover:text-slate-300' }}"></i>
                            <span>Riwayat Aktivitas</span>
                        </span>
                        @if(request()->routeIs('owner.logs'))
                            <span class="w-1.5 h-1.5 rounded-full bg-orange-500 dark:bg-orange-400"></span>
                        @endif
                    </a>
                </div>
            </div>
            @endif
        </nav>

        <!-- Adaptive Account Footer -->
        <div class="p-4 border-t border-slate-300/80 dark:border-slate-800/80 bg-[#E4E9F1] dark:bg-[#0B1120] shrink-0">
            <div class="flex items-center gap-3 mb-3">
                <div class="w-8 h-8 rounded-full bg-[#F7F9FC] dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-bold text-xs flex items-center justify-center shrink-0">
                    {{ $initials }}
                </div>
                <div class="min-w-0 flex-1">
                    <div class="font-semibold text-xs text-slate-900 dark:text-white truncate">{{ $user->nama_lengkap }}</div>
                    <div class="text-[11px] text-slate-500 dark:text-slate-400 truncate">{{ $roleLabel }}</div>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full flex items-center justify-center gap-2 py-1.5 rounded-lg bg-[#F7F9FC] dark:bg-slate-900 hover:bg-rose-600 dark:hover:bg-rose-600/90 text-slate-700 dark:text-slate-400 hover:text-white border border-slate-300 dark:border-slate-800 hover:border-rose-600 text-xs font-semibold transition">
                    <i data-lucide="log-out" class="w-3.5 h-3.5"></i>
                    <span>Keluar Sesi</span>
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col min-w-0">
        <!-- Soft-Tinted Top Utility Bar -->
        <header class="sticky top-0 z-30 h-16 bg-[#EDF1F7]/95 dark:bg-[#0F172A]/90 backdrop-blur-md border-b border-slate-300/80 dark:border-slate-800 px-4 sm:px-8 flex items-center justify-between no-print">
            <div class="flex items-center gap-3">
                <button @click="sidebarOpen = true" class="lg:hidden p-1.5 rounded-lg border border-slate-300 dark:border-slate-700 text-slate-600 dark:text-slate-300">
                    <i data-lucide="menu" class="w-4 h-4"></i>
                </button>
                <div class="flex items-center gap-2 text-xs">
                    <a href="{{ route('dashboard') }}" class="font-semibold text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200">CMS</a>
                    <span class="text-slate-400 dark:text-slate-700">/</span>
                    <span class="font-semibold text-slate-800 dark:text-slate-100">@yield('title', 'Dashboard')</span>
                </div>
            </div>

            <div class="flex items-center gap-2.5 text-xs">
                @if($role === 'mentor')
                <!-- Notification Bell Dropdown for Mentor -->
                <div class="relative" x-data="notifSystem(@js($mentorNotifs), '{{ $todayKey }}')" @click.outside="openNotif = false">
                    <button type="button" @click="openNotif = !openNotif"
                            class="relative inline-flex items-center justify-center p-2 rounded-lg border border-slate-300 dark:border-slate-700 bg-[#F7F9FC] dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-200/70 dark:hover:bg-slate-700 transition"
                            title="Notifikasi Jadwal Mengajar">
                        <i data-lucide="bell" class="w-4 h-4"></i>
                        <template x-if="badgeCount > 0">
                            <span class="absolute -top-1.5 -right-1.5 min-w-[18px] h-[18px] px-1 rounded-full bg-orange-600 text-white text-[10px] font-bold flex items-center justify-center shadow-xs">
                                <span x-text="badgeCount"></span>
                            </span>
                        </template>
                    </button>

                    <!-- Dropdown Panel -->
                    <div x-show="openNotif" x-cloak
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 translate-y-1"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         class="absolute right-0 mt-2 w-80 sm:w-96 rounded-xl bg-white dark:bg-[#0F172A] border border-slate-300 dark:border-slate-700 shadow-xl overflow-hidden z-50">
                        <div class="px-4 py-3 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                            <div>
                                <div class="font-bold text-slate-900 dark:text-white text-xs">Pengingat Jadwal Mengajar</div>
                                <div class="text-[11px] text-slate-500 dark:text-slate-400">Sinkron otomatis dengan jadwal kelas Anda</div>
                            </div>
                            <button type="button" x-show="badgeCount > 0" @click="markAllRead()"
                                    class="text-[11px] font-semibold text-orange-600 dark:text-orange-400 hover:underline">
                                Tandai dibaca
                            </button>
                        </div>

                        <div class="max-h-72 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800">
                            <template x-if="schedules.length === 0">
                                <div class="p-6 text-center text-xs text-slate-400">
                                    Belum ada jadwal kelas yang ditugaskan.
                                </div>
                            </template>

                            <template x-for="item in schedules" :key="item.id">
                                <a href="{{ route('mentor.kelas') }}" class="block p-3.5 hover:bg-slate-50 dark:hover:bg-slate-800/60 transition">
                                    <div class="flex items-center justify-between gap-2 mb-1">
                                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-[10px] font-bold uppercase"
                                              :class="item.status === 'today'
                                                  ? 'bg-orange-100 dark:bg-orange-500/20 text-orange-700 dark:text-orange-300'
                                                  : (item.status === 'tomorrow'
                                                      ? 'bg-blue-100 dark:bg-blue-500/20 text-blue-700 dark:text-blue-300'
                                                      : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400')"
                                              x-text="item.label"></span>
                                        <span class="text-[11px] font-mono text-slate-500 dark:text-slate-400" x-text="item.ruangan"></span>
                                    </div>
                                    <div class="font-bold text-slate-900 dark:text-white text-xs" x-text="item.nama_kelas"></div>
                                    <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5" x-text="item.nama_kursus + ' • ' + item.jadwal_hari_jam"></div>
                                </a>
                            </template>
                        </div>

                        <div class="p-3 bg-slate-50 dark:bg-slate-900/80 border-t border-slate-200 dark:border-slate-800 flex items-center justify-between gap-2">
                            <button type="button" @click="enableBrowserNotif()"
                                    class="inline-flex items-center gap-1.5 text-[11px] font-semibold"
                                    :class="browserNotifActive ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-700 dark:text-slate-300 hover:text-orange-600'">
                                <i data-lucide="bell-ring" class="w-3.5 h-3.5"></i>
                                <span x-text="browserNotifActive ? 'Notifikasi Browser Aktif' : 'Aktifkan Notifikasi Browser'"></span>
                            </button>
                            <a href="{{ route('mentor.kelas') }}" class="text-[11px] font-bold text-blue-600 dark:text-blue-400 hover:underline">
                                Buka Kelas →
                            </a>
                        </div>
                    </div>
                </div>
                @endif

                <button type="button" @click="toggleTheme()"
                        class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-[#F7F9FC] dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-medium hover:bg-slate-200/70 dark:hover:bg-slate-700 transition">
                    <i x-show="!darkMode" data-lucide="moon" class="w-3.5 h-3.5"></i>
                    <i x-show="darkMode" x-cloak data-lucide="sun" class="w-3.5 h-3.5 text-amber-400"></i>
                    <span x-text="darkMode ? 'Terang' : 'Gelap'" class="hidden sm:inline"></span>
                </button>

                <span class="hidden md:inline-flex items-center px-2.5 py-1.5 rounded-lg bg-slate-200/80 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-semibold">
                    {{ $roleLabel }}
                </span>

                <!-- Live Clock -->
                <span x-data="{
                        waktu: '',
                        updateJam() {
                            const now = new Date();
                            const tgl = now.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric', timeZone: 'Asia/Jakarta' });
                            const jam = now.toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit', second: '2-digit', timeZone: 'Asia/Jakarta' });
                            this.waktu = `${tgl} • ${jam} WIB`;
                        }
                      }"
                      x-init="updateJam(); setInterval(() => updateJam(), 1000)"
                      x-text="waktu"
                      class="text-slate-600 dark:text-slate-400 font-mono text-[11px] bg-[#F7F9FC] dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 px-2.5 py-1.5 rounded-lg hidden sm:inline tabular-nums">
                </span>
            </div>
        </header>

        <main class="flex-1 p-5 sm:p-8 max-w-6xl w-full mx-auto">
            <!-- Smart Teaching Reminder Banner for Mentor -->
            @if($role === 'mentor' && $todaySchedules->count() > 0)
                <div x-data="{ dismissToday: false }" x-show="!dismissToday"
                     class="mb-6 p-4 rounded-xl bg-orange-500/10 dark:bg-orange-500/15 border border-orange-400/50 dark:border-orange-500/30 flex flex-col sm:flex-row sm:items-center justify-between gap-3 no-print">
                    <div class="flex items-start sm:items-center gap-3">
                        <div class="w-9 h-9 rounded-lg bg-orange-600 text-white flex items-center justify-center shrink-0">
                            <i data-lucide="bell-ring" class="w-4 h-4"></i>
                        </div>
                        <div class="text-xs sm:text-sm">
                            <div class="font-bold text-slate-900 dark:text-white">
                                Pengingat Mengajar Hari Ini ({{ $todaySchedules->count() }} Kelas)
                            </div>
                            <div class="text-slate-600 dark:text-slate-300 mt-0.5">
                                @foreach($todaySchedules as $idx => $ts)
                                    <span class="font-semibold text-orange-700 dark:text-orange-300">{{ $ts['nama_kelas'] }}</span> ({{ $ts['jadwal_hari_jam'] }} • {{ $ts['ruangan'] }}){{ $idx + 1 < $todaySchedules->count() ? ', ' : '' }}
                                @endforeach
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 self-end sm:self-center shrink-0">
                        <a href="{{ route('mentor.kelas') }}"
                           class="px-3 py-1.5 rounded-lg bg-orange-600 hover:bg-orange-700 text-white text-xs font-semibold transition">
                            Lihat Kelas & Peserta
                        </a>
                        <button type="button" @click="dismissToday = true" class="p-1.5 text-slate-400 hover:text-slate-700 dark:hover:text-white" title="Tutup sementara">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>
            @endif

            @if(session('success'))
                <div x-data="{ show: true }" x-show="show"
                     class="mb-6 p-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/70 border border-emerald-300 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-xs sm:text-sm flex items-center justify-between gap-3 no-print">
                    <div class="flex items-center gap-2.5 font-medium">
                        <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600 shrink-0"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                    <button @click="show = false" class="text-emerald-600 hover:text-emerald-900">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>
            @endif

            @if(session('error'))
                <div x-data="{ show: true }" x-show="show"
                     class="mb-6 p-3.5 rounded-xl bg-rose-50 dark:bg-rose-950/70 border border-rose-300 dark:border-rose-800 text-rose-800 dark:text-rose-200 text-xs sm:text-sm flex items-center justify-between gap-3 no-print">
                    <div class="flex items-center gap-2.5 font-medium">
                        <i data-lucide="alert-circle" class="w-4 h-4 text-rose-600 shrink-0"></i>
                        <span>{{ session('error') }}</span>
                    </div>
                    <button @click="show = false" class="text-rose-600 hover:text-rose-900">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>
            @endif

            @if($errors->any())
                <div class="mb-6 p-3.5 rounded-xl bg-rose-50 dark:bg-rose-950/70 border border-rose-300 dark:border-rose-800 text-rose-800 dark:text-rose-200 text-xs no-print">
                    <div class="font-bold mb-1">Periksa kembali isian berikut:</div>
                    <ul class="list-disc pl-5 space-y-0.5">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<script>
    function notifSystem(schedules, todayKey) {
        return {
            openNotif: false,
            schedules: schedules,
            readToday: localStorage.getItem('cms_notif_read_' + todayKey) === 'true',
            browserNotifActive: ('Notification' in window) && Notification.permission === 'granted',
            get badgeCount() {
                if (this.readToday) return 0;
                return this.schedules.filter(s => s.status === 'today' || s.status === 'tomorrow').length;
            },
            markAllRead() {
                this.readToday = true;
                localStorage.setItem('cms_notif_read_' + todayKey, 'true');
            },
            async enableBrowserNotif() {
                if (!('Notification' in window)) {
                    alert('Browser ini tidak mendukung notifikasi desktop.');
                    return;
                }
                const perm = await Notification.requestPermission();
                this.browserNotifActive = (perm === 'granted');
                if (perm === 'granted') {
                    const todayClasses = this.schedules.filter(s => s.status === 'today');
                    const msg = todayClasses.length > 0
                        ? `Pengingat aktif! Hari ini Anda mengajar ${todayClasses[0].nama_kelas} (${todayClasses[0].jadwal_hari_jam}) di ${todayClasses[0].ruangan}.`
                        : 'Pengingat jadwal mengajar aktif. Anda akan diberi tahu saat ada jadwal kelas.';
                    new Notification('CMS • Pengingat Mengajar', {
                        body: msg,
                        icon: '{{ asset("CMS.png") }}'
                    });
                }
            }
        }
    }

    (function () {
        const ERROR_ICON = `
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                 style="flex-shrink:0;" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="8" x2="12" y2="12"></line>
                <line x1="12" y1="16" x2="12.01" y2="16"></line>
            </svg>
        `;

        function cleanLabelText(text) {
            return (text || '')
                .replace(/\(.*?\)/g, '')
                .replace(/\*/g, '')
                .replace(/:/g, '')
                .replace(/\s+/g, ' ')
                .trim();
        }

        function getFieldLabel(el) {
            if (el.dataset.label) return el.dataset.label.trim();

            if (el.id) {
                const selector = window.CSS && CSS.escape ? CSS.escape(el.id) : el.id;
                const explicit = document.querySelector(`label[for="${selector}"]`);
                if (explicit) {
                    const text = cleanLabelText(explicit.textContent);
                    if (text) return text;
                }
            }

            const wrapper = el.parentElement;
            if (wrapper && wrapper.tagName !== 'FORM') {
                const sameLevel = wrapper.querySelector('label');
                if (sameLevel) {
                    const text = cleanLabelText(sameLevel.textContent);
                    if (text) return text;
                }
                if (wrapper.classList.contains('relative') && wrapper.parentElement && wrapper.parentElement.tagName !== 'FORM') {
                    const parentLabel = wrapper.parentElement.querySelector('label');
                    if (parentLabel) {
                        const text = cleanLabelText(parentLabel.textContent);
                        if (text) return text;
                    }
                }
            }

            return 'Kolom ini';
        }

        function getErrorAnchor(el) {
            const parent = el.parentElement;
            // Supaya posisi ikon mata pada input password tidak bergeser turun
            if (parent && parent.classList.contains('relative') && parent.querySelector('button, i, svg')) {
                return parent;
            }
            return el;
        }

        function clearFieldError(el) {
            if (!el || !el.classList) return;
            el.classList.remove('cms-input-error');
            el.removeAttribute('aria-invalid');
            const anchor = getErrorAnchor(el);
            const next = anchor.nextElementSibling;
            if (next && next.classList.contains('cms-inline-error')) {
                next.remove();
            }
        }

        function clearFormErrors(form) {
            form.querySelectorAll('.cms-input-error').forEach(el => {
                el.classList.remove('cms-input-error');
                el.removeAttribute('aria-invalid');
            });
            form.querySelectorAll('.cms-inline-error').forEach(el => el.remove());
        }

        function getValidationMessage(el) {
            const label = getFieldLabel(el);
            const val = el.value || '';
            const isTextLike = ['text', 'search', 'email', 'url', 'tel', 'password'].includes(el.type) || el.tagName === 'TEXTAREA';

            if (el.hasAttribute('required')) {
                if (el.type === 'checkbox') {
                    if (!el.checked) return `${label} wajib dicentang.`;
                } else if (el.tagName === 'SELECT') {
                    if (!val) return `${label} wajib dipilih.`;
                } else if (el.type === 'file') {
                    if (!el.files || el.files.length === 0) return `${label} wajib dipilih.`;
                } else if (el.type === 'password' && val === '') {
                    return `${label} wajib diisi.`;
                } else if (isTextLike && el.type !== 'password' && val.trim() === '') {
                    return `${label} wajib diisi.`;
                } else if (el.validity && el.validity.valueMissing) {
                    return `${label} wajib diisi.`;
                }
            }

            const minLenAttr = el.getAttribute('minlength');
            if (minLenAttr && val.length > 0 && val.length < parseInt(minLenAttr, 10)) {
                return `${label} minimal ${minLenAttr} karakter.`;
            }

            if (el.validity && el.validity.tooLong) {
                return `${label} maksimal ${el.maxLength} karakter.`;
            }

            if (el.type === 'email' && val.trim() !== '' && el.validity && el.validity.typeMismatch) {
                return 'Format email tidak valid.';
            }

            if (el.type === 'url' && val.trim() !== '' && el.validity && el.validity.typeMismatch) {
                return 'Format URL tidak valid.';
            }

            if (el.validity && el.validity.rangeUnderflow) {
                return `${label} minimal ${el.min}.`;
            }

            if (el.validity && el.validity.rangeOverflow) {
                return `${label} maksimal ${el.max}.`;
            }

            if (el.validity && el.validity.patternMismatch) {
                return `Format ${label.toLowerCase()} tidak sesuai.`;
            }

            if (el.validity && el.validity.badInput) {
                return `Format ${label.toLowerCase()} tidak valid.`;
            }

            return '';
        }

        function showFieldError(el, message) {
            clearFieldError(el);
            el.classList.add('cms-input-error');
            el.setAttribute('aria-invalid', 'true');

            const p = document.createElement('p');
            p.className = 'cms-inline-error cms-shake';
            p.innerHTML = `${ERROR_ICON}<span></span>`;
            p.querySelector('span').textContent = message;

            const anchor = getErrorAnchor(el);
            anchor.insertAdjacentElement('afterend', p);
        }

        function enableAutoValidate(root) {
            const scope = root && root.querySelectorAll ? root : document;
            scope.querySelectorAll('form').forEach(form => {
                if (!form.hasAttribute('novalidate') && !form.hasAttribute('data-native-validation')) {
                    form.setAttribute('data-auto-validate', '1');
                    form.noValidate = true;
                }
            });
            if (root && root.tagName === 'FORM' && !root.hasAttribute('novalidate') && !root.hasAttribute('data-native-validation')) {
                root.setAttribute('data-auto-validate', '1');
                root.noValidate = true;
            }
        }

        enableAutoValidate(document);
        if (document.body) {
            const observer = new MutationObserver(mutations => {
                for (const m of mutations) {
                    m.addedNodes.forEach(node => {
                        if (node.nodeType === 1) enableAutoValidate(node);
                    });
                }
            });
            observer.observe(document.body, { childList: true, subtree: true });
        }

        document.addEventListener('submit', function (e) {
            const form = e.target;
            if (!form || form.tagName !== 'FORM' || !form.hasAttribute('data-auto-validate')) return;

            clearFormErrors(form);

            const fields = form.querySelectorAll('input, select, textarea');
            const erroredRadios = new Set();
            let firstInvalid = null;

            fields.forEach(el => {
                if (el.disabled || el.type === 'hidden' || el.type === 'submit' || el.type === 'button' || el.type === 'reset') return;
                // Lewati input yang sedang tersembunyi (misal x-show="false")
                if (el.getClientRects().length === 0) return;

                if (el.type === 'radio') {
                    const checked = form.querySelector(`input[type="radio"][name="${el.name.replace(/"/g, '\\"')}"]:checked`);
                    if (el.required && !checked && !erroredRadios.has(el.name)) {
                        erroredRadios.add(el.name);
                        showFieldError(el, `${getFieldLabel(el)} wajib dipilih.`);
                        if (!firstInvalid) firstInvalid = el;
                    }
                    return;
                }

                const message = getValidationMessage(el);
                if (message) {
                    showFieldError(el, message);
                    if (!firstInvalid) firstInvalid = el;
                }
            });

            if (firstInvalid) {
                e.preventDefault();
                e.stopPropagation();
                e.stopImmediatePropagation();
                firstInvalid.focus({ preventScroll: false });
            }
        }, true);

        document.addEventListener('input', function (e) {
            if (e.target && e.target.classList && e.target.classList.contains('cms-input-error')) {
                clearFieldError(e.target);
            }
        }, true);

        document.addEventListener('change', function (e) {
            if (e.target && e.target.classList && e.target.classList.contains('cms-input-error')) {
                clearFieldError(e.target);
            }
        }, true);
    })();

    document.addEventListener('DOMContentLoaded', () => {
        if (window.lucide) lucide.createIcons();
    });
</script>
@stack('scripts')
</body>
</html>