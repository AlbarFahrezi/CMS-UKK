<?php

namespace App\Http\Controllers;

use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminStudentController extends Controller
{
    public function index()
    {
        $enrollments = DB::table('enrollments')
            ->join('classes', 'enrollments.id_class', '=', 'classes.id_class')
            ->join('courses', 'classes.id_course', '=', 'courses.id_course')
            ->select(
                'enrollments.id_student',
                'enrollments.status_pendaftaran',
                'classes.nama_kelas',
                'courses.nama_kursus'
            )
            ->orderByDesc('enrollments.id_enrollment')
            ->get()
            ->groupBy('id_student');

        $students = Student::orderByDesc('id_student')
            ->get()
            ->map(function ($s) use ($enrollments) {
                $rows = $enrollments->get($s->id_student, collect());
                $s->total_riwayat = $rows->count();
                $s->aktif_count   = $rows->where('status_pendaftaran', 'aktif')->count();
                $s->selesai_count = $rows->where('status_pendaftaran', 'selesai')->count();
                $s->batal_count   = $rows->where('status_pendaftaran', 'batal')->count();
                $s->kelas_list    = $rows->map(fn ($r) => [
                    'nama_kelas'  => $r->nama_kelas,
                    'nama_kursus' => $r->nama_kursus,
                    'status'      => $r->status_pendaftaran,
                ])->values()->all();
                return $s;
            });

        return view('admin.students', compact('students'));
    }

    public function update(Request $request, int $id)
    {
        $student = Student::findOrFail($id);

        $validated = $request->validate([
            'edit_nama_peserta' => ['required', 'string', 'max:100'],
            'edit_no_hp'        => ['required', 'string', 'max:20'],
            'edit_email'        => ['nullable', 'email', 'max:120'],
        ], [
            'edit_nama_peserta.required' => 'Nama lengkap peserta wajib diisi.',
            'edit_no_hp.required'        => 'Nomor WhatsApp wajib diisi.',
            'edit_email.email'           => 'Format email tidak valid.',
        ]);

        $digitsOnly = preg_replace('/\D/', '', $validated['edit_no_hp']);
        if (strlen($digitsOnly) < 12 || strlen($digitsOnly) > 13) {
            return back()->withErrors(['edit_no_hp' => 'Nomor WhatsApp wajib 12 sampai 13 digit angka.']);
        }

        $student->update([
            'nama_peserta' => trim($validated['edit_nama_peserta']),
            'no_hp'        => implode('-', str_split($digitsOnly, 4)),
            'email'        => isset($validated['edit_email']) && trim($validated['edit_email']) !== ''
                ? trim($validated['edit_email'])
                : null,
        ]);

        return back()->with('success', "Data peserta \"{$student->nama_peserta}\" berhasil diperbarui.");
    }

    public function destroy(int $id)
    {
        $student = Student::findOrFail($id);

        $riwayat = DB::table('enrollments')->where('id_student', $id)->count();
        if ($riwayat > 0) {
            return back()->with('error', "Peserta \"{$student->nama_peserta}\" tidak dapat dihapus karena memiliki {$riwayat} riwayat pendaftaran/transaksi.");
        }

        $nama = $student->nama_peserta;
        $student->delete();

        return back()->with('success', "Data peserta \"{$nama}\" berhasil dihapus.");
    }
}