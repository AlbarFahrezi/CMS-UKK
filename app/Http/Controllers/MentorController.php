<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class MentorController extends Controller
{
    public function index()
    {
        $mentorClasses = DB::table('v_info_kelas_kuota as v')
            ->join('mentors as m', 'v.id_mentor', '=', 'm.id_mentor')
            ->where('m.id_user', Auth::id())
            ->select('v.*')
            ->get();

        foreach ($mentorClasses as $mc) {
            $mc->students = Enrollment::with(['student', 'payment'])
                ->where('id_class', $mc->id_class)
                ->where('status_pendaftaran', 'aktif')
                ->orderByDesc('tgl_pendaftaran')
                ->get();
        }

        return view('mentor.kelas', compact('mentorClasses'));
    }
}