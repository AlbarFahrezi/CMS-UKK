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
            'id_student' => ['nullable', 'exists:students,id_student'],
            'new_nama' => ['nullable', 'string', 'max:100'],
            'new_hp' => ['nullable', 'string', 'max:20'],
            'id_class' => ['required', 'exists:classes,id_class'],
            'uang_bayar' => ['required', 'integer', 'min:0'],
        ]);

        $studentId = (int) $request->input('id_student');

        if ($studentId === 0 && $request->filled('new_nama')) {
            $student = Student::create([
                'nama_peserta' => trim($request->input('new_nama')),
                'no_hp' => trim($request->input('new_hp') ?: '-'),
            ]);
            $studentId = $student->id_student;
        }

        if ($studentId === 0) {
            return back()->with('error', 'Pilih peserta yang sudah terdaftar atau isi data peserta baru.');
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

        return back()->with('error', $result->pesan ?? 'Transaksi gagal diproses.');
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