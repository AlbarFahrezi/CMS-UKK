<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MentorController extends Controller
{
    /**
     * Query dasar kelas milik mentor yang sedang login.
     * Jika kolom id_user terisi, kepemilikan dicek ketat lewat id_user (anti-IDOR).
     * Fallback ke nama_mentor hanya berlaku bila id_user masih NULL.
     */
    private function mentorClassQuery($user)
    {
        $hasIdUser = Schema::hasColumn('mentors', 'id_user');

        return DB::table('classes')
            ->join('courses', 'classes.id_course', '=', 'courses.id_course')
            ->join('mentors', 'classes.id_mentor', '=', 'mentors.id_mentor')
            ->where(function ($q) use ($user, $hasIdUser) {
                if ($hasIdUser) {
                    $q->where('mentors.id_user', $user->id_user)
                      ->orWhere(function ($sub) use ($user) {
                          $sub->whereNull('mentors.id_user')
                              ->where('mentors.nama_mentor', $user->nama_lengkap);
                      });
                } else {
                    $q->where('mentors.nama_mentor', $user->nama_lengkap);
                }
            });
    }

    private function mentorOwnsClass($user, int $idClass): bool
    {
        return $this->mentorClassQuery($user)
            ->where('classes.id_class', $idClass)
            ->exists();
    }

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
        $classes = $this->mentorClassQuery($user)
            ->select(
                'classes.id_class',
                'classes.nama_kelas',
                'classes.jadwal_hari_jam',
                'classes.ruangan',
                'classes.kapasitas_maks',
                'courses.nama_kursus',
                'courses.durasi_pertemuan',
                'mentors.nama_mentor'
            )
            ->orderBy('classes.id_class')
            ->get();

        $hasAttendanceTable = Schema::hasTable('attendances');
        $hasCatatan = $hasAttendanceTable && Schema::hasColumn('attendances', 'catatan');

        // 3. Susun peserta aktif, alumni, rekap kehadiran, dan peta pertemuan untuk mode koreksi
        $mentorClasses = $classes->map(function ($cls) use ($hasAttendanceTable, $hasCatatan) {
            $baseQuery = Enrollment::with(['student', 'payment'])
                ->where('id_class', $cls->id_class)
                ->orderBy('tgl_pendaftaran');

            $cls->students = (clone $baseQuery)->where('status_pendaftaran', 'aktif')->get();
            $cls->alumni = (clone $baseQuery)->where('status_pendaftaran', 'selesai')->get();
            $cls->terisi = $cls->students->count();
            $cls->sisa_kuota = max(0, (int) $cls->kapasitas_maks - $cls->terisi);

            $durasi = max(1, (int) ($cls->durasi_pertemuan ?? 1));
            $cls->durasi_pertemuan = $durasi;
            $cls->max_pertemuan = 0;
            $cls->next_pertemuan = 1;
            $cls->semua_sesi_terisi = false;
            $cls->rekap_status = [];
            $cls->riwayat_presensi = [];
            $cls->meeting_map = [];

            if ($hasAttendanceTable) {
                $attRecords = DB::table('attendances')
                    ->where('id_class', $cls->id_class)
                    ->orderBy('pertemuan_ke')
                    ->get();

                $filledMeetings = $attRecords
                    ->pluck('pertemuan_ke')
                    ->map(fn ($v) => (int) $v)
                    ->unique()
                    ->sort()
                    ->values()
                    ->all();

                $cls->max_pertemuan = !empty($filledMeetings) ? max($filledMeetings) : 0;

                // Pilih nomor pertemuan pertama yang belum diisi (dibatasi durasi_pertemuan program)
                $nextPertemuan = null;
                for ($p = 1; $p <= $durasi; $p++) {
                    if (!in_array($p, $filledMeetings, true)) {
                        $nextPertemuan = $p;
                        break;
                    }
                }
                $cls->next_pertemuan = $nextPertemuan ?? $durasi;
                $cls->semua_sesi_terisi = ($nextPertemuan === null);

                // Rekap & detail per peserta (id_enrollment)
                $byEnrollment = $attRecords->groupBy('id_enrollment');
                foreach ($byEnrollment as $enId => $rows) {
                    $cls->rekap_status[$enId] = [
                        'Hadir' => $rows->where('status_hadir', 'Hadir')->count(),
                        'Izin'  => $rows->where('status_hadir', 'Izin')->count(),
                        'Sakit' => $rows->where('status_hadir', 'Sakit')->count(),
                        'Alpa'  => $rows->where('status_hadir', 'Alpa')->count(),
                        'total' => $rows->count(),
                    ];

                    $cls->riwayat_presensi[$enId] = $rows->map(fn ($r) => [
                        'pertemuan_ke'  => (int) $r->pertemuan_ke,
                        'tgl_pertemuan' => $r->tgl_pertemuan
                            ? Carbon::parse($r->tgl_pertemuan)->format('d M Y')
                            : '-',
                        'status_hadir'  => $r->status_hadir,
                        'catatan'       => $hasCatatan ? ($r->catatan ?? '') : '',
                    ])->values()->all();
                }

                // Peta pertemuan untuk auto-fill mode koreksi
                $byMeeting = $attRecords->groupBy('pertemuan_ke');
                foreach ($byMeeting as $pKe => $rows) {
                    $first = $rows->first();
                    $noteRow = $hasCatatan
                        ? $rows->first(fn ($r) => !empty($r->catatan))
                        : null;

                    $absensiMap = [];
                    foreach ($rows as $r) {
                        $absensiMap[(string) $r->id_enrollment] = $r->status_hadir;
                    }

                    $cls->meeting_map[(string) $pKe] = [
                        'tgl_pertemuan' => $first->tgl_pertemuan
                            ? Carbon::parse($first->tgl_pertemuan)->toDateString()
                            : now()->timezone('Asia/Jakarta')->toDateString(),
                        'catatan'       => $hasCatatan ? ($noteRow->catatan ?? '') : '',
                        'absensi'       => $absensiMap,
                    ];
                }
            }

            return $cls;
        });

        return view('mentor.kelas', compact('mentorClasses', 'hasAttendanceTable', 'hasCatatan'));
    }

    public function storePresensi(Request $request)
    {
        $validated = $request->validate([
            'id_class'      => ['required', 'integer', 'exists:classes,id_class'],
            'pertemuan_ke'  => ['required', 'integer', 'min:1', 'max:200'],
            'tgl_pertemuan' => ['required', 'date'],
            'catatan'       => ['nullable', 'string', 'max:255'],
            'absensi'       => ['required', 'array', 'min:1'],
            'absensi.*'     => ['required', 'in:Hadir,Izin,Sakit,Alpa'],
        ], [
            'absensi.required'   => 'Data presensi peserta wajib diisi.',
            'catatan.max'        => 'Catatan materi maksimal 255 karakter.',
            'tgl_pertemuan.date' => 'Format tanggal pertemuan tidak valid.',
        ]);

        $idClass = (int) $validated['id_class'];

        // Anti-IDOR: pastikan kelas ini milik mentor yang sedang login
        if (!$this->mentorOwnsClass(Auth::user(), $idClass)) {
            abort(403, 'Akses ditolak: Anda tidak memiliki izin mengisi presensi untuk kelas ini.');
        }

        if (!Schema::hasTable('attendances')) {
            return back()->with('error', 'Tabel attendances belum dibuat di database.');
        }

        // Anti-IDOR: pastikan semua id_enrollment benar-benar milik kelas ini
        $absensiInput = $validated['absensi'];
        $allowedIds = Enrollment::where('id_class', $idClass)
            ->whereIn('status_pendaftaran', ['aktif', 'selesai'])
            ->get()
            ->map(fn ($e) => (int) $e->getKey())
            ->all();

        $invalidIds = array_diff(array_map('intval', array_keys($absensiInput)), $allowedIds);
        if (!empty($invalidIds)) {
            abort(403, 'Akses ditolak: terdapat ID peserta yang tidak terdaftar di kelas ini.');
        }

        $pertemuanKe = (int) $validated['pertemuan_ke'];
        $tglPertemuan = $validated['tgl_pertemuan'];
        $catatan = isset($validated['catatan']) ? trim($validated['catatan']) : '';

        $hasCatatan = Schema::hasColumn('attendances', 'catatan');
        $hasCreatedAt = Schema::hasColumn('attendances', 'created_at');
        $hasUpdatedAt = Schema::hasColumn('attendances', 'updated_at');

        $isCorrection = DB::table('attendances')
            ->where('id_class', $idClass)
            ->where('pertemuan_ke', $pertemuanKe)
            ->exists();

        // Validasi agar tidak melebihi jumlah sesi program kursus (kecuali koreksi data lama)
        $durasiKursus = (int) DB::table('classes')
            ->join('courses', 'classes.id_course', '=', 'courses.id_course')
            ->where('classes.id_class', $idClass)
            ->value('courses.durasi_pertemuan');

        if ($durasiKursus > 0 && $pertemuanKe > $durasiKursus && !$isCorrection) {
            return back()->with('error', "Pertemuan ke-{$pertemuanKe} melebihi durasi program ({$durasiKursus} sesi).");
        }

        DB::transaction(function () use (
            $absensiInput, $idClass, $pertemuanKe, $tglPertemuan, $catatan,
            $hasCatatan, $hasCreatedAt, $hasUpdatedAt
        ) {
            foreach ($absensiInput as $idEnrollment => $statusHadir) {
                $enId = (int) $idEnrollment;

                $existing = DB::table('attendances')
                    ->where('id_enrollment', $enId)
                    ->where('pertemuan_ke', $pertemuanKe)
                    ->first();

                $payload = [
                    'id_class'      => $idClass,
                    'tgl_pertemuan' => $tglPertemuan,
                    'status_hadir'  => $statusHadir,
                ];

                if ($hasCatatan) {
                    $payload['catatan'] = $catatan !== '' ? $catatan : null;
                }

                if ($existing) {
                    if ($hasUpdatedAt) {
                        $payload['updated_at'] = now();
                    }
                    DB::table('attendances')
                        ->where('id_enrollment', $enId)
                        ->where('pertemuan_ke', $pertemuanKe)
                        ->update($payload);
                } else {
                    $payload['id_enrollment'] = $enId;
                    $payload['pertemuan_ke'] = $pertemuanKe;
                    if ($hasCreatedAt) {
                        $payload['created_at'] = now();
                    }
                    if ($hasUpdatedAt) {
                        $payload['updated_at'] = now();
                    }
                    DB::table('attendances')->insert($payload);
                }
            }
        });

        $aksi = $isCorrection ? 'diperbarui' : 'disimpan';
        return back()->with('success', "Presensi Pertemuan ke-{$pertemuanKe} berhasil {$aksi}.");
    }

    public function selesaikanPeserta(int $id)
    {
        $enrollment = Enrollment::with('student')->findOrFail($id);

        if (!$this->mentorOwnsClass(Auth::user(), (int) $enrollment->id_class)) {
            abort(403, 'Akses ditolak: Anda tidak berwenang mengubah status peserta di kelas ini.');
        }

        if ($enrollment->status_pendaftaran !== 'aktif') {
            return back()->with('error', 'Hanya peserta berstatus aktif yang dapat ditandai selesai.');
        }

        $updateData = ['status_pendaftaran' => 'selesai'];
        if (Schema::hasColumn('enrollments', 'tgl_selesai')) {
            $updateData['tgl_selesai'] = now()->timezone('Asia/Jakarta')->toDateString();
        }

        $enrollment->update($updateData);

        $namaPeserta = $enrollment->student->nama_peserta ?? 'Peserta';
        return back()->with('success', "Masa belajar {$namaPeserta} ditandai selesai. Kuota kursi kelas otomatis terbuka kembali.");
    }

    public function aktifkanKembali(int $id)
    {
        $enrollment = Enrollment::with('student')->findOrFail($id);

        if (!$this->mentorOwnsClass(Auth::user(), (int) $enrollment->id_class)) {
            abort(403, 'Akses ditolak: Anda tidak berwenang mengaktifkan kembali peserta di kelas ini.');
        }

        if ($enrollment->status_pendaftaran !== 'selesai') {
            return back()->with('error', 'Hanya peserta dari riwayat selesai yang dapat diaktifkan kembali.');
        }

        $today = now()->timezone('Asia/Jakarta')->toDateString();
        $hasTglSelesai = Schema::hasColumn('enrollments', 'tgl_selesai');

        $hasil = DB::transaction(function () use ($enrollment, $today, $hasTglSelesai) {
            $kelas = DB::table('classes')
                ->where('id_class', $enrollment->id_class)
                ->lockForUpdate()
                ->first();

            if (!$kelas) {
                return ['ok' => false, 'msg' => 'Data kelas tidak ditemukan.'];
            }

            $terisi = DB::table('enrollments')
                ->where('id_class', $enrollment->id_class)
                ->where('status_pendaftaran', 'aktif')
                ->count();

            if ($terisi >= (int) $kelas->kapasitas_maks) {
                return [
                    'ok'  => false,
                    'msg' => "Tidak bisa mengaktifkan kembali karena kuota kelas \"{$kelas->nama_kelas}\" sudah penuh ({$terisi}/{$kelas->kapasitas_maks}).",
                ];
            }

            $updateData = ['status_pendaftaran' => 'aktif'];
            $tglDikosongkan = false;

            if ($hasTglSelesai && $enrollment->tgl_selesai) {
                $tglStr = Carbon::parse($enrollment->tgl_selesai)->timezone('Asia/Jakarta')->toDateString();
                if ($tglStr <= $today) {
                    $updateData['tgl_selesai'] = null;
                    $tglDikosongkan = true;
                }
            }

            $enrollment->update($updateData);

            $nama = $enrollment->student->nama_peserta ?? 'Peserta';
            $infoTgl = $tglDikosongkan
                ? ' Batas tanggal selesai direset agar tidak otomatis tertutup kembali.'
                : '';

            return [
                'ok'  => true,
                'msg' => "{$nama} berhasil diaktifkan kembali di kelas \"{$kelas->nama_kelas}\".{$infoTgl}",
            ];
        });

        return back()->with($hasil['ok'] ? 'success' : 'error', $hasil['msg']);
    }
}