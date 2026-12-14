<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — CMS Course Management System</title>
    <link rel="icon" type="image/png" href="{{ asset('CMS.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                        mono: ['"JetBrains Mono"', 'monospace'],
                    }
                }
            }
        }
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="h-full bg-[#F1F5F9] text-slate-800 antialiased"
      x-data="{
          username: '{{ old('username', '') }}',
          password: '',
          showPass: false,
          activeDemo: '',
          useDemo(u) {
              this.username = u;
              this.password = '123456';
              this.activeDemo = u;
          }
      }">

<div class="min-h-screen grid lg:grid-cols-12">
    <!-- Left Form Column -->
    <div class="lg:col-span-6 bg-white flex items-center justify-center p-6 sm:p-12 border-r border-slate-200">
        <div class="w-full max-w-sm">
            <!-- Brand Logo -->
            <div class="h-20 overflow-hidden flex items-center mb-6">
                <img src="{{ asset('CMS.png') }}" alt="CMS Course Management System" class="h-36 w-auto object-contain">
            </div>

            <h1 class="text-xl font-bold text-slate-900 tracking-tight">Masuk ke Akun Operasional</h1>
            <p class="text-xs text-slate-500 mt-1 mb-6">Masukkan kredensial akun Anda untuk mengakses dashboard akademi.</p>

            @if(session('error'))
                <div class="mb-5 p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium flex items-center gap-2">
                    <i data-lucide="alert-circle" class="w-4 h-4 text-rose-600 shrink-0"></i>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            <form method="POST" action="{{ route('login.process') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Username</label>
                    <input type="text" name="username" x-model="username" required placeholder="Masukkan username"
                           class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-orange-500">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Password</label>
                    <div class="relative">
                        <input :type="showPass ? 'text' : 'password'" name="password" x-model="password" required placeholder="Masukkan password"
                               class="w-full px-3.5 py-2.5 pr-10 rounded-lg border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-orange-500">
                        <button type="button" @click="showPass = !showPass" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600">
                            <i x-show="!showPass" data-lucide="eye" class="w-4 h-4"></i>
                            <i x-show="showPass" x-cloak data-lucide="eye-off" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

                <button type="submit"
                        class="w-full py-2.5 rounded-lg bg-slate-900 hover:bg-orange-600 text-white font-semibold text-sm transition-colors">
                    Masuk
                </button>
            </form>

            <!-- Akses Akun Demo -->
            <div class="mt-8 pt-6 border-t border-slate-100">
                <div class="flex items-center justify-between mb-2.5">
                    
                </div>
            </div>
        </div>
    </div>

    <!-- Right Editorial Panel -->
    <div class="hidden lg:flex lg:col-span-6 bg-[#0F172A] text-white p-14 flex-col justify-between">
        <div>
            <div class="text-xs font-semibold text-orange-400 tracking-wide uppercase">Course Management System • Kursus Offline</div>
            <h2 class="text-3xl font-bold tracking-tight mt-4 leading-snug max-w-md">
                Manajemen kelas tatap muka, pendaftaran peserta, dan laporan keuangan dalam satu sistem.
            </h2>
            <p class="text-slate-400 text-sm mt-3 max-w-md leading-relaxed">
                Dirancang untuk memastikan setiap jadwal kelas, kapasitas ruangan, dan transaksi pembayaran tercatat rapi secara real-time.
            </p>
        </div>

        <div class="border border-slate-800 bg-slate-900/60 rounded-xl p-5 max-w-md">
            <div class="flex items-center justify-between text-xs text-slate-400 mb-2">
                <span>Jadwal Kelas Aktif</span>
                <span class="inline-flex items-center gap-1.5 text-emerald-400 font-medium">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span> Kuota Tersedia
                </span>
            </div>
            <div class="font-bold text-sm text-white">Fullstack Web Laravel 11 — Kelas Pagi A</div>
            <div class="text-xs text-slate-400 mt-1">Andi Pratama, S.Kom • Lab Komputer 1</div>
            <div class="mt-4 pt-3 border-t border-slate-800 flex items-center justify-between text-xs">
                <span class="text-slate-400">Senin & Rabu, 09:00 - 11:30</span>
                <span class="font-mono font-semibold text-slate-200">12 Pertemuan</span>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (window.lucide) lucide.createIcons();
    });
</script>
</body>
</html>