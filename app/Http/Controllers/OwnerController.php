<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OwnerController extends Controller
{
    public function produk()
    {
        $courses = Course::withCount('classes')->orderBy('id_course')->get();
        return view('owner.produk', compact('courses'));
    }

    public function laporan(Request $request)
    {
        $dari = $request->query('dari', $request->query('start_date'));
        $sampai = $request->query('sampai', $request->query('end_date'));

        $query = DB::table('v_laporan_transaksi')->orderByDesc('tgl_bayar');

        if ($dari) {
            $query->whereDate('tgl_bayar', '>=', $dari);
        }
        if ($sampai) {
            $query->whereDate('tgl_bayar', '<=', $sampai);
        }

        $transactions = $query->get();
        $totalPemasukan = $transactions->sum('total_tagihan');

        $startDate = $dari;
        $endDate = $sampai;

        return view('owner.laporan', compact('transactions', 'totalPemasukan', 'dari', 'sampai', 'startDate', 'endDate'));
    }

    public function exportLaporan(Request $request)
    {
        $dari = $request->query('dari', $request->query('start_date'));
        $sampai = $request->query('sampai', $request->query('end_date'));

        $query = DB::table('v_laporan_transaksi')->orderByDesc('tgl_bayar');

        if ($dari) {
            $query->whereDate('tgl_bayar', '>=', $dari);
        }
        if ($sampai) {
            $query->whereDate('tgl_bayar', '<=', $sampai);
        }

        $rows = $query->get();
        $fileName = 'Laporan-Keuangan-CMS-' . now()->timezone('Asia/Jakarta')->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM agar Microsoft Excel langsung memisahkan kolom dengan rapi
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, [
                'No',
                'Nomor Nota',
                'Tanggal Bayar',
                'Nama Peserta',
                'Program Kursus',
                'Kelas & Jadwal',
                'Mentor',
                'Petugas Kasir',
                'Total Tagihan (Rp)',
            ], ';');

            foreach ($rows as $idx => $r) {
                fputcsv($handle, [
                    $idx + 1,
                    $r->nomor_unik,
                    $r->tgl_bayar,
                    $r->nama_peserta,
                    $r->nama_kursus,
                    $r->nama_kelas . ' (' . $r->jadwal_hari_jam . ')',
                    $r->nama_mentor,
                    $r->nama_kasir,
                    $r->total_tagihan,
                ], ';');
            }

            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function logs(Request $request)
    {
        $roleFilter = $request->query('role');

        $query = ActivityLog::with('user')->orderByDesc('created_at');

        if ($roleFilter && in_array($roleFilter, ['admin', 'kasir', 'mentor', 'owner'], true)) {
            $query->where('role_user', $roleFilter);
        }

        $logs = $query->get();

        return view('owner.logs', compact('logs', 'roleFilter'));
    }
}