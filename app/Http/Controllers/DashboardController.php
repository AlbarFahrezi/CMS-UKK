<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $classes = DB::table('v_info_kelas_kuota')->orderBy('id_class')->get();
        $transactions = DB::table('v_laporan_transaksi')->orderByDesc('tgl_bayar')->get();

        $totalKelas = $classes->count();
        $totalPeserta = $classes->sum('terisi');
        $totalPemasukan = $transactions->sum('total_tagihan');

        return view('dashboard', compact('classes', 'totalKelas', 'totalPeserta', 'totalPemasukan'));
    }
}