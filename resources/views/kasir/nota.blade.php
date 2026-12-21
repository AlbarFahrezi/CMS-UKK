<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Nota {{ $nota->nomor_unik }} — CMS Course Management System</title>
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
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;700&family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .font-mono { font-family: 'JetBrains Mono', monospace; }
        @media print { .no-print { display: none !important; } body { background: #fff !important; padding: 0 !important; } }
    </style>
</head>
<body class="bg-[#DFE6F0] py-10 px-4 antialiased">
@php
    $waDigits = preg_replace('/\D/', '', (string) ($noHp ?? ''));
    if (str_starts_with($waDigits, '0')) {
        $waDigits = '62' . substr($waDigits, 1);
    }

    $pesanWa = "Halo *{$nota->nama_peserta}*, terima kasih telah mendaftar di *CMS Course Management System*.\n\n"
             . "Berikut rincian bukti pembayaran Anda:\n"
             . "• No. Nota: *{$nota->nomor_unik}*\n"
             . "• Tanggal: *{$nota->tgl_bayar}*\n"
             . "• Program: *{$nota->nama_kursus}*\n"
             . "• Kelas: *{$nota->nama_kelas} ({$nota->jadwal_hari_jam})*\n"
             . "• Mentor: *{$nota->nama_mentor}*\n"
             . "• Total Lunas: *Rp " . number_format($nota->total_tagihan, 0, ',', '.') . "*\n\n"
             . "Simpan pesan ini sebagai bukti kepesertaan kelas resmi. Sampai jumpa di kelas!";

    $waUrl = strlen($waDigits) >= 10
        ? ('https://wa.me/' . $waDigits . '?text=' . rawurlencode($pesanWa))
        : null;
@endphp

<div class="max-w-md mx-auto bg-[#F7F9FC] p-7 rounded-xl border border-slate-300 shadow-xs">
    @if(session('success'))
        <div class="mb-4 p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold no-print">
            {{ session('success') }}
        </div>
    @endif

    <div class="flex items-center justify-between border-b border-slate-200 pb-4 mb-5">
        <div class="h-16 overflow-hidden flex items-center">
            <img src="{{ asset('CMS.png') }}" alt="CMS Course Management System" class="w-40 h-40 max-w-none object-contain mix-blend-multiply">
        </div>
        <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-bold shrink-0">LUNAS</span>
    </div>

    <div class="mb-5 p-3 rounded-lg bg-[#E9EEF5] border border-slate-300/80 flex items-center justify-between text-xs">
        <span class="text-slate-600">Nomor Nota</span>
        <span class="font-mono font-bold text-slate-900">{{ $nota->nomor_unik }}</span>
    </div>

    <div class="space-y-2.5 text-xs">
        <div class="flex justify-between"><span class="text-slate-500">Tanggal Bayar</span><span class="font-semibold text-slate-800">{{ $nota->tgl_bayar }}</span></div>
        <div class="flex justify-between"><span class="text-slate-500">Nama Peserta</span><span class="font-bold text-slate-900">{{ $nota->nama_peserta }}</span></div>
        <div class="flex justify-between"><span class="text-slate-500">No. WhatsApp</span><span class="font-mono text-slate-700">{{ $noHp ?? '-' }}</span></div>
        <div class="flex justify-between"><span class="text-slate-500">Program Kursus</span><span class="font-semibold text-orange-600 text-right">{{ $nota->nama_kursus }}</span></div>
        <div class="flex justify-between"><span class="text-slate-500">Kelas & Jadwal</span><span class="font-medium text-slate-800 text-right">{{ $nota->nama_kelas }} ({{ $nota->jadwal_hari_jam }})</span></div>
        <div class="flex justify-between"><span class="text-slate-500">Mentor</span><span class="text-slate-700">{{ $nota->nama_mentor }}</span></div>
        <div class="flex justify-between"><span class="text-slate-500">Petugas Kasir</span><span class="text-slate-700">{{ $nota->nama_kasir }}</span></div>

        <div class="border-t border-dashed border-slate-300 my-3"></div>

        <div class="flex justify-between text-sm"><span class="font-bold text-slate-800">Total Tagihan</span><span class="font-mono font-extrabold text-slate-900">Rp {{ number_format($nota->total_tagihan, 0, ',', '.') }}</span></div>
        <div class="flex justify-between"><span class="text-slate-500">Tunai Dibayar</span><span class="font-mono font-medium">Rp {{ number_format($nota->uang_bayar, 0, ',', '.') }}</span></div>
        <div class="flex justify-between"><span class="text-slate-500">Kembalian</span><span class="font-mono font-bold text-emerald-700">Rp {{ number_format($nota->uang_kembali, 0, ',', '.') }}</span></div>
    </div>

    <div class="mt-6 pt-4 border-t border-slate-200 text-center text-[11px] text-slate-500">
        Simpan bukti pembayaran ini sebagai tanda kepesertaan kelas resmi.
    </div>

    <div class="mt-5 space-y-2 no-print">
        @if($waUrl)
            <a href="{{ $waUrl }}" target="_blank" rel="noopener"
               class="w-full py-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold flex items-center justify-center gap-2 transition-colors">
                <span>Kirim Bukti Nota ke WhatsApp</span>
            </a>
        @endif
        <div class="flex gap-2">
            <button onclick="window.print()" class="flex-1 py-2.5 rounded-lg bg-slate-900 hover:bg-orange-600 text-white text-xs font-semibold transition-colors cursor-pointer">Cetak / Simpan PDF</button>
            <a href="{{ route('kasir.transaksi') }}" class="px-4 py-2.5 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-100">Kembali</a>
        </div>
    </div>
</div>
</body>
</html>