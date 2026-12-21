<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Course;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class OwnerController extends Controller
{
    private function normalizeDate(?string $value): ?string
    {
        if (!$value) {
            return null;
        }

        $trimmed = trim($value);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed)) {
            return null;
        }

        [$y, $m, $d] = array_map('intval', explode('-', $trimmed));
        return checkdate($m, $d, $y) ? $trimmed : null;
    }

    private function buildLaporanQuery(?string $dari, ?string $sampai)
    {
        $hasStatusCol = Schema::hasColumn('enrollments', 'status_pendaftaran');

        $query = DB::table('v_laporan_transaksi as v')
            ->join('payments as p', 'v.id_payment', '=', 'p.id_payment')
            ->join('enrollments as e', 'p.id_enrollment', '=', 'e.id_enrollment')
            ->select(
                'v.id_payment',
                'v.nomor_unik',
                'v.tgl_bayar',
                'v.nama_peserta',
                'v.nama_kursus',
                'v.nama_kelas',
                'v.jadwal_hari_jam',
                'v.nama_mentor',
                'v.total_tagihan',
                'v.metode_pembayaran',
                'v.nama_kasir',
                $hasStatusCol
                    ? 'e.status_pendaftaran as status_pendaftaran'
                    : DB::raw("'aktif' as status_pendaftaran")
            )
            ->orderByDesc('v.tgl_bayar')
            ->orderByDesc('v.id_payment');

        if ($dari) {
            $query->whereDate('v.tgl_bayar', '>=', $dari);
        }
        if ($sampai) {
            $query->whereDate('v.tgl_bayar', '<=', $sampai);
        }

        return $query;
    }

    private function filterTransactionsByStatus($rows, string $statusFilter)
    {
        return match ($statusFilter) {
            'semua' => $rows,
            'batal' => $rows->filter(fn ($r) => strtolower((string) ($r->status_pendaftaran ?? '')) === 'batal')->values(),
            default => $rows->filter(fn ($r) => strtolower((string) ($r->status_pendaftaran ?? 'aktif')) !== 'batal')->values(),
        };
    }

    public function produk()
    {
        $courses = Course::withCount('classes')->orderBy('id_course')->get();
        return view('owner.produk', compact('courses'));
    }

    public function laporan(Request $request)
    {
        $dari = $this->normalizeDate($request->query('dari', $request->query('start_date')));
        $sampai = $this->normalizeDate($request->query('sampai', $request->query('end_date')));

        $statusInput = strtolower((string) $request->query('status', 'valid'));
        $statusFilter = in_array($statusInput, ['valid', 'semua', 'batal'], true) ? $statusInput : 'valid';

        if ($dari && $sampai && $dari > $sampai) {
            return redirect()
                ->route('owner.laporan')
                ->with('error', 'Tanggal awal ("Dari Tanggal") tidak boleh melewati tanggal akhir ("Sampai Tanggal").');
        }

        $allInPeriod = $this->buildLaporanQuery($dari, $sampai)->get();

        $validTransactions = $allInPeriod
            ->filter(fn ($r) => strtolower((string) ($r->status_pendaftaran ?? 'aktif')) !== 'batal')
            ->values();

        $canceledTransactions = $allInPeriod
            ->filter(fn ($r) => strtolower((string) ($r->status_pendaftaran ?? '')) === 'batal')
            ->values();

        // Angka keuangan selalu dihitung strictly dari transaksi valid (tanpa batal)
        $totalPemasukan = (int) $validTransactions->sum('total_tagihan');
        $totalBatal = (int) $canceledTransactions->sum('total_tagihan');
        $jumlahValid = $validTransactions->count();
        $jumlahBatal = $canceledTransactions->count();
        $rataRataTransaksi = $jumlahValid > 0 ? (int) round($totalPemasukan / $jumlahValid) : 0;

        $transactions = $this->filterTransactionsByStatus($allInPeriod, $statusFilter);

        // Rekap & data grafik per program kursus (dari transaksi valid)
        $grouped = $validTransactions
            ->groupBy('nama_kursus')
            ->map(function ($rows, $namaKursus) use ($totalPemasukan) {
                $subtotal = (int) $rows->sum('total_tagihan');
                $jumlah = $rows->count();

                return [
                    'nama_kursus' => $namaKursus,
                    'jumlah'      => $jumlah,
                    'total'       => $subtotal,
                    'persen'      => $totalPemasukan > 0 ? round(($subtotal / $totalPemasukan) * 100, 1) : 0,
                ];
            })
            ->sortByDesc('total')
            ->values();

        $maxProgramTotal = (int) ($grouped->max('total') ?? 0);
        $maxProgramCount = (int) ($grouped->max('jumlah') ?? 0);

        $programStats = $grouped->map(function ($item) use ($maxProgramTotal, $maxProgramCount) {
            $item['bar_total'] = ($maxProgramTotal > 0 && $item['total'] > 0)
                ? max(4, round(($item['total'] / $maxProgramTotal) * 100, 1))
                : 0;
            $item['bar_jumlah'] = ($maxProgramCount > 0 && $item['jumlah'] > 0)
                ? max(4, round(($item['jumlah'] / $maxProgramCount) * 100, 1))
                : 0;

            return $item;
        })->all();

        $startDate = $dari;
        $endDate = $sampai;

        return view('owner.laporan', compact(
            'transactions',
            'totalPemasukan',
            'totalBatal',
            'jumlahValid',
            'jumlahBatal',
            'rataRataTransaksi',
            'programStats',
            'statusFilter',
            'dari',
            'sampai',
            'startDate',
            'endDate'
        ));
    }

    public function exportLaporan(Request $request)
    {
        $dari = $this->normalizeDate($request->query('dari', $request->query('start_date')));
        $sampai = $this->normalizeDate($request->query('sampai', $request->query('end_date')));

        $statusInput = strtolower((string) $request->query('status', 'valid'));
        $statusFilter = in_array($statusInput, ['valid', 'semua', 'batal'], true) ? $statusInput : 'valid';

        if ($dari && $sampai && $dari > $sampai) {
            return redirect()
                ->route('owner.laporan')
                ->with('error', 'Tanggal awal ("Dari Tanggal") tidak boleh melewati tanggal akhir ("Sampai Tanggal").');
        }

        $allRows = $this->buildLaporanQuery($dari, $sampai)->get();
        $rows = $this->filterTransactionsByStatus($allRows, $statusFilter);

        $totalValid = (int) $allRows
            ->filter(fn ($r) => strtolower((string) ($r->status_pendaftaran ?? 'aktif')) !== 'batal')
            ->sum('total_tagihan');
        $totalBatal = (int) $allRows
            ->filter(fn ($r) => strtolower((string) ($r->status_pendaftaran ?? '')) === 'batal')
            ->sum('total_tagihan');

        $fileName = 'Laporan-Keuangan-CMS-' . now()->timezone('Asia/Jakarta')->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($rows, $totalValid, $totalBatal, $statusFilter) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM agar Microsoft Excel langsung memisahkan kolom dengan rapi
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, [
                'No',
                'Nomor Nota',
                'Tanggal Bayar (WIB)',
                'Nama Peserta',
                'Program Kursus',
                'Kelas & Jadwal',
                'Mentor',
                'Petugas Kasir',
                'Metode Pembayaran',
                'Status',
                'Total Tagihan (Rp)',
            ], ';', '"', '\\');

            foreach ($rows as $idx => $r) {
                $statusRaw = strtolower((string) ($r->status_pendaftaran ?? 'aktif'));
                $statusLabel = match ($statusRaw) {
                    'batal'   => 'BATAL (Tidak Dihitung)',
                    'selesai' => 'VALID - SELESAI',
                    default   => 'VALID - AKTIF',
                };

                // Nilai DATETIME dari MySQL current_timestamp() sudah dalam jam lokal WIB
                $tglFormatted = $r->tgl_bayar
                    ? Carbon::parse($r->tgl_bayar, 'Asia/Jakarta')->format('Y-m-d H:i:s')
                    : '-';

                fputcsv($handle, [
                    $idx + 1,
                    $r->nomor_unik,
                    $tglFormatted,
                    $r->nama_peserta,
                    $r->nama_kursus,
                    $r->nama_kelas . ' (' . $r->jadwal_hari_jam . ')',
                    $r->nama_mentor,
                    $r->nama_kasir,
                    $r->metode_pembayaran ?? 'Tunai',
                    $statusLabel,
                    (int) $r->total_tagihan,
                ], ';', '"', '\\');
            }

            fputcsv($handle, [], ';', '"', '\\');

            if ($statusFilter === 'batal') {
                fputcsv($handle, [
                    '', '', '', '', '', '', '', '', '', 'TOTAL DIBATALKAN (Tidak Dihitung) (Rp)', $totalBatal,
                ], ';', '"', '\\');
            } else {
                fputcsv($handle, [
                    '', '', '', '', '', '', '', '', '', 'TOTAL PEMASUKAN VALID (Rp)', $totalValid,
                ], ';', '"', '\\');

                if ($statusFilter === 'semua' && $totalBatal > 0) {
                    fputcsv($handle, [
                        '', '', '', '', '', '', '', '', '', 'TOTAL DIBATALKAN (Tidak Dihitung) (Rp)', $totalBatal,
                    ], ';', '"', '\\');
                }
            }

            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function logs(Request $request)
    {
        $roleFilter = $request->query('role');

        // Hitungan global agar angka kartu metrik tidak berubah jadi 0 saat filter tab aktif
        $logCounts = [
            'total'   => ActivityLog::count(),
            'kasir'   => ActivityLog::where('role_user', 'kasir')->count(),
            'admin'   => ActivityLog::where('role_user', 'admin')->count(),
            'lainnya' => ActivityLog::whereIn('role_user', ['mentor', 'owner'])->count(),
        ];

        $query = ActivityLog::with('user')->orderByDesc('created_at');

        if ($roleFilter && in_array($roleFilter, ['admin', 'kasir', 'mentor', 'owner'], true)) {
            $query->where('role_user', $roleFilter);
        }

        $logs = $query->get();

        return view('owner.logs', compact('logs', 'roleFilter', 'logCounts'));
    }
}