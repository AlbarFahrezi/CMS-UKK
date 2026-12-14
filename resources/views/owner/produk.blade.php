@extends('layouts.app')

@section('title', 'Katalog Program Kursus')

@section('content')
<div x-data="{ searchCourse: '' }">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Katalog Program Kursus</h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">Daftar paket pendidikan yang tersedia beserta biaya, durasi, dan batch aktif.</p>
        </div>
        <div class="relative w-full sm:w-64">
            <i data-lucide="search" class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
            <input type="text" x-model="searchCourse" placeholder="Cari program kursus..."
                   class="w-full pl-8 pr-3 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-[#0F172A] text-xs focus:outline-none focus:ring-2 focus:ring-blue-600">
        </div>
    </div>

    <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-5">
        @foreach($courses as $c)
            <div class="bg-white dark:bg-[#0F172A] p-6 rounded-xl border border-slate-200/90 dark:border-slate-800 hover:border-slate-300 dark:hover:border-slate-700 transition-colors flex flex-col justify-between shadow-[0_1px_2px_rgba(15,23,42,0.03)]"
                 x-show="'{{ strtolower($c->nama_kursus . ' ' . $c->deskripsi) }}'.includes(searchCourse.toLowerCase())">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <span class="font-mono text-xs text-slate-400">CRS-{{ str_pad($c->id_course, 3, '0', STR_PAD_LEFT) }}</span>
                        <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-xs font-semibold">
                            {{ $c->classes_count }} Batch Aktif
                        </span>
                    </div>
                    <h2 class="font-bold text-slate-900 dark:text-white text-base">{{ $c->nama_kursus }}</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-2 leading-relaxed">{{ $c->deskripsi ?: 'Program pelatihan tatap muka intensif.' }}</p>
                </div>

                <div class="mt-6 pt-4 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between">
                    <div>
                        <div class="text-[11px] text-slate-400">Biaya Paket</div>
                        <div class="font-mono font-bold text-slate-900 dark:text-white text-sm tabular-nums">Rp {{ number_format($c->biaya_kursus, 0, ',', '.') }}</div>
                    </div>
                    <span class="text-xs font-semibold text-slate-600 dark:text-slate-300">
                        {{ $c->durasi_pertemuan }} Pertemuan
                    </span>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection