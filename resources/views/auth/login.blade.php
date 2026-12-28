<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — CMS Course Management System</title>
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
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        [x-cloak] { display: none !important; }
        .bg-grid-pattern {
            background-image:
                linear-gradient(to right, rgba(148, 163, 184, 0.12) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(148, 163, 184, 0.12) 1px, transparent 1px);
            background-size: 32px 32px;
        }
        @keyframes shakeX {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-4px); }
            75% { transform: translateX(4px); }
        }
        .animate-shake {
            animation: shakeX 0.25s ease-in-out;
        }
    </style>
</head>
<body class="relative min-h-screen bg-[#F1F5F9] bg-grid-pattern text-slate-800 antialiased flex flex-col items-center justify-center p-4 overflow-x-hidden"
      x-data="loginForm()"
      @pageshow.window="loading = false">

    <!-- Aksen cahaya tipis di latar belakang -->
    <div class="pointer-events-none fixed inset-0 overflow-hidden -z-10">
        <div class="absolute -top-24 -left-24 w-72 h-72 rounded-full bg-orange-400/10 blur-3xl"></div>
        <div class="absolute -bottom-24 -right-24 w-80 h-80 rounded-full bg-blue-500/10 blur-3xl"></div>
    </div>

    <!-- Kartu Form Login -->
    <div class="w-full max-w-[420px] bg-white rounded-2xl border border-slate-200/90 p-6 sm:p-7 shadow-xl shadow-slate-200/70">

        <!-- Logo Utama (diperkecil proporsional & digeser kanan secara optis) -->
        <div class="h-20 overflow-hidden flex items-center justify-center mb-2">
            <img src="{{ asset('CMS.png') }}" alt="CMS Course Management System" class="w-44 h-44 max-w-none object-contain translate-x-2">
        </div>

        <div class="text-center mb-5">
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Selamat Datang</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1.5 leading-relaxed">
                Masuk menggunakan akun operasional Anda untuk mengakses dashboard.
            </p>
        </div>

        <!-- Alert Error Login dari Backend -->
        @if(session('error'))
            <div class="mb-4 p-3 rounded-xl bg-rose-50 border border-rose-200/90 text-rose-700 text-xs font-medium flex items-start gap-2.5 animate-shake">
                <svg class="w-4 h-4 text-rose-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
                <span class="leading-relaxed">{{ session('error') }}</span>
            </div>
        @endif

        <!-- Form Login dengan Validasi Inline (Tanpa Popup Browser) -->
        <form method="POST" action="{{ route('login.process') }}" novalidate @submit="validateAndSubmit($event)" class="space-y-3.5">
            @csrf

            <!-- Input Username -->
            <div>
                <label for="username" class="block text-xs font-semibold text-slate-700 mb-1.5">Username</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 pl-3.5 flex items-center transition-colors"
                          :class="errors.username ? 'text-rose-500' : 'text-slate-400'">
                        <i data-lucide="user" class="w-4 h-4"></i>
                    </span>
                    <input id="username"
                           x-ref="usernameInput"
                           type="text"
                           name="username"
                           x-model="username"
                           @input="errors.username = ''"
                           autocomplete="username"
                           autofocus
                           placeholder="Contoh: admin, kasir, owner"
                           :class="errors.username
                               ? 'border-rose-400 bg-rose-50/40 text-slate-900 focus:bg-white focus:border-rose-500 focus:ring-4 focus:ring-rose-500/15'
                               : 'border-slate-200 bg-slate-50/70 text-slate-900 hover:border-slate-300 focus:bg-white focus:border-orange-500 focus:ring-4 focus:ring-orange-500/10'"
                           class="w-full pl-10 pr-3.5 py-2.5 rounded-xl border text-sm placeholder:text-slate-400 focus:outline-none transition-all">
                </div>
                <p x-show="errors.username" x-cloak
                   class="mt-1.5 flex items-center gap-1.5 text-[11px] font-medium text-rose-600 animate-shake">
                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="8" x2="12" y2="12"></line>
                        <line x1="12" y1="16" x2="12.01" y2="16"></line>
                    </svg>
                    <span x-text="errors.username"></span>
                </p>
            </div>

            <!-- Input Password -->
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label for="password" class="block text-xs font-semibold text-slate-700">Password</label>
                    <span x-show="capsLock" x-cloak
                          class="inline-flex items-center gap-1 text-[10px] font-semibold text-amber-700 bg-amber-50 border border-amber-200 px-1.5 py-0.5 rounded">
                        Caps Lock aktif
                    </span>
                </div>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 pl-3.5 flex items-center transition-colors"
                          :class="errors.password ? 'text-rose-500' : 'text-slate-400'">
                        <i data-lucide="lock" class="w-4 h-4"></i>
                    </span>
                    <input id="password"
                           x-ref="passwordInput"
                           :type="showPass ? 'text' : 'password'"
                           name="password"
                           x-model="password"
                           @input="errors.password = ''"
                           @keyup="capsLock = $event.getModifierState && $event.getModifierState('CapsLock')"
                           @blur="capsLock = false"
                           autocomplete="current-password"
                           placeholder="Masukkan password Anda"
                           :class="errors.password
                               ? 'border-rose-400 bg-rose-50/40 text-slate-900 focus:bg-white focus:border-rose-500 focus:ring-4 focus:ring-rose-500/15'
                               : 'border-slate-200 bg-slate-50/70 text-slate-900 hover:border-slate-300 focus:bg-white focus:border-orange-500 focus:ring-4 focus:ring-orange-500/10'"
                           class="w-full pl-10 pr-10 py-2.5 rounded-xl border text-sm placeholder:text-slate-400 focus:outline-none transition-all">
                    <button type="button"
                            @click="showPass = !showPass"
                            aria-label="Tampilkan atau sembunyikan password"
                            class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 cursor-pointer transition-colors">
                        <span x-show="!showPass" class="flex items-center">
                            <i data-lucide="eye" class="w-4 h-4"></i>
                        </span>
                        <span x-show="showPass" x-cloak class="flex items-center">
                            <i data-lucide="eye-off" class="w-4 h-4"></i>
                        </span>
                    </button>
                </div>
                <p x-show="errors.password" x-cloak
                   class="mt-1.5 flex items-center gap-1.5 text-[11px] font-medium text-rose-600 animate-shake">
                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="8" x2="12" y2="12"></line>
                        <line x1="12" y1="16" x2="12.01" y2="16"></line>
                    </svg>
                    <span x-text="errors.password"></span>
                </p>
            </div>

            <!-- Tombol Submit -->
            <button type="submit"
                    :disabled="loading"
                    :class="loading ? 'bg-slate-800 cursor-not-allowed opacity-90' : 'bg-slate-900 hover:bg-orange-600 active:scale-[0.99] cursor-pointer shadow-lg shadow-slate-900/15 hover:shadow-orange-600/25'"
                    class="w-full py-2.5 rounded-xl text-white font-semibold text-sm flex items-center justify-center gap-2 transition-all">
                <span x-show="!loading" class="inline-flex items-center gap-2">
                    <span>Masuk ke Sistem</span>
                    <i data-lucide="arrow-right" class="w-4 h-4"></i>
                </span>
                <span x-show="loading" x-cloak class="inline-flex items-center gap-2">
                    <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                    </svg>
                    <span>Memproses...</span>
                </span>
            </button>
        </form>

        <!-- Info Singkat Role -->
        <div class="mt-5 pt-4 border-t border-slate-100">
            <p class="text-[11px] text-slate-400 text-center leading-relaxed">
                Lupa username atau password? Hubungi <span class="font-semibold text-slate-600">Administrator</span> untuk reset akses akun operasional Anda.
            </p>
        </div>
    </div>

    <script>
        function loginForm() {
            return {
                username: @json(old('username', '')),
                password: '',
                showPass: false,
                capsLock: false,
                loading: false,
                errors: {
                    username: '',
                    password: ''
                },
                validateAndSubmit(e) {
                    if (this.loading) {
                        e.preventDefault();
                        return;
                    }

                    this.errors.username = this.username.trim() === '' ? 'Username wajib diisi.' : '';
                    this.errors.password = this.password === '' ? 'Password wajib diisi.' : '';

                    if (this.errors.username || this.errors.password) {
                        e.preventDefault();
                        this.$nextTick(() => {
                            if (this.errors.username) {
                                this.$refs.usernameInput.focus();
                            } else {
                                this.$refs.passwordInput.focus();
                            }
                        });
                        return;
                    }

                    this.loading = true;
                }
            };
        }

        document.addEventListener('DOMContentLoaded', () => {
            if (window.lucide) lucide.createIcons();
        });
    </script>
</body>
</html>