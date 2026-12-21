<?php

namespace App\Http\Controllers;

use App\Models\Mentor;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class AdminMentorController extends Controller
{
    public function index()
    {
        $hasIdUser = Schema::hasColumn('mentors', 'id_user');

        $classCounts = DB::table('classes')
            ->select('id_mentor', DB::raw('COUNT(*) as total'))
            ->groupBy('id_mentor')
            ->pluck('total', 'id_mentor');

        $usersById = $hasIdUser
            ? User::where('role', 'mentor')->get(['id_user', 'nama_lengkap', 'username', 'is_active'])->keyBy('id_user')
            : collect();

        $mentors = Mentor::orderBy('nama_mentor')
            ->get()
            ->map(function ($m) use ($classCounts, $usersById, $hasIdUser) {
                $linked = ($hasIdUser && $m->id_user) ? $usersById->get($m->id_user) : null;
                $m->total_kelas = (int) ($classCounts[$m->id_mentor] ?? 0);
                $m->linked_username = $linked->username ?? null;
                $m->linked_active = $linked ? (bool) $linked->is_active : null;
                return $m;
            });

        $mentorUsers = User::where('role', 'mentor')
            ->orderBy('nama_lengkap')
            ->get(['id_user', 'nama_lengkap', 'username', 'is_active']);

        return view('admin.mentors', compact('mentors', 'mentorUsers', 'hasIdUser'));
    }

    public function store(Request $request)
    {
        $buatAkunBaru = $request->boolean('buat_akun_baru');

        $rules = [
            'nama_mentor'  => ['required', 'string', 'max:100'],
            'spesialisasi' => ['required', 'string', 'max:120'],
            'no_hp'        => ['required', 'string', 'max:20'],
            'alamat'       => ['nullable', 'string', 'max:255'],
            'id_user'      => ['nullable', 'exists:users,id_user'],
        ];

        $messages = [
            'nama_mentor.required'  => 'Nama mentor wajib diisi.',
            'spesialisasi.required' => 'Spesialisasi wajib diisi.',
            'no_hp.required'        => 'Nomor WhatsApp wajib diisi.',
            'username.required'     => 'Username login mentor wajib diisi.',
            'username.unique'       => 'Username tersebut sudah digunakan akun lain.',
            'username.alpha_dash'   => 'Username hanya boleh berisi huruf, angka, strip (-), dan garis bawah (_).',
            'password.required'     => 'Password akun mentor wajib diisi.',
            'password.min'          => 'Password minimal 6 karakter.',
        ];

        if ($buatAkunBaru) {
            $rules['username'] = ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username'];
            $rules['password'] = ['required', 'string', 'min:6', 'max:100'];
        }

        $validated = $request->validate($rules, $messages);

        $digitsOnly = preg_replace('/\D/', '', $validated['no_hp']);
        if (strlen($digitsOnly) < 12 || strlen($digitsOnly) > 13) {
            return back()->withInput()->withErrors(['no_hp' => 'Nomor WhatsApp wajib 12 sampai 13 digit angka.']);
        }

        $hasIdUser = Schema::hasColumn('mentors', 'id_user');

        if (!$buatAkunBaru && $hasIdUser && !empty($validated['id_user'])) {
            $idUser = (int) $validated['id_user'];
            $sudahDipakai = DB::table('mentors')->where('id_user', $idUser)->exists();
            if ($sudahDipakai) {
                return back()->withInput()->with('error', 'Akun user tersebut sudah terhubung ke profil mentor lain.');
            }
        }

        $namaMentor = trim($validated['nama_mentor']);

        DB::transaction(function () use ($validated, $digitsOnly, $hasIdUser, $buatAkunBaru, $namaMentor) {
            $linkedUserId = null;

            if ($buatAkunBaru) {
                $userBaru = User::create([
                    'nama_lengkap' => $namaMentor,
                    'username'     => trim($validated['username']),
                    'password'     => Hash::make($validated['password']),
                    'role'         => 'mentor',
                    'is_active'    => true,
                ]);
                $linkedUserId = $userBaru->id_user;
            } elseif ($hasIdUser && !empty($validated['id_user'])) {
                $linkedUserId = (int) $validated['id_user'];
            }

            $data = [
                'nama_mentor'  => $namaMentor,
                'spesialisasi' => trim($validated['spesialisasi']),
                'no_hp'        => implode('-', str_split($digitsOnly, 4)),
                'alamat'       => isset($validated['alamat']) ? trim($validated['alamat']) : null,
            ];

            if ($hasIdUser && $linkedUserId !== null) {
                $data['id_user'] = $linkedUserId;
            }

            Mentor::create($data);
        });

        $pesan = $buatAkunBaru
            ? "Profil mentor \"{$namaMentor}\" beserta akun login ({$validated['username']}) berhasil dibuat."
            : "Profil mentor \"{$namaMentor}\" berhasil ditambahkan.";

        return back()->with('success', $pesan);
    }

    public function update(Request $request, int $id)
    {
        $mentor = Mentor::findOrFail($id);

        $validated = $request->validate([
            'edit_nama_mentor'  => ['required', 'string', 'max:100'],
            'edit_spesialisasi' => ['required', 'string', 'max:120'],
            'edit_no_hp'        => ['required', 'string', 'max:20'],
            'edit_alamat'       => ['nullable', 'string', 'max:255'],
            'edit_id_user'      => ['nullable', 'exists:users,id_user'],
        ], [
            'edit_nama_mentor.required'  => 'Nama mentor wajib diisi.',
            'edit_spesialisasi.required' => 'Spesialisasi wajib diisi.',
            'edit_no_hp.required'        => 'Nomor WhatsApp wajib diisi.',
        ]);

        $digitsOnly = preg_replace('/\D/', '', $validated['edit_no_hp']);
        if (strlen($digitsOnly) < 12 || strlen($digitsOnly) > 13) {
            return back()->withErrors(['edit_no_hp' => 'Nomor WhatsApp wajib 12 sampai 13 digit angka.']);
        }

        $data = [
            'nama_mentor'  => trim($validated['edit_nama_mentor']),
            'spesialisasi' => trim($validated['edit_spesialisasi']),
            'no_hp'        => implode('-', str_split($digitsOnly, 4)),
            'alamat'       => isset($validated['edit_alamat']) ? trim($validated['edit_alamat']) : null,
        ];

        if (Schema::hasColumn('mentors', 'id_user')) {
            if (!empty($validated['edit_id_user'])) {
                $idUser = (int) $validated['edit_id_user'];
                $sudahDipakai = DB::table('mentors')
                    ->where('id_user', $idUser)
                    ->where('id_mentor', '!=', $id)
                    ->exists();
                if ($sudahDipakai) {
                    return back()->with('error', 'Akun user tersebut sudah terhubung ke profil mentor lain.');
                }
                $data['id_user'] = $idUser;
            } else {
                $data['id_user'] = null;
            }
        }

        $mentor->update($data);

        return back()->with('success', "Profil mentor \"{$mentor->nama_mentor}\" berhasil diperbarui.");
    }

    public function destroy(int $id)
    {
        $mentor = Mentor::findOrFail($id);

        $jumlahKelas = DB::table('classes')->where('id_mentor', $id)->count();
        if ($jumlahKelas > 0) {
            return back()->with('error', "Mentor \"{$mentor->nama_mentor}\" tidak dapat dihapus karena masih mengampu {$jumlahKelas} jadwal kelas.");
        }

        $nama = $mentor->nama_mentor;
        $mentor->delete();

        return back()->with('success', "Profil mentor \"{$nama}\" berhasil dihapus.");
    }
}