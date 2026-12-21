<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Kelas;
use App\Models\Mentor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminCourseController extends Controller
{
    public function index()
    {
        $classCounts = DB::table('classes')
            ->select('id_course', DB::raw('COUNT(*) as total'))
            ->groupBy('id_course')
            ->pluck('total', 'id_course');

        $courses = Course::orderBy('nama_kursus')
            ->get()
            ->map(function ($course) use ($classCounts) {
                $course->total_kelas = (int) ($classCounts[$course->id_course] ?? 0);
                return $course;
            });

        $mentors = Mentor::orderBy('nama_mentor')->get();

        $enrollmentCounts = DB::table('enrollments')
            ->select('id_class', DB::raw('COUNT(*) as total'))
            ->groupBy('id_class')
            ->pluck('total', 'id_class');

        $classes = DB::table('v_info_kelas_kuota')
            ->orderBy('id_class')
            ->get()
            ->map(function ($cls) use ($enrollmentCounts) {
                $cls->total_riwayat = (int) ($enrollmentCounts[$cls->id_class] ?? 0);
                return $cls;
            });

        return view('admin.courses', compact('courses', 'mentors', 'classes'));
    }

    public function storeCourse(Request $request)
    {
        $validated = $request->validate([
            'nama_kursus'      => ['required', 'string', 'max:120'],
            'deskripsi'        => ['nullable', 'string', 'max:1000'],
            'durasi_pertemuan' => ['required', 'integer', 'min:1', 'max:200'],
            'biaya_kursus'     => ['required', 'integer', 'min:0'],
        ], [
            'nama_kursus.required'      => 'Nama program kursus wajib diisi.',
            'durasi_pertemuan.required' => 'Durasi pertemuan wajib diisi.',
            'biaya_kursus.required'     => 'Biaya kursus wajib diisi.',
        ]);

        Course::create([
            'nama_kursus'      => trim($validated['nama_kursus']),
            'deskripsi'        => isset($validated['deskripsi']) ? trim($validated['deskripsi']) : null,
            'durasi_pertemuan' => (int) $validated['durasi_pertemuan'],
            'biaya_kursus'     => (int) $validated['biaya_kursus'],
        ]);

        return back()->with('success', "Program kursus \"{$validated['nama_kursus']}\" berhasil ditambahkan.");
    }

    public function updateCourse(Request $request, int $id)
    {
        $course = Course::findOrFail($id);

        $validated = $request->validate([
            'edit_nama_kursus'      => ['required', 'string', 'max:120'],
            'edit_deskripsi'        => ['nullable', 'string', 'max:1000'],
            'edit_durasi_pertemuan' => ['required', 'integer', 'min:1', 'max:200'],
            'edit_biaya_kursus'     => ['required', 'integer', 'min:0'],
        ], [
            'edit_nama_kursus.required'      => 'Nama program kursus wajib diisi.',
            'edit_durasi_pertemuan.required' => 'Durasi pertemuan wajib diisi.',
            'edit_biaya_kursus.required'     => 'Biaya kursus wajib diisi.',
        ]);

        $course->update([
            'nama_kursus'      => trim($validated['edit_nama_kursus']),
            'deskripsi'        => isset($validated['edit_deskripsi']) ? trim($validated['edit_deskripsi']) : null,
            'durasi_pertemuan' => (int) $validated['edit_durasi_pertemuan'],
            'biaya_kursus'     => (int) $validated['edit_biaya_kursus'],
        ]);

        return back()->with('success', "Program kursus \"{$course->nama_kursus}\" berhasil diperbarui.");
    }

    public function destroyCourse(int $id)
    {
        $course = Course::findOrFail($id);

        $dipakaiKelas = DB::table('classes')->where('id_course', $id)->count();
        if ($dipakaiKelas > 0) {
            return back()->with('error', "Program \"{$course->nama_kursus}\" tidak dapat dihapus karena masih digunakan oleh {$dipakaiKelas} jadwal kelas.");
        }

        $nama = $course->nama_kursus;
        $course->delete();

        return back()->with('success', "Program kursus \"{$nama}\" berhasil dihapus.");
    }

    public function storeClass(Request $request)
    {
        $validated = $request->validate([
            'id_course'       => ['required', 'exists:courses,id_course'],
            'id_mentor'       => ['required', 'exists:mentors,id_mentor'],
            'nama_kelas'      => ['required', 'string', 'max:100'],
            'jadwal_hari_jam' => ['required', 'string', 'max:120'],
            'ruangan'         => ['required', 'string', 'max:80'],
            'kapasitas_maks'  => ['required', 'integer', 'min:1', 'max:200'],
        ], [
            'id_course.required'       => 'Program kursus wajib dipilih.',
            'id_mentor.required'       => 'Mentor pengajar wajib dipilih.',
            'nama_kelas.required'      => 'Nama kelas wajib diisi.',
            'jadwal_hari_jam.required' => 'Jadwal hari & jam wajib diisi.',
            'ruangan.required'         => 'Ruangan wajib diisi.',
            'kapasitas_maks.min'       => 'Kapasitas maksimal minimal 1 peserta.',
        ]);

        Kelas::create([
            'id_course'       => (int) $validated['id_course'],
            'id_mentor'       => (int) $validated['id_mentor'],
            'nama_kelas'      => trim($validated['nama_kelas']),
            'jadwal_hari_jam' => trim($validated['jadwal_hari_jam']),
            'ruangan'         => trim($validated['ruangan']),
            'kapasitas_maks'  => (int) $validated['kapasitas_maks'],
        ]);

        return back()->with('success', "Jadwal kelas \"{$validated['nama_kelas']}\" berhasil dibuka.");
    }

    public function updateClass(Request $request, int $id)
    {
        $kelas = Kelas::findOrFail($id);

        $validated = $request->validate([
            'edit_id_course'       => ['required', 'exists:courses,id_course'],
            'edit_id_mentor'       => ['required', 'exists:mentors,id_mentor'],
            'edit_nama_kelas'      => ['required', 'string', 'max:100'],
            'edit_jadwal_hari_jam' => ['required', 'string', 'max:120'],
            'edit_ruangan'         => ['required', 'string', 'max:80'],
            'edit_kapasitas_maks'  => ['required', 'integer', 'min:1', 'max:200'],
        ], [
            'edit_id_course.required'       => 'Program kursus wajib dipilih.',
            'edit_id_mentor.required'       => 'Mentor pengajar wajib dipilih.',
            'edit_nama_kelas.required'      => 'Nama kelas wajib diisi.',
            'edit_jadwal_hari_jam.required' => 'Jadwal hari & jam wajib diisi.',
            'edit_ruangan.required'         => 'Ruangan wajib diisi.',
            'edit_kapasitas_maks.min'       => 'Kapasitas maksimal minimal 1 peserta.',
        ]);

        $jumlahAktif = DB::table('enrollments')
            ->where('id_class', $id)
            ->where('status_pendaftaran', 'aktif')
            ->count();

        $kapasitasBaru = (int) $validated['edit_kapasitas_maks'];
        if ($kapasitasBaru < $jumlahAktif) {
            return back()->with('error', "Kapasitas kelas \"{$kelas->nama_kelas}\" tidak boleh lebih kecil dari jumlah peserta aktif saat ini ({$jumlahAktif} orang).");
        }

        $kelas->update([
            'id_course'       => (int) $validated['edit_id_course'],
            'id_mentor'       => (int) $validated['edit_id_mentor'],
            'nama_kelas'      => trim($validated['edit_nama_kelas']),
            'jadwal_hari_jam' => trim($validated['edit_jadwal_hari_jam']),
            'ruangan'         => trim($validated['edit_ruangan']),
            'kapasitas_maks'  => $kapasitasBaru,
        ]);

        return back()->with('success', "Jadwal kelas \"{$kelas->nama_kelas}\" berhasil diperbarui.");
    }

    public function destroyClass(int $id)
    {
        $kelas = Kelas::findOrFail($id);

        $riwayat = DB::table('enrollments')->where('id_class', $id)->count();
        if ($riwayat > 0) {
            return back()->with('error', "Kelas \"{$kelas->nama_kelas}\" tidak dapat dihapus karena sudah memiliki {$riwayat} riwayat pendaftaran peserta (demi keutuhan laporan transaksi).");
        }

        $nama = $kelas->nama_kelas;
        $kelas->delete();

        return back()->with('success', "Jadwal kelas \"{$nama}\" berhasil dihapus.");
    }
}