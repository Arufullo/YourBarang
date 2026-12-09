<?php

use App\Http\Controllers\AccountAdminController;
use App\Http\Controllers\ArchiveController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClaimController;
use App\Http\Controllers\HandoverController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\ModerationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PhotoSearchController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReportDiscussionController;
use App\Http\Controllers\ReportLookupController;
use App\Models\Report;
use Illuminate\Support\Facades\Route;

Route::get('/', [ReportController::class, 'index'])->name('reports.index');
Route::get('/dashboard-hilang', [ReportController::class, 'index'])->name('reports.dashboard.lost');
Route::get('/dashboard-temuan', [ReportController::class, 'index'])->name('reports.dashboard.found');
Route::post('/cari-foto', [PhotoSearchController::class, 'store'])->middleware('throttle:12,1')->block(25, 15)->name('photo-search.store');
Route::delete('/cari-foto', [PhotoSearchController::class, 'destroy'])->block(25, 15)->name('photo-search.destroy');
Route::get('/barang-ketemu', [ReportController::class, 'index'])->name('reports.found');
Route::get('/laporan/{report}', [ReportController::class, 'show'])->whereNumber('report')->name('reports.show');
Route::get('/laporan/{report}/foto', [ReportController::class, 'photo'])->whereNumber('report')->name('reports.photo');

Route::middleware('guest')->group(function () {
    Route::view('/masuk', 'auth', ['register' => false])->name('login');
    Route::view('/daftar', 'auth', ['register' => true])->name('register');
    Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::post('/daftar', [AuthController::class, 'register'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [ReportController::class, 'dashboard'])->name('dashboard');
    Route::get('/profil', [ProfileController::class, 'show'])->name('profile.show');
    Route::patch('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profil/sandi', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::post('/pesan', [MessageController::class, 'store'])->name('messages.store');
    Route::get('/pesan/{message}', [MessageController::class, 'open'])->whereNumber('message')->name('messages.open');
    Route::get('/pesan/pengguna/{peer}', [MessageController::class, 'direct'])->whereNumber('peer')->name('messages.direct');
    Route::patch('/pesan/{message}/baca', [MessageController::class, 'markRead'])->whereNumber('message')->name('messages.read');
    Route::get('/notifikasi/belum-dibaca', [NotificationController::class, 'unreadCount'])->name('notifications.unreadCount');
    Route::get('/notifikasi/ringkas', [NotificationController::class, 'preview'])->name('notifications.preview');
    Route::patch('/notifikasi/{notification}/baca', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'markAllRead'])->name('notifications.readAll');
    Route::get('/laporan/buat', [ReportController::class, 'create'])->name('reports.create');
    Route::post('/laporan', [ReportController::class, 'store'])->name('reports.store');
    Route::get('/laporan/{report}/ubah', [ReportController::class, 'edit'])->name('reports.edit');
    Route::patch('/laporan/{report}', [ReportController::class, 'update'])->name('reports.update');
    Route::post('/laporan/{report}/selesai', [ReportController::class, 'markComplete'])->whereNumber('report')->name('reports.complete');
    Route::patch('/laporan/{report}/arsip', [ArchiveController::class, 'update'])->name('reports.archive');
    Route::post('/laporan/{report}/komentar', [ReportDiscussionController::class, 'comment'])->name('reports.comments.store');
    Route::get('/laporan/{report}/ditemukan', fn (Report $report) => redirect(route('reports.show', $report).'#aksi-temuan'))->whereNumber('report')->name('reports.foundNotice');
    Route::post('/laporan/{report}/ditemukan', [ReportDiscussionController::class, 'notifyFound'])->whereNumber('report')->name('reports.foundNotice.store');
    Route::get('/laporan/{report}/diskusi', fn (Report $report) => redirect(route('reports.show', $report).'#diskusi'))->name('reports.discuss');
    Route::get('/laporan/{report}/tautan', fn (Report $report) => redirect(route('reports.show', $report).'#tautan'))->name('reports.links');
    Route::post('/laporan/{report}/tautan', [ReportDiscussionController::class, 'link'])->name('reports.links.store');
    Route::post('/laporan/{report}/aduan', [ModerationController::class, 'store'])->name('reports.complaints.store');
    Route::get('/laporan/{report}/pesan/{peer?}', [MessageController::class, 'show'])->whereNumber(['report', 'peer'])->name('reports.messages');

    Route::get('/laporan/{report}/klaim/buat', [ClaimController::class, 'create'])->name('claims.create');
    Route::post('/laporan/{report}/klaim', [ClaimController::class, 'store'])->name('claims.store');
    Route::get('/klaim/{claim}', [ClaimController::class, 'show'])->name('claims.show');
    Route::get('/klaim/{claim}/lampiran', [ClaimController::class, 'attachment'])->name('claims.attachment');
    Route::post('/klaim/{claim}/keputusan', [ClaimController::class, 'decide'])->name('claims.decide');
    Route::post('/klaim/{claim}/sengketa', [ClaimController::class, 'dispute'])->whereNumber('claim')->name('claims.dispute');
    Route::post('/klaim/{claim}/jadwal', [HandoverController::class, 'store'])->name('handovers.store');
    Route::patch('/klaim/{claim}/jadwal/{handover}', [HandoverController::class, 'update'])->whereNumber('handover')->name('handovers.update');

    Route::prefix('admin')->name('admin.')->middleware('can:archive-reports')->group(function () {
        Route::get('/akun', [AccountAdminController::class, 'index'])->name('accounts.index');
        Route::patch('/akun/{account}', [AccountAdminController::class, 'update'])->whereNumber('account')->name('accounts.update');
        Route::prefix('data/{lookup}')->where(['lookup' => 'kategori|area'])->name('lookups.')->group(function () {
            Route::get('/{entry?}', [ReportLookupController::class, 'index'])->whereNumber('entry')->name('index');
            Route::post('/', [ReportLookupController::class, 'save'])->name('store');
            Route::patch('/{entry}', [ReportLookupController::class, 'save'])->whereNumber('entry')->name('update');
        });
        Route::get('/barang-ketemu', [ArchiveController::class, 'index'])->name('reports.index');
        Route::patch('/barang-ketemu/{report}/arsip', [ArchiveController::class, 'update'])->name('reports.archive');
        Route::get('/verifikasi-selesai', [ArchiveController::class, 'pendingCompletions'])->name('completions.index');
        Route::patch('/verifikasi-selesai/{report}', [ArchiveController::class, 'approveCompletion'])->whereNumber('report')->name('completions.approve');
        Route::get('/sengketa', [ClaimController::class, 'disputeIndex'])->name('disputes.index');
        Route::patch('/sengketa/{claim}', [ClaimController::class, 'resolveDispute'])->whereNumber('claim')->name('disputes.resolve');
        Route::get('/moderasi', [ModerationController::class, 'index'])->name('moderation.index');
        Route::get('/moderasi/{complaint}', [ModerationController::class, 'show'])->name('moderation.show');
        Route::patch('/moderasi/{complaint}', [ModerationController::class, 'update'])->name('moderation.update');
    });
});
