<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MentorController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $today = now()->timezone('Asia/Jakarta')->toDateString();

        // 1. Otomatis ubah status_pendaftaran menjadi 'selesai' jika masa belajar sudah lewat
        if (Schema::hasColumn('enrollments', 'status_pendaftaran') && Schema::hasColumn('enrollments', 'tgl_selesai')) {
            DB::table('enrollments')
                ->where('status_pendaftaran', 'aktif')
                ->whereNotNull('tgl_selesai')
                ->whereDate('tgl_selesai', '<', $today)
                ->update(['status_pendaftaran' => 'selesai']);
        }

        // 2. Ambil daftar kelas yang diampu oleh mentor yang sedang login
        $hasIdUser = Schema::hasColumn('mentors', 'id_user');
        $classes = DB::table('classes')
            ->join('courses', 'classes.id_course', '=', 'courses.id_course')
            ->join('mentors', 'classes.id_mentor', '=', 'mentors.id_mentor')
            ->where(function ($q) use ($user, $hasIdUser) {
                if ($hasIdUser) {
                    $q->where('mentors.id_user', $user->id_user)
                      ->orWhere('mentors.nama_mentor', $user->nama_lengkap);
                } else {
                    $q->where('mentors.nama_mentor', $user->nama_lengkap);
                }
            })
            ->select(
                'classes.id_class',
                'classes.nama_kelas',
                'classes.jadwal_hari_jam',
                'classes.ruangan',
                'classes.kapasitas_maks',
                'courses.nama_kursus'
            )
            ->orderBy('classes.id_class')
            ->get();

        // 3. Pisahkan peserta aktif dan alumni (selesai) di setiap kelas
        $mentorClasses = $classes->map(function ($cls) {
            $baseQuery = Enrollment::with(['student', 'payment'])
                ->where('id_class', $cls->id_class)
                ->orderBy('tgl_pendaftaran');

            $cls->students = (clone $baseQuery)->where('status_pendaftaran', 'aktif')->get();
            $cls->alumni = (clone $baseQuery)->where('status_pendaftaran', 'selesai')->get();
            $cls->terisi = $cls->students->count();

            return $cls;
        });

        return view('mentor.kelas', compact('mentorClasses'));
    }

    public function selesaikanPeserta(int $id)
    {
        $enrollment = Enrollment::with('student')->findOrFail($id);

        $updateData = ['status_pendaftaran' => 'selesai'];
        if (Schema::hasColumn('enrollments', 'tgl_selesai')) {
            $updateData['tgl_selesai'] = now()->timezone('Asia/Jakarta')->toDateString();
        }

        $enrollment->update($updateData);

        $namaPeserta = $enrollment->student->nama_peserta ?? 'Peserta';
        return back()->with('success', "Masa belajar {$namaPeserta} ditandai selesai. Kuota kursi kelas otomatis terbuka kembali.");
    }
}