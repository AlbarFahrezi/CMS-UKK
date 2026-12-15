<?php

use App\Http\Controllers\AdminCourseController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KasirController;
use App\Http\Controllers\MentorController;
use App\Http\Controllers\OwnerController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.process');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

Route::middleware(['auth', 'role:admin,kasir,mentor,owner'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
});

// Route Khusus Administrator
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/courses', [AdminCourseController::class, 'index'])->name('courses');
    Route::post('/courses', [AdminCourseController::class, 'storeCourse'])->name('courses.store');
    Route::put('/courses/{id}', [AdminCourseController::class, 'updateCourse'])->name('courses.update');
    Route::delete('/courses/{id}', [AdminCourseController::class, 'destroyCourse'])->name('courses.destroy');
    Route::post('/classes', [AdminCourseController::class, 'storeClass'])->name('classes.store');

    Route::get('/users', [AdminUserController::class, 'index'])->name('users');
    Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
    Route::put('/users/{id}', [AdminUserController::class, 'update'])->name('users.update');
    Route::patch('/users/{id}/toggle', [AdminUserController::class, 'toggleStatus'])->name('users.toggle');
});

// Route Kasir & Admin
Route::middleware(['auth', 'role:kasir,admin'])->prefix('kasir')->name('kasir.')->group(function () {
    Route::get('/transaksi', [KasirController::class, 'index'])->name('transaksi');
    Route::post('/transaksi', [KasirController::class, 'store'])->name('transaksi.store');
    Route::get('/nota/{nomorUnik}', [KasirController::class, 'cetakNota'])->name('nota');
});

// Route Mentor
Route::middleware(['auth', 'role:mentor'])->prefix('mentor')->name('mentor.')->group(function () {
    Route::get('/kelas', [MentorController::class, 'index'])->name('kelas');
    Route::post('/peserta/{id}/selesai', [MentorController::class, 'selesaikanPeserta'])->name('peserta.selesai');
});

// Route Owner & Admin
Route::middleware(['auth', 'role:owner,admin'])->prefix('owner')->name('owner.')->group(function () {
    Route::get('/produk', [OwnerController::class, 'produk'])->name('produk');
    Route::get('/laporan', [OwnerController::class, 'laporan'])->name('laporan');
    Route::get('/logs', [OwnerController::class, 'logs'])->name('logs');
});