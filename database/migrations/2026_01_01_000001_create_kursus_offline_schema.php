<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('enrollments');
        Schema::dropIfExists('classes');
        Schema::dropIfExists('courses');
        Schema::dropIfExists('students');
        Schema::dropIfExists('mentors');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table) {
            $table->id('id_user');
            $table->string('nama_lengkap', 100);
            $table->string('username', 50)->unique();
            $table->string('password');
            $table->enum('role', ['admin', 'kasir', 'mentor', 'owner']);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('mentors', function (Blueprint $table) {
            $table->id('id_mentor');
            $table->unsignedBigInteger('id_user')->unique();
            $table->string('nama_mentor', 100);
            $table->string('spesialisasi', 100);
            $table->string('no_hp', 20);
            $table->text('alamat')->nullable();

            $table->foreign('id_user')->references('id_user')->on('users')->onDelete('cascade');
        });

        Schema::create('students', function (Blueprint $table) {
            $table->id('id_student');
            $table->string('nama_peserta', 100);
            $table->string('no_hp', 20);
            $table->string('email', 100)->nullable();
            $table->text('alamat')->nullable();
            $table->timestamps();
        });

        Schema::create('courses', function (Blueprint $table) {
            $table->id('id_course');
            $table->string('nama_kursus', 100);
            $table->text('deskripsi')->nullable();
            $table->integer('durasi_pertemuan')->default(8);
            $table->integer('biaya_kursus');
            $table->timestamps();
        });

        Schema::create('classes', function (Blueprint $table) {
            $table->id('id_class');
            $table->unsignedBigInteger('id_course');
            $table->unsignedBigInteger('id_mentor');
            $table->string('nama_kelas', 100);
            $table->string('jadwal_hari_jam', 100);
            $table->string('ruangan', 50);
            $table->integer('kapasitas_maks')->default(20);
            $table->enum('status_kelas', ['buka', 'penuh', 'selesai'])->default('buka');

            $table->foreign('id_course')->references('id_course')->on('courses')->onDelete('cascade');
            $table->foreign('id_mentor')->references('id_mentor')->on('mentors')->onDelete('cascade');
        });

        Schema::create('enrollments', function (Blueprint $table) {
            $table->id('id_enrollment');
            $table->unsignedBigInteger('id_student');
            $table->unsignedBigInteger('id_class');
            $table->unsignedBigInteger('id_user');
            $table->dateTime('tgl_pendaftaran')->useCurrent();
            $table->enum('status_pendaftaran', ['aktif', 'batal'])->default('aktif');

            $table->foreign('id_student')->references('id_student')->on('students')->onDelete('cascade');
            $table->foreign('id_class')->references('id_class')->on('classes')->onDelete('cascade');
            $table->foreign('id_user')->references('id_user')->on('users');
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id('id_payment');
            $table->unsignedBigInteger('id_enrollment')->unique();
            $table->unsignedBigInteger('id_user');
            $table->string('nomor_unik', 25)->unique();
            $table->integer('total_tagihan');
            $table->integer('uang_bayar');
            $table->integer('uang_kembali');
            $table->string('metode_pembayaran', 20)->default('Tunai');
            $table->dateTime('tgl_bayar')->useCurrent();

            $table->foreign('id_enrollment')->references('id_enrollment')->on('enrollments')->onDelete('cascade');
            $table->foreign('id_user')->references('id_user')->on('users');
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id('id_log');
            $table->unsignedBigInteger('id_user');
            $table->string('role_user', 20);
            $table->text('aktivitas');
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('id_user')->references('id_user')->on('users')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('enrollments');
        Schema::dropIfExists('classes');
        Schema::dropIfExists('courses');
        Schema::dropIfExists('students');
        Schema::dropIfExists('mentors');
        Schema::dropIfExists('users');
    }
};