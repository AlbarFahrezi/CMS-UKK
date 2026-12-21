<?php

namespace App\Http\Controllers;

use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class KasirController extends Controller
{
    public function index()
    {
        $students = Student::orderBy('nama_peserta')->get();
        $classes = DB::table('v_info_kelas_kuota')->orderBy('id_class')->get();

        $hasAlasanBatal = Schema::hasColumn('enrollments', 'alasan_batal');

        $selectCols = [
            'payments.nomor_unik',
            'enrollments.id_enrollment',
            'enrollments.status_pendaftaran',
            'students.id_student',
            'students.no_hp',
        ];
        if ($hasAlasanBatal) {
            $selectCols[] = 'enrollments.alasan_batal';
        }

        // Ambil metadata peserta & status langsung dari tabel inti agar aman
        $metaByNota = DB::table('payments')
            ->join('enrollments', 'payments.id_enrollment', '=', 'enrollments.id_enrollment')
            ->join('students', 'enrollments.id_student', '=', 'students.id_student')
            ->select($selectCols)
            ->get()
            ->keyBy('nomor_unik');

        $transactions = DB::table('v_laporan_transaksi')
            ->orderByDesc('tgl_bayar')
            ->get()
            ->map(function ($trx) use ($metaByNota, $hasAlasanBatal) {
                $meta = $metaByNota->get($trx->nomor_unik);
                $trx->no_hp = $meta->no_hp ?? '-';
                $trx->id_student = $meta->id_student ?? null;
                $trx->id_enrollment = $meta->id_enrollment ?? null;
                $trx->status_pendaftaran = $meta->status_pendaftaran ?? 'aktif';
                $trx->alasan_batal = $hasAlasanBatal ? ($meta->alasan_batal ?? null) : null;
                return $trx;
            });

        return view('kasir.transaksi', compact('students', 'classes', 'transactions'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'tipe_peserta' => ['nullable', 'in:baru,lama'],
            'id_student'   => ['nullable', 'exists:students,id_student'],
            'nama_peserta' => ['nullable', 'string', 'max:100'],
            'no_hp'        => ['nullable', 'string', 'max:20'],
            'new_nama'     => ['nullable', 'string', 'max:100'],
            'new_hp'       => ['nullable', 'string', 'max:20'],
            'id_class'     => ['required', 'exists:classes,id_class'],
            'uang_bayar'   => ['required', 'integer', 'min:0'],
        ]);

        $tipePeserta = $request->input('tipe_peserta');
        $studentId = (int) $request->input('id_student');
        $isPesertaBaru = $tipePeserta === 'baru' || ($tipePeserta !== 'lama' && $studentId === 0);

        if ($isPesertaBaru) {
            $namaBaru = trim((string) ($request->input('nama_peserta') ?? $request->input('new_nama') ?? ''));
            $hpRaw = trim((string) ($request->input('no_hp') ?? $request->input('new_hp') ?? ''));
            $digitsOnly = preg_replace('/\D/', '', $hpRaw);

            if ($namaBaru === '') {
                return back()
                    ->withInput()
                    ->withErrors(['nama_peserta' => 'Nama lengkap peserta baru wajib diisi.']);
            }

            if (strlen($digitsOnly) < 12 || strlen($digitsOnly) > 13) {
                return back()
                    ->withInput()
                    ->withErrors(['no_hp' => 'Nomor WhatsApp wajib diisi minimal 12 digit angka (maksimal 13 digit).']);
            }

            $hpFormatted = implode('-', str_split($digitsOnly, 4));

            $student = Student::create([
                'nama_peserta' => $namaBaru,
                'no_hp'        => $hpFormatted,
            ]);
            $studentId = $student->id_student;
        }

        if ($studentId === 0) {
            return back()
                ->withInput()
                ->with('error', 'Pilih peserta yang sudah terdaftar atau isi data peserta baru.');
        }

        // Cegah pendaftaran ganda jika peserta masih aktif di kelas yang sama
        $sudahAktif = DB::table('enrollments')
            ->where('id_student', $studentId)
            ->where('id_class', (int) $request->input('id_class'))
            ->where('status_pendaftaran', 'aktif')
            ->exists();

        if ($sudahAktif) {
            return back()
                ->withInput()
                ->with('error', 'Peserta ini masih terdaftar aktif di kelas tersebut. Selesaikan atau batalkan pendaftaran lama terlebih dahulu.');
        }

        $nomorUnik = 'INV-' . date('Ymd') . '-' . strtoupper(Str::random(4));

        DB::statement('CALL sp_daftar_dan_bayar_kursus(?, ?, ?, ?, ?, @p_status, @p_pesan)', [
            $studentId,
            (int) $request->input('id_class'),
            Auth::id(),
            $nomorUnik,
            (int) $request->input('uang_bayar'),
        ]);

        $result = DB::selectOne('SELECT @p_status AS status, @p_pesan AS pesan');

        if (($result->status ?? 'GAGAL') === 'SUKSES') {
            return redirect()
                ->route('kasir.nota', $nomorUnik)
                ->with('success', $result->pesan);
        }

        return back()
            ->withInput()
            ->with('error', $result->pesan ?? 'Transaksi gagal diproses.');
    }

    public function updatePeserta(Request $request, int $id)
    {
        $request->validate([
            'edit_nama_peserta' => ['required', 'string', 'max:100'],
            'edit_no_hp'        => ['required', 'string', 'max:20'],
        ], [
            'edit_nama_peserta.required' => 'Nama lengkap peserta wajib diisi.',
            'edit_no_hp.required'        => 'Nomor WhatsApp wajib diisi.',
        ]);

        $digitsOnly = preg_replace('/\D/', '', (string) $request->input('edit_no_hp'));
        if (strlen($digitsOnly) < 12 || strlen($digitsOnly) > 13) {
            return back()
                ->withErrors(['edit_no_hp' => 'Nomor WhatsApp wajib 12 sampai 13 digit angka.']);
        }

        $student = Student::findOrFail($id);
        $hpFormatted = implode('-', str_split($digitsOnly, 4));

        $student->update([
            'nama_peserta' => trim((string) $request->input('edit_nama_peserta')),
            'no_hp'        => $hpFormatted,
        ]);

        return back()->with('success', "Data peserta {$student->nama_peserta} berhasil diperbarui.");
    }

    public function batalTransaksi(Request $request, int $id)
    {
        $request->validate([
            'alasan_batal' => ['required', 'string', 'min:3', 'max:255'],
        ], [
            'alasan_batal.required' => 'Alasan pembatalan wajib diisi.',
            'alasan_batal.min'      => 'Alasan pembatalan minimal 3 karakter.',
        ]);

        $enrollment = DB::table('enrollments')
            ->join('students', 'enrollments.id_student', '=', 'students.id_student')
            ->where('enrollments.id_enrollment', $id)
            ->select('enrollments.id_enrollment', 'enrollments.status_pendaftaran', 'students.nama_peserta')
            ->first();

        if (!$enrollment) {
            abort(404, 'Data pendaftaran tidak ditemukan.');
        }

        if ($enrollment->status_pendaftaran !== 'aktif') {
            return back()->with('error', "Pendaftaran {$enrollment->nama_peserta} tidak dapat dibatalkan karena statusnya sudah '{$enrollment->status_pendaftaran}'.");
        }

        $updateData = ['status_pendaftaran' => 'batal'];
        if (Schema::hasColumn('enrollments', 'alasan_batal')) {
            $updateData['alasan_batal'] = trim((string) $request->input('alasan_batal'));
        }

        DB::table('enrollments')
            ->where('id_enrollment', $id)
            ->update($updateData);

        return back()->with('success', "Pendaftaran {$enrollment->nama_peserta} dibatalkan. Kuota kursi kelas otomatis terbuka kembali.");
    }

    public function cetakNota(string $nomorUnik)
    {
        $nota = DB::table('v_laporan_transaksi')->where('nomor_unik', $nomorUnik)->first();

        if (!$nota) {
            abort(404, 'Nomor nota transaksi tidak ditemukan.');
        }

        $noHp = DB::table('payments')
            ->join('enrollments', 'payments.id_enrollment', '=', 'enrollments.id_enrollment')
            ->join('students', 'enrollments.id_student', '=', 'students.id_student')
            ->where('payments.nomor_unik', $nomorUnik)
            ->value('students.no_hp') ?? '-';

        return view('kasir.nota', compact('nota', 'noHp'));
    }
}