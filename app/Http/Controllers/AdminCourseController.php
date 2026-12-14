<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Course;
use App\Models\Kelas;
use App\Models\Mentor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminCourseController extends Controller
{
    public function index()
    {
        $courses = Course::orderByDesc('id_course')->get();
        $mentors = Mentor::orderBy('nama_mentor')->get();
        $classes = Kelas::with(['course', 'mentor'])->orderByDesc('id_class')->get();

        return view('admin.courses', compact('courses', 'mentors', 'classes'));
    }

    public function storeCourse(Request $request)
    {
        $validated = $request->validate([
            'nama_kursus' => ['required', 'string', 'max:100'],
            'durasi_pertemuan' => ['required', 'integer', 'min:1'],
            'biaya_kursus' => ['required', 'integer', 'min:0'],
            'deskripsi' => ['nullable', 'string'],
        ]);

        $course = Course::create($validated);

        ActivityLog::catat(Auth::id(), 'admin', "Menambahkan program kursus baru: {$course->nama_kursus}");

        return back()->with('success', 'Program kursus baru berhasil ditambahkan.');
    }

    public function updateCourse(Request $request, int $id)
    {
        $course = Course::findOrFail($id);

        $validated = $request->validate([
            'nama_kursus' => ['required', 'string', 'max:100'],
            'durasi_pertemuan' => ['required', 'integer', 'min:1'],
            'biaya_kursus' => ['required', 'integer', 'min:0'],
            'deskripsi' => ['nullable', 'string'],
        ]);

        $course->update($validated);

        ActivityLog::catat(Auth::id(), 'admin', "Memperbarui program kursus #{$id}: {$course->nama_kursus}");

        return back()->with('success', 'Data program kursus berhasil diperbarui.');
    }

    public function destroyCourse(int $id)
    {
        $course = Course::findOrFail($id);
        $nama = $course->nama_kursus;
        $course->delete();

        ActivityLog::catat(Auth::id(), 'admin', "Menghapus program kursus #{$id}: {$nama}");

        return back()->with('success', 'Program kursus berhasil dihapus.');
    }

    public function storeClass(Request $request)
    {
        $validated = $request->validate([
            'id_course' => ['required', 'exists:courses,id_course'],
            'id_mentor' => ['required', 'exists:mentors,id_mentor'],
            'nama_kelas' => ['required', 'string', 'max:100'],
            'jadwal_hari_jam' => ['required', 'string', 'max:100'],
            'ruangan' => ['required', 'string', 'max:50'],
            'kapasitas_maks' => ['required', 'integer', 'min:1'],
        ]);

        $kelas = Kelas::create($validated);

        ActivityLog::catat(Auth::id(), 'admin', "Membuka jadwal kelas baru: {$kelas->nama_kelas} (Kapasitas: {$kelas->kapasitas_maks})");

        return back()->with('success', 'Jadwal kelas & kapasitas maksimal berhasil dibuat.');
    }
}