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
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');

        $query = DB::table('v_laporan_transaksi')->orderByDesc('tgl_bayar');

        if ($startDate && $endDate) {
            $query->whereBetween('tanggal_saja', [$startDate, $endDate]);
        }

        $transactions = $query->get();
        $totalPemasukan = $transactions->sum('total_tagihan');

        return view('owner.laporan', compact('transactions', 'totalPemasukan', 'startDate', 'endDate'));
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