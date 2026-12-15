<?php

namespace App\Http\Controllers;

use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class KasirController extends Controller
{
    public function index()
    {
        $students = Student::orderBy('nama_peserta')->get();
        $classes = DB::table('v_info_kelas_kuota')->orderBy('id_class')->get();
        $transactions = DB::table('v_laporan_transaksi')->orderByDesc('tgl_bayar')->get();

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

            // Pastikan tersimpan rapi dalam format 4 digit dipisah '-' (contoh: 0822-6233-1234)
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
            return back()->with('success', $result->pesan);
        }

        return back()
            ->withInput()
            ->with('error', $result->pesan ?? 'Transaksi gagal diproses.');
    }

    public function cetakNota(string $nomorUnik)
    {
        $nota = DB::table('v_laporan_transaksi')->where('nomor_unik', $nomorUnik)->first();

        if (!$nota) {
            abort(404, 'Nomor nota transaksi tidak ditemukan.');
        }

        return view('kasir.nota', compact('nota'));
    }
}