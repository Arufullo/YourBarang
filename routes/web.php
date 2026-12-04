<?php

use App\Http\Controllers\ArchiveController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClaimController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\HandoverController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PhotoSearchController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ReportController::class, 'index'])->name('reports.index');
Route::post('/cari-foto', [PhotoSearchController::class, 'store'])->middleware('throttle:12,1')->block(25, 15)->name('photo-search.store');
Route::delete('/cari-foto', [PhotoSearchController::class, 'destroy'])->block(25, 15)->name('photo-search.destroy');
Route::get('/barang-ketemu', [ReportController::class, 'index'])->name('reports.found');
Route::get('/laporan/{report}', [ReportController::class, 'show'])->whereNumber('report')->name('reports.show');
Route::get('/laporan/{report}/foto', [ReportController::class, 'photo'])->whereNumber('report')->name('reports.photo');
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])
    ->middleware('throttle:20,1')->block(20, 5)->name('google.callback');

Route::middleware('guest')->group(function () {
    Route::view('/masuk', 'auth', ['register' => false])->name('login');
    Route::view('/daftar', 'auth', ['register' => true])->name('register');
    Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::post('/daftar', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])
        ->middleware('throttle:10,1')->block(20, 5)->name('google.redirect');
});

Route::middleware('auth')->group(function () {
    Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [ReportController::class, 'dashboard'])->name('dashboard');
    Route::post('/auth/google/hubungkan', [GoogleAuthController::class, 'link'])
        ->middleware('throttle:8,1')->block(20, 5)->name('google.link');
    Route::post('/pesan', [MessageController::class, 'store'])->name('messages.store');
    Route::patch('/pesan/{message}/baca', [MessageController::class, 'markRead'])->whereNumber('message')->name('messages.read');
    Route::patch('/notifikasi/{notification}/baca', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'markAllRead'])->name('notifications.readAll');
    Route::get('/laporan/buat', [ReportController::class, 'create'])->name('reports.create');
    Route::post('/laporan', [ReportController::class, 'store'])->name('reports.store');

    Route::get('/laporan/{report}/klaim/buat', [ClaimController::class, 'create'])->name('claims.create');
    Route::post('/laporan/{report}/klaim', [ClaimController::class, 'store'])->name('claims.store');
    Route::get('/klaim/{claim}', [ClaimController::class, 'show'])->name('claims.show');
    Route::get('/klaim/{claim}/lampiran', [ClaimController::class, 'attachment'])->name('claims.attachment');
    Route::post('/klaim/{claim}/keputusan', [ClaimController::class, 'decide'])->name('claims.decide');
    Route::post('/klaim/{claim}/jadwal', [HandoverController::class, 'store'])->name('handovers.store');
    Route::patch('/klaim/{claim}/jadwal/{handover}', [HandoverController::class, 'update'])->whereNumber('handover')->name('handovers.update');

    Route::prefix('admin')->name('admin.')->middleware('can:archive-reports')->group(function () {
        Route::get('/barang-ketemu', [ArchiveController::class, 'index'])->name('reports.index');
        Route::patch('/barang-ketemu/{report}/arsip', [ArchiveController::class, 'update'])->name('reports.archive');
    });
});
