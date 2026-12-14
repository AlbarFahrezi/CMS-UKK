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
    <link rel="icon" type="image/png" href="{{ asset('CMS.png') }}">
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
        @media print {
            .no-print { display: none !important; }
            body, main { background: #fff !important; color: #000 !important; padding: 0 !important; }
        }
    </style>
</head>
<body class="h-full bg-[#F1F5F9] dark:bg-[#090D16] text-slate-800 dark:text-slate-200 antialiased transition-colors duration-150">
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
@endphp

<div class="min-h-screen flex">
    <!-- Mobile Backdrop -->
    <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false"
         class="fixed inset-0 z-40 bg-slate-950/50 backdrop-blur-xs lg:hidden"></div>

    <!-- Adaptive Light / Dark Sidebar -->
    <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
           class="fixed lg:sticky top-0 left-0 z-50 h-screen w-64 bg-white dark:bg-[#0F172A] text-slate-600 dark:text-slate-400 border-r border-slate-200/90 dark:border-slate-800/90 flex flex-col transition-colors duration-150 ease-out no-print shrink-0">
        
        <!-- Seamless Adaptive Brand Header -->
        <div class="h-20 px-4 border-b border-slate-200/90 dark:border-slate-800/90 flex items-center justify-between gap-2 shrink-0">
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
                <div class="px-3 mb-2 text-[10px] font-bold uppercase tracking-widest text-slate-400 dark:text-slate-500">Utama</div>
                <a href="{{ route('dashboard') }}"
                   class="group flex items-center justify-between px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('dashboard') ? 'bg-orange-50 dark:bg-white/10 text-orange-700 dark:text-white font-semibold' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100/80 dark:hover:bg-white/5 hover:text-slate-900 dark:hover:text-slate-200' }}">
                    <span class="flex items-center gap-2.5">
                        <i data-lucide="layout-grid" class="w-4 h-4 {{ request()->routeIs('dashboard') ? 'text-orange-600 dark:text-orange-400' : 'text-slate-400 dark:text-slate-500 group-hover:text-slate-700 dark:group-hover:text-slate-300' }}"></i>
                        <span>Dashboard & Kuota</span>
                    </span>
                    @if(request()->routeIs('dashboard'))
                        <span class="w-1.5 h-1.5 rounded-full bg-orange-500 dark:bg-orange-400"></span>
                    @endif
                </a>
            </div>

            @if($role === 'admin')
            <div>
                <div class="px-3 mb-2 text-[10px] font-bold uppercase tracking-widest text-slate-400 dark:text-slate-500">Akademik & Master</div>
                <div class="space-y-1">
                    <a href="{{ route('admin.courses') }}"
                       class="group flex items-center justify-between px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('admin.courses') ? 'bg-orange-50 dark:bg-white/10 text-orange-700 dark:text-white font-semibold' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100/80 dark:hover:bg-white/5 hover:text-slate-900 dark:hover:text-slate-200' }}">
                        <span class="flex items-center gap-2.5">
                            <i data-lucide="layers" class="w-4 h-4 {{ request()->routeIs('admin.courses') ? 'text-orange-600 dark:text-orange-400' : 'text-slate-400 dark:text-slate-500 group-hover:text-slate-700 dark:group-hover:text-slate-300' }}"></i>
                            <span>Program & Jadwal Kelas</span>
                        </span>
                        @if(request()->routeIs('admin.courses'))
                            <span class="w-1.5 h-1.5 rounded-full bg-orange-500 dark:bg-orange-400"></span>
                        @endif
                    </a>
                    <a href="{{ route('admin.users') }}"
                       class="group flex items-center justify-between px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('admin.users') ? 'bg-orange-50 dark:bg-white/10 text-orange-700 dark:text-white font-semibold' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100/80 dark:hover:bg-white/5 hover:text-slate-900 dark:hover:text-slate-200' }}">
                        <span class="flex items-center gap-2.5">
                            <i data-lucide="users" class="w-4 h-4 {{ request()->routeIs('admin.users') ? 'text-orange-600 dark:text-orange-400' : 'text-slate-400 dark:text-slate-500 group-hover:text-slate-700 dark:group-hover:text-slate-300' }}"></i>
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
                <div class="px-3 mb-2 text-[10px] font-bold uppercase tracking-widest text-slate-400 dark:text-slate-500">Pendaftaran</div>
                <a href="{{ route('kasir.transaksi') }}"
                   class="group flex items-center justify-between px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('kasir.transaksi') ? 'bg-orange-50 dark:bg-white/10 text-orange-700 dark:text-white font-semibold' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100/80 dark:hover:bg-white/5 hover:text-slate-900 dark:hover:text-slate-200' }}">
                    <span class="flex items-center gap-2.5">
                        <i data-lucide="receipt" class="w-4 h-4 {{ request()->routeIs('kasir.transaksi') ? 'text-orange-600 dark:text-orange-400' : 'text-slate-400 dark:text-slate-500 group-hover:text-slate-700 dark:group-hover:text-slate-300' }}"></i>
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
                <div class="px-3 mb-2 text-[10px] font-bold uppercase tracking-widest text-slate-400 dark:text-slate-500">Pengajaran</div>
                <a href="{{ route('mentor.kelas') }}"
                   class="group flex items-center justify-between px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('mentor.kelas') ? 'bg-orange-50 dark:bg-white/10 text-orange-700 dark:text-white font-semibold' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100/80 dark:hover:bg-white/5 hover:text-slate-900 dark:hover:text-slate-200' }}">
                    <span class="flex items-center gap-2.5">
                        <i data-lucide="book-open-check" class="w-4 h-4 {{ request()->routeIs('mentor.kelas') ? 'text-orange-600 dark:text-orange-400' : 'text-slate-400 dark:text-slate-500 group-hover:text-slate-700 dark:group-hover:text-slate-300' }}"></i>
                        <span>Kelas & Peserta Saya</span>
                    </span>
                    @if(request()->routeIs('mentor.kelas'))
                        <span class="w-1.5 h-1.5 rounded-full bg-orange-500 dark:bg-orange-400"></span>
                    @endif
                </a>
            </div>
            @endif

            @if(in_array($role, ['owner', 'admin']))
            <div>
                <div class="px-3 mb-2 text-[10px] font-bold uppercase tracking-widest text-slate-400 dark:text-slate-500">Laporan & Audit</div>
                <div class="space-y-1">
                    <a href="{{ route('owner.produk') }}"
                       class="group flex items-center justify-between px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('owner.produk') ? 'bg-orange-50 dark:bg-white/10 text-orange-700 dark:text-white font-semibold' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100/80 dark:hover:bg-white/5 hover:text-slate-900 dark:hover:text-slate-200' }}">
                        <span class="flex items-center gap-2.5">
                            <i data-lucide="book-marked" class="w-4 h-4 {{ request()->routeIs('owner.produk') ? 'text-orange-600 dark:text-orange-400' : 'text-slate-400 dark:text-slate-500 group-hover:text-slate-700 dark:group-hover:text-slate-300' }}"></i>
                            <span>Katalog Program Kursus</span>
                        </span>
                        @if(request()->routeIs('owner.produk'))
                            <span class="w-1.5 h-1.5 rounded-full bg-orange-500 dark:bg-orange-400"></span>
                        @endif
                    </a>
                    <a href="{{ route('owner.laporan') }}"
                       class="group flex items-center justify-between px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('owner.laporan') ? 'bg-orange-50 dark:bg-white/10 text-orange-700 dark:text-white font-semibold' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100/80 dark:hover:bg-white/5 hover:text-slate-900 dark:hover:text-slate-200' }}">
                        <span class="flex items-center gap-2.5">
                            <i data-lucide="bar-chart-2" class="w-4 h-4 {{ request()->routeIs('owner.laporan') ? 'text-orange-600 dark:text-orange-400' : 'text-slate-400 dark:text-slate-500 group-hover:text-slate-700 dark:group-hover:text-slate-300' }}"></i>
                            <span>Laporan Keuangan</span>
                        </span>
                        @if(request()->routeIs('owner.laporan'))
                            <span class="w-1.5 h-1.5 rounded-full bg-orange-500 dark:bg-orange-400"></span>
                        @endif
                    </a>
                    <a href="{{ route('owner.logs') }}"
                       class="group flex items-center justify-between px-3 py-2 rounded-lg transition-colors {{ request()->routeIs('owner.logs') ? 'bg-orange-50 dark:bg-white/10 text-orange-700 dark:text-white font-semibold' : 'text-slate-600 dark:text-slate-400 hover:bg-slate-100/80 dark:hover:bg-white/5 hover:text-slate-900 dark:hover:text-slate-200' }}">
                        <span class="flex items-center gap-2.5">
                            <i data-lucide="history" class="w-4 h-4 {{ request()->routeIs('owner.logs') ? 'text-orange-600 dark:text-orange-400' : 'text-slate-400 dark:text-slate-500 group-hover:text-slate-700 dark:group-hover:text-slate-300' }}"></i>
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
        <div class="p-4 border-t border-slate-200/90 dark:border-slate-800/80 bg-slate-50/80 dark:bg-[#0B1120] shrink-0">
            <div class="flex items-center gap-3 mb-3">
                <div class="w-8 h-8 rounded-full bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-bold text-xs flex items-center justify-center shrink-0">
                    {{ $initials }}
                </div>
                <div class="min-w-0 flex-1">
                    <div class="font-semibold text-xs text-slate-900 dark:text-white truncate">{{ $user->nama_lengkap }}</div>
                    <div class="text-[11px] text-slate-500 dark:text-slate-400 truncate">{{ $roleLabel }}</div>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full flex items-center justify-center gap-2 py-1.5 rounded-lg bg-white dark:bg-slate-900 hover:bg-rose-600 dark:hover:bg-rose-600/90 text-slate-600 dark:text-slate-400 hover:text-white border border-slate-200 dark:border-slate-800 hover:border-rose-600 text-xs font-semibold transition">
                    <i data-lucide="log-out" class="w-3.5 h-3.5"></i>
                    <span>Keluar Sesi</span>
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col min-w-0">
        <!-- Top Utility Bar -->
        <header class="sticky top-0 z-30 h-16 bg-white/90 dark:bg-[#0F172A]/90 backdrop-blur-md border-b border-slate-200/90 dark:border-slate-800 px-4 sm:px-8 flex items-center justify-between no-print">
            <div class="flex items-center gap-3">
                <button @click="sidebarOpen = true" class="lg:hidden p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300">
                    <i data-lucide="menu" class="w-4 h-4"></i>
                </button>
                <div class="flex items-center gap-2 text-xs">
                    <a href="{{ route('dashboard') }}" class="font-semibold text-slate-400 hover:text-slate-700 dark:hover:text-slate-200">CMS</a>
                    <span class="text-slate-300 dark:text-slate-700">/</span>
                    <span class="font-semibold text-slate-800 dark:text-slate-100">@yield('title', 'Dashboard')</span>
                </div>
            </div>

            <div class="flex items-center gap-2.5 text-xs">
                <button type="button" @click="toggleTheme()"
                        class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 font-medium hover:bg-slate-100 dark:hover:bg-slate-700 transition">
                    <i x-show="!darkMode" data-lucide="moon" class="w-3.5 h-3.5"></i>
                    <i x-show="darkMode" x-cloak data-lucide="sun" class="w-3.5 h-3.5 text-amber-400"></i>
                    <span x-text="darkMode ? 'Terang' : 'Gelap'" class="hidden sm:inline"></span>
                </button>

                <span class="hidden md:inline-flex items-center px-2.5 py-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-semibold">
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
                      class="text-slate-600 dark:text-slate-400 font-mono text-[11px] bg-slate-50 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 px-2.5 py-1.5 rounded-lg hidden sm:inline tabular-nums">
                </span>
            </div>
        </header>

        <main class="flex-1 p-5 sm:p-8 max-w-6xl w-full mx-auto">
            @if(session('success'))
                <div x-data="{ show: true }" x-show="show"
                     class="mb-6 p-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/70 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-xs sm:text-sm flex items-center justify-between gap-3 no-print">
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
                     class="mb-6 p-3.5 rounded-xl bg-rose-50 dark:bg-rose-950/70 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200 text-xs sm:text-sm flex items-center justify-between gap-3 no-print">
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
                <div class="mb-6 p-3.5 rounded-xl bg-rose-50 dark:bg-rose-950/70 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200 text-xs no-print">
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
    document.addEventListener('DOMContentLoaded', () => {
        if (window.lucide) lucide.createIcons();
    });
</script>
@stack('scripts')
</body>
</html>