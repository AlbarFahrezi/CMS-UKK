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
    </style>
</head>
<body class="min-h-full bg-[#F1F5F9] text-slate-800 antialiased flex items-center justify-center p-4 sm:p-6"
      x-data="{
          username: '{{ old('username', '') }}',
          password: '',
          showPass: false
      }">

    <div class="w-full max-w-sm bg-white rounded-2xl border border-slate-200/90 p-7 sm:p-8 shadow-xs">
        <!-- Logo -->
        <div class="h-24 overflow-hidden flex items-center justify-center mb-4">
            <img src="{{ asset('CMS.png') }}" alt="CMS Course Management System" class="w-52 h-52 max-w-none object-contain">
        </div>

        <div class="text-center mb-6">
            <h1 class="text-lg font-bold text-slate-900 tracking-tight">Masuk ke Akun Operasional</h1>
            <p class="text-xs text-slate-500 mt-1">Silakan masukkan username dan password Anda.</p>
        </div>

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
                <input type="text" name="username" x-model="username" required autofocus placeholder="Masukkan username"
                       class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-orange-500 transition">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Password</label>
                <div class="relative">
                    <input :type="showPass ? 'text' : 'password'" name="password" x-model="password" required placeholder="Masukkan password"
                           class="w-full px-3.5 py-2.5 pr-10 rounded-lg border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-orange-500 transition">
                    <button type="button" @click="showPass = !showPass" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600">
                        <i x-show="!showPass" data-lucide="eye" class="w-4 h-4"></i>
                        <i x-show="showPass" x-cloak data-lucide="eye-off" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>

            <button type="submit"
                    class="w-full py-2.5 mt-2 rounded-lg bg-slate-900 hover:bg-orange-600 text-white font-semibold text-sm transition-colors cursor-pointer">
                Masuk
            </button>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (window.lucide) lucide.createIcons();
        });
    </script>
</body>
</html>