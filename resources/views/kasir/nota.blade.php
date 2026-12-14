<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Nota {{ $nota->nomor_unik }} — CMS Course Management System</title>
    <link rel="icon" type="image/png" href="{{ asset('CMS.png') }}">
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;700&family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .font-mono { font-family: 'JetBrains Mono', monospace; }
        @media print { .no-print { display: none !important; } body { background: #fff !important; padding: 0 !important; } }
    </style>
</head>
<body class="bg-[#F1F5F9] py-10 px-4 antialiased">
<div class="max-w-md mx-auto bg-white p-7 rounded-xl border border-slate-200 shadow-xs">
    <div class="flex items-center justify-between border-b border-slate-100 pb-4 mb-5">
        <div class="h-16 overflow-hidden flex items-center">
            <img src="{{ asset('CMS.png') }}" alt="CMS Course Management System" class="w-40 h-40 max-w-none object-contain">
        </div>
        <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-bold shrink-0">LUNAS</span>
    </div>

    <div class="mb-5 p-3 rounded-lg bg-slate-50 border border-slate-200/80 flex items-center justify-between text-xs">
        <span class="text-slate-500">Nomor Nota</span>
        <span class="font-mono font-bold text-slate-900">{{ $nota->nomor_unik }}</span>
    </div>

    <div class="space-y-2.5 text-xs">
        <div class="flex justify-between"><span class="text-slate-500">Tanggal Bayar</span><span class="font-semibold text-slate-800">{{ $nota->tgl_bayar }}</span></div>
        <div class="flex justify-between"><span class="text-slate-500">Nama Peserta</span><span class="font-bold text-slate-900">{{ $nota->nama_peserta }}</span></div>
        <div class="flex justify-between"><span class="text-slate-500">Program Kursus</span><span class="font-semibold text-orange-600 text-right">{{ $nota->nama_kursus }}</span></div>
        <div class="flex justify-between"><span class="text-slate-500">Kelas & Jadwal</span><span class="font-medium text-slate-800 text-right">{{ $nota->nama_kelas }} ({{ $nota->jadwal_hari_jam }})</span></div>
        <div class="flex justify-between"><span class="text-slate-500">Mentor</span><span class="text-slate-700">{{ $nota->nama_mentor }}</span></div>
        <div class="flex justify-between"><span class="text-slate-500">Petugas Kasir</span><span class="text-slate-700">{{ $nota->nama_kasir }}</span></div>

        <div class="border-t border-dashed border-slate-200 my-3"></div>

        <div class="flex justify-between text-sm"><span class="font-bold text-slate-800">Total Tagihan</span><span class="font-mono font-extrabold text-slate-900">Rp {{ number_format($nota->total_tagihan, 0, ',', '.') }}</span></div>
        <div class="flex justify-between"><span class="text-slate-500">Tunai Dibayar</span><span class="font-mono font-medium">Rp {{ number_format($nota->uang_bayar, 0, ',', '.') }}</span></div>
        <div class="flex justify-between"><span class="text-slate-500">Kembalian</span><span class="font-mono font-bold text-emerald-700">Rp {{ number_format($nota->uang_kembali, 0, ',', '.') }}</span></div>
    </div>

    <div class="mt-6 pt-4 border-t border-slate-100 text-center text-[11px] text-slate-400">
        Simpan bukti pembayaran ini sebagai tanda kepesertaan kelas resmi.
    </div>

    <div class="mt-5 flex gap-2 no-print">
        <button onclick="window.print()" class="flex-1 py-2.5 rounded-lg bg-slate-900 hover:bg-orange-600 text-white text-xs font-semibold transition-colors">Cetak / Simpan PDF</button>
        <a href="{{ route('kasir.transaksi') }}" class="px-4 py-2.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700">Kembali</a>
    </div>
</div>
</body>
</html>