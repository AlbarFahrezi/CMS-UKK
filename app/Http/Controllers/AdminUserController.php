<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Mentor;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class AdminUserController extends Controller
{
    public function index()
    {
        $users = User::with('mentor')->orderBy('id_user')->get();
        return view('admin.users', compact('users'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', 'unique:users,username'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', 'in:admin,kasir,mentor,owner'],
            'spesialisasi' => ['nullable', 'string', 'max:100'],
            'no_hp' => ['nullable', 'string', 'max:20'],
        ]);

        $user = User::create([
            'nama_lengkap' => $validated['nama_lengkap'],
            'username' => $validated['username'],
            'password' => $validated['password'],
            'role' => $validated['role'],
            'is_active' => true,
        ]);

        if ($validated['role'] === 'mentor') {
            Mentor::create([
                'id_user' => $user->id_user,
                'nama_mentor' => $validated['nama_lengkap'],
                'spesialisasi' => $validated['spesialisasi'] ?: 'Instruktur Kursus',
                'no_hp' => $validated['no_hp'] ?: '-',
                'alamat' => '-',
            ]);
        }

        ActivityLog::catat(Auth::id(), 'admin', "Menambahkan user baru: {$user->username} ({$user->role})");

        return back()->with('success', 'Akun pengguna baru berhasil ditambahkan.');
    }

    public function update(Request $request, int $id)
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', Rule::unique('users', 'username')->ignore($user->id_user, 'id_user')],
            'role' => ['required', 'in:admin,kasir,mentor,owner'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        $user->nama_lengkap = $validated['nama_lengkap'];
        $user->username = $validated['username'];
        $user->role = $validated['role'];

        if (!empty($validated['password'])) {
            $user->password = $validated['password'];
        }

        $user->save();

        if ($user->role === 'mentor') {
            Mentor::updateOrCreate(
                ['id_user' => $user->id_user],
                [
                    'nama_mentor' => $user->nama_lengkap,
                    'spesialisasi' => $user->mentor->spesialisasi ?? 'Instruktur Kursus',
                    'no_hp' => $user->mentor->no_hp ?? '-',
                ]
            );
        }

        ActivityLog::catat(Auth::id(), 'admin', "Memperbarui data akun user #{$id}: {$user->username} (Role: {$user->role})");

        return back()->with('success', "Data akun {$user->username} berhasil diperbarui.");
    }

    public function toggleStatus(int $id)
    {
        if ($id === Auth::id()) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $user = User::findOrFail($id);
        $user->is_active = !$user->is_active;
        $user->save();

        $statusLabel = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';
        return back()->with('success', "Akun {$user->username} berhasil {$statusLabel}.");
    }
}