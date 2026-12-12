<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DosenController;
use App\Http\Controllers\MahasiswaController;
use App\Http\Controllers\PengajuanController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register'])
    ->middleware('throttle:5,1');

Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:10,1');

Route::middleware(['auth:sanctum', 'bearer-token'])->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'profile']);

    Route::middleware('role:mahasiswa')->prefix('mahasiswa')->group(function (): void {
        Route::get('/profile', [MahasiswaController::class, 'profile']);
        Route::put('/profile', [MahasiswaController::class, 'updateProfile']);
        Route::get('/dosen', [DosenController::class, 'forMahasiswa']);
        Route::get('/pengajuan', [PengajuanController::class, 'forMahasiswa']);
        Route::post('/pengajuan', [PengajuanController::class, 'storeForMahasiswa']);
        Route::get('/pengajuan/{pengajuan}', [PengajuanController::class, 'showForMahasiswa']);
    });

    Route::middleware('role:kaprodi')->prefix('kaprodi')->group(function (): void {
        Route::get('/profile', [AuthController::class, 'profile']);
        Route::get('/dashboard', [DashboardController::class, 'kaprodi']);
        Route::get('/mahasiswa', [MahasiswaController::class, 'indexForKaprodi']);
        Route::get('/pengajuan', [PengajuanController::class, 'indexForKaprodi']);
        Route::get('/pengajuan/{pengajuan}', [PengajuanController::class, 'showForKaprodi']);
        Route::post('/pengajuan/{pengajuan}/approve', [PengajuanController::class, 'approve']);
        Route::post('/pengajuan/{pengajuan}/reject', [PengajuanController::class, 'reject']);
        Route::post('/pembimbing/{pembimbing}/batalkan', [PengajuanController::class, 'cancelActiveAssignment']);
    });

    Route::middleware('role:kaprodi')->group(function (): void {
        Route::get('/dosen', [DosenController::class, 'index']);
        Route::get('/dosen/{dosen}/kuota', [DosenController::class, 'quota']);
        Route::post('/dosen', [DosenController::class, 'store']);
        Route::put('/dosen/{dosen}', [DosenController::class, 'update']);
        Route::delete('/dosen/{dosen}', [DosenController::class, 'destroy']);
    });
});
