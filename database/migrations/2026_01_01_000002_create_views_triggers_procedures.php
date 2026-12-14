<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared('DROP VIEW IF EXISTS v_info_kelas_kuota');
        DB::unprepared('DROP VIEW IF EXISTS v_laporan_transaksi');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_after_payment_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_after_user_update');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_daftar_dan_bayar_kursus');

        DB::unprepared("
            CREATE VIEW v_info_kelas_kuota AS
            SELECT
                c.id_class,
                c.nama_kelas,
                co.id_course,
                co.nama_kursus,
                co.biaya_kursus,
                co.durasi_pertemuan,
                m.id_mentor,
                m.nama_mentor,
                c.jadwal_hari_jam,
                c.ruangan,
                c.kapasitas_maks,
                COUNT(e.id_enrollment) AS terisi,
                (c.kapasitas_maks - COUNT(e.id_enrollment)) AS sisa_kuota,
                c.status_kelas
            FROM classes c
            JOIN courses co ON c.id_course = co.id_course
            JOIN mentors m ON c.id_mentor = m.id_mentor
            LEFT JOIN enrollments e ON c.id_class = e.id_class AND e.status_pendaftaran = 'aktif'
            GROUP BY c.id_class, c.nama_kelas, co.id_course, co.nama_kursus, co.biaya_kursus,
                     co.durasi_pertemuan, m.id_mentor, m.nama_mentor, c.jadwal_hari_jam,
                     c.ruangan, c.kapasitas_maks, c.status_kelas
        ");

        DB::unprepared("
            CREATE VIEW v_laporan_transaksi AS
            SELECT
                p.id_payment,
                p.nomor_unik,
                p.tgl_bayar,
                DATE(p.tgl_bayar) AS tanggal_saja,
                s.id_student,
                s.nama_peserta,
                s.no_hp AS hp_peserta,
                co.nama_kursus,
                c.nama_kelas,
                c.jadwal_hari_jam,
                m.nama_mentor,
                p.total_tagihan,
                p.uang_bayar,
                p.uang_kembali,
                p.metode_pembayaran,
                u.nama_lengkap AS nama_kasir
            FROM payments p
            JOIN enrollments e ON p.id_enrollment = e.id_enrollment
            JOIN students s ON e.id_student = s.id_student
            JOIN classes c ON e.id_class = c.id_class
            JOIN courses co ON c.id_course = co.id_course
            JOIN mentors m ON c.id_mentor = m.id_mentor
            JOIN users u ON p.id_user = u.id_user
        ");

        DB::unprepared("
            CREATE TRIGGER trg_after_payment_insert
            AFTER INSERT ON payments
            FOR EACH ROW
            BEGIN
                DECLARE v_role VARCHAR(20);
                DECLARE v_class_id BIGINT;
                DECLARE v_kapasitas INT;
                DECLARE v_terisi INT;

                SELECT role INTO v_role FROM users WHERE id_user = NEW.id_user;

                INSERT INTO activity_logs (id_user, role_user, aktivitas, created_at)
                VALUES (
                    NEW.id_user,
                    v_role,
                    CONCAT('Mencatat pembayaran tunai Rp ', FORMAT(NEW.total_tagihan, 0), ' dengan Nomor Nota: ', NEW.nomor_unik),
                    NOW()
                );

                SELECT id_class INTO v_class_id FROM enrollments WHERE id_enrollment = NEW.id_enrollment;
                SELECT kapasitas_maks INTO v_kapasitas FROM classes WHERE id_class = v_class_id;
                SELECT COUNT(*) INTO v_terisi FROM enrollments WHERE id_class = v_class_id AND status_pendaftaran = 'aktif';

                IF v_terisi >= v_kapasitas THEN
                    UPDATE classes SET status_kelas = 'penuh' WHERE id_class = v_class_id;
                END IF;
            END
        ");

        DB::unprepared("
            CREATE TRIGGER trg_after_user_update
            AFTER UPDATE ON users
            FOR EACH ROW
            BEGIN
                IF OLD.is_active <> NEW.is_active THEN
                    INSERT INTO activity_logs (id_user, role_user, aktivitas, created_at)
                    VALUES (
                        NEW.id_user,
                        NEW.role,
                        CONCAT('Status akun user [', NEW.username, '] diubah menjadi ', IF(NEW.is_active = 1, 'AKTIF', 'NONAKTIF')),
                        NOW()
                    );
                END IF;
            END
        ");

        DB::unprepared("
            CREATE PROCEDURE sp_daftar_dan_bayar_kursus(
                IN p_id_student BIGINT,
                IN p_id_class BIGINT,
                IN p_id_user BIGINT,
                IN p_nomor_unik VARCHAR(25),
                IN p_uang_bayar INT,
                OUT p_status VARCHAR(20),
                OUT p_pesan VARCHAR(255)
            )
            BEGIN
                DECLARE v_kapasitas INT DEFAULT 0;
                DECLARE v_terisi INT DEFAULT 0;
                DECLARE v_biaya INT DEFAULT 0;
                DECLARE v_kembalian INT DEFAULT 0;
                DECLARE v_new_enrollment_id BIGINT DEFAULT 0;

                SELECT c.kapasitas_maks, co.biaya_kursus
                INTO v_kapasitas, v_biaya
                FROM classes c
                JOIN courses co ON c.id_course = co.id_course
                WHERE c.id_class = p_id_class;

                SELECT COUNT(*) INTO v_terisi
                FROM enrollments
                WHERE id_class = p_id_class AND status_pendaftaran = 'aktif';

                IF v_terisi >= v_kapasitas THEN
                    SET p_status = 'GAGAL';
                    SET p_pesan = 'Pendaftaran ditolak! Kapasitas maksimal kelas sudah terpenuhi.';
                ELSEIF p_uang_bayar < v_biaya THEN
                    SET p_status = 'GAGAL';
                    SET p_pesan = 'Pembayaran gagal! Uang tunai yang dibayarkan kurang dari biaya kursus.';
                ELSE
                    SET v_kembalian = p_uang_bayar - v_biaya;

                    INSERT INTO enrollments (id_student, id_class, id_user, tgl_pendaftaran, status_pendaftaran)
                    VALUES (p_id_student, p_id_class, p_id_user, NOW(), 'aktif');

                    SET v_new_enrollment_id = LAST_INSERT_ID();

                    INSERT INTO payments (id_enrollment, id_user, nomor_unik, total_tagihan, uang_bayar, uang_kembali, metode_pembayaran, tgl_bayar)
                    VALUES (v_new_enrollment_id, p_id_user, p_nomor_unik, v_biaya, p_uang_bayar, v_kembalian, 'Tunai', NOW());

                    SET p_status = 'SUKSES';
                    SET p_pesan = CONCAT('Pendaftaran & pembayaran berhasil! No. Nota: ', p_nomor_unik);
                END IF;
            END
        ");
    }

    public function down(): void
    {
        DB::unprepared('DROP VIEW IF EXISTS v_info_kelas_kuota');
        DB::unprepared('DROP VIEW IF EXISTS v_laporan_transaksi');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_after_payment_insert');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_after_user_update');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_daftar_dan_bayar_kursus');
    }
};