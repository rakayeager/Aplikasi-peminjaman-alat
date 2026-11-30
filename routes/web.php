<?php

use App\Http\Controllers\AlatController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KategoriController;
use App\Http\Controllers\PeminjamanController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
    Route::post('/login/rfid', [AuthController::class, 'loginRfid'])->name('login.rfid');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Peminjaman (dapat diakses semua role untuk melihat & mengajukan)
    Route::get('/peminjaman', [PeminjamanController::class, 'index'])->name('peminjaman.index');
    Route::post('/peminjaman/ajukan', [PeminjamanController::class, 'ajukan'])->name('peminjaman.ajukan');
    Route::post('/peminjaman/ajukan-keranjang', [PeminjamanController::class, 'ajukanKeranjang'])->name('peminjaman.ajukanKeranjang');

    // Keranjang Peminjaman Siswa
    Route::post('/keranjang/tambah', [PeminjamanController::class, 'tambahKeranjang'])->name('keranjang.tambah');
    Route::delete('/keranjang/{id_alat}', [PeminjamanController::class, 'hapusKeranjang'])->name('keranjang.hapus');

    // Inventaris (lihat daftar alat untuk semua role)
    Route::get('/inventaris', [AlatController::class, 'index'])->name('alat.index');

    // Aksi Khusus Petugas & Admin
    Route::middleware('role:admin,petugas')->group(function () {
        Route::post('/peminjaman/{id}/setujui', [PeminjamanController::class, 'setujui'])->name('peminjaman.setujui');
        Route::post('/peminjaman/{id}/tolak', [PeminjamanController::class, 'tolak'])->name('peminjaman.tolak');
        Route::post('/peminjaman/{id}/kembalikan', [PeminjamanController::class, 'kembalikan'])->name('peminjaman.kembalikan');

        Route::post('/inventaris', [AlatController::class, 'store'])->name('alat.store');
        Route::put('/inventaris/{id}', [AlatController::class, 'update'])->name('alat.update');
        Route::put('/inventaris/{id}/stok', [AlatController::class, 'updateStok'])->name('alat.updateStok');
        Route::delete('/inventaris/{id}', [AlatController::class, 'destroy'])->name('alat.destroy');

        Route::post('/kategori', [KategoriController::class, 'store'])->name('kategori.store');
        Route::delete('/kategori/{id}', [KategoriController::class, 'destroy'])->name('kategori.destroy');
    });

    // Manajemen Pengguna & Cetak Label Khusus Admin
    Route::middleware('role:admin')->group(function () {
        Route::get('/label', [AlatController::class, 'label'])->name('alat.label');
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::patch('/users/{id}/rfid', [UserController::class, 'updateRfid'])->name('users.updateRfid');
        Route::patch('/users/{id}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggleStatus');
    });
});
