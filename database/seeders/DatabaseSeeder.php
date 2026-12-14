<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Kelas;
use App\Models\Mentor;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'nama_lengkap' => 'Budi Santoso',
            'username' => 'admin',
            'password' => '123456',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $kasir = User::create([
            'nama_lengkap' => 'Nadia Putri',
            'username' => 'kasir',
            'password' => '123456',
            'role' => 'kasir',
            'is_active' => true,
        ]);

        $uMentor1 = User::create([
            'nama_lengkap' => 'Andi Pratama, S.Kom',
            'username' => 'mentor_andi',
            'password' => '123456',
            'role' => 'mentor',
            'is_active' => true,
        ]);

        $uMentor2 = User::create([
            'nama_lengkap' => 'Siti Rahmawati, S.Ds',
            'username' => 'mentor_siti',
            'password' => '123456',
            'role' => 'mentor',
            'is_active' => true,
        ]);

        User::create([
            'nama_lengkap' => 'Hendra Wijaya',
            'username' => 'owner',
            'password' => '123456',
            'role' => 'owner',
            'is_active' => true,
        ]);

        $m1 = Mentor::create([
            'id_user' => $uMentor1->id_user,
            'nama_mentor' => 'Andi Pratama, S.Kom',
            'spesialisasi' => 'Fullstack Web & Laravel',
            'no_hp' => '0812-1111-2222',
            'alamat' => 'Jl. Merdeka No. 12, Bandung',
        ]);

        $m2 = Mentor::create([
            'id_user' => $uMentor2->id_user,
            'nama_mentor' => 'Siti Rahmawati, S.Ds',
            'spesialisasi' => 'UI/UX Design & Figma',
            'no_hp' => '0813-3333-4444',
            'alamat' => 'Jl. Buah Batu No. 45, Bandung',
        ]);

        $s1 = Student::create(['nama_peserta' => 'Ahmad Fauzi', 'no_hp' => '0812-3456-7890', 'email' => 'ahmad@email.com']);
        $s2 = Student::create(['nama_peserta' => 'Putri Maharani', 'no_hp' => '0857-2233-4455', 'email' => 'putri@email.com']);
        Student::create(['nama_peserta' => 'Dimas Saputra', 'no_hp' => '0821-7766-5544', 'email' => 'dimas@email.com']);
        Student::create(['nama_peserta' => 'Rina Marlina', 'no_hp' => '0878-9900-1122', 'email' => 'rina@email.com']);

        $c1 = Course::create([
            'nama_kursus' => 'Fullstack Web Laravel 11',
            'deskripsi' => 'Membangun aplikasi web modern dengan Laravel, Blade, Eloquent, dan MySQL.',
            'durasi_pertemuan' => 12,
            'biaya_kursus' => 1500000,
        ]);

        $c2 = Course::create([
            'nama_kursus' => 'UI/UX Design & Prototyping',
            'deskripsi' => 'Desain sistem antarmuka aplikasi web dan mobile menggunakan Figma.',
            'durasi_pertemuan' => 10,
            'biaya_kursus' => 1250000,
        ]);

        $c3 = Course::create([
            'nama_kursus' => 'Administrasi Perkantoran',
            'deskripsi' => 'Penguasaan Microsoft Office, Excel lanjutan, dan laporan bisnis.',
            'durasi_pertemuan' => 8,
            'biaya_kursus' => 950000,
        ]);

        $kls1 = Kelas::create([
            'id_course' => $c1->id_course,
            'id_mentor' => $m1->id_mentor,
            'nama_kelas' => 'Laravel Web Pagi A',
            'jadwal_hari_jam' => 'Senin & Rabu, 09:00 - 11:30',
            'ruangan' => 'Lab Komputer 1',
            'kapasitas_maks' => 15,
        ]);

        $kls2 = Kelas::create([
            'id_course' => $c2->id_course,
            'id_mentor' => $m2->id_mentor,
            'nama_kelas' => 'UI/UX Intensive B',
            'jadwal_hari_jam' => 'Selasa & Kamis, 13:00 - 15:30',
            'ruangan' => 'Lab Multimedia 2',
            'kapasitas_maks' => 2,
        ]);

        Kelas::create([
            'id_course' => $c3->id_course,
            'id_mentor' => $m1->id_mentor,
            'nama_kelas' => 'Office Perkantoran Sabtu',
            'jadwal_hari_jam' => 'Sabtu, 09:00 - 13:00',
            'ruangan' => 'Ruang Teori 1',
            'kapasitas_maks' => 10,
        ]);

        DB::statement("CALL sp_daftar_dan_bayar_kursus(?, ?, ?, 'INV-20261214-001', 1500000, @st, @msg)", [
            $s1->id_student, $kls1->id_class, $kasir->id_user
        ]);
        DB::statement("CALL sp_daftar_dan_bayar_kursus(?, ?, ?, 'INV-20261214-002', 1300000, @st, @msg)", [
            $s2->id_student, $kls2->id_class, $kasir->id_user
        ]);
    }
}