<?php

use App\Models\Report;
use App\Models\User;
use App\Services\EmbeddingModels;
use App\Services\ReportEmbeddings;
use App\Services\ReportMatches;
use Database\Seeders\DemoReportSeeder;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('yourbarang:admin {email}', function (): int {
    $user = User::where('email', mb_strtolower($this->argument('email')))->first();
    if (! $user) {
        $this->error('Daftarkan akun tersebut sebelum memberikan peran admin.');

        return 1;
    }

    $user->role = 'admin';
    $user->save();
    $this->info('Peran admin diberikan kepada '.$user->email.'.');

    return 0;
})->purpose('Berikan peran admin kepada akun yang sudah terdaftar');

Artisan::command('yourbarang:demo {email}', function (): int {
    if (! app()->environment('local')) {
        $this->error('Data demo hanya dapat ditambahkan di lingkungan lokal.');

        return 1;
    }

    $user = User::where('email', mb_strtolower($this->argument('email')))->first();
    if (! $user) {
        $this->error('Daftarkan akun yang akan memiliki laporan demo terlebih dahulu.');

        return 1;
    }

    app(DemoReportSeeder::class)->run($user);
    $this->info('Laporan demo tersedia di Beranda.');

    return 0;
})->purpose('Isi Beranda lokal dengan laporan contoh dari demo GitHub');

Artisan::command('yourbarang:archive-expired', function (): void {
    $days = config('yourbarang.archive_after_days');
    if ($days <= 0) {
        return;
    }

    $cutoff = now()->subDays($days);
    $eligible = fn () => Report::where('status', Report::COMPLETED)->where('status_updated_at', '<=', $cutoff);

    foreach ($eligible()->select('id')->lazyById() as $candidate) {
        DB::transaction(function () use ($eligible, $candidate): void {
            $report = $eligible()->lockForUpdate()->find($candidate->id);
            if ($report && ! $report->hasRunningClaims()) {
                $report->changeStatus(Report::ARCHIVED, null, 'Masa tayang Barang Ketemu berakhir.');
            }
        }, 3);
    }
})->purpose('Arsipkan laporan selesai yang melewati masa tayang');

if (config('yourbarang.archive_after_days') > 0) {
    Schedule::command('yourbarang:archive-expired')->daily()->withoutOverlapping(60);
}

Artisan::command('yourbarang:purge-completed', function (): void {
    $deleted = Report::purgeExpiredCompleted();
    $this->info("Laporan selesai kedaluwarsa dihapus: {$deleted}.");
})->purpose('Hapus otomatis laporan yang sudah berada di Barang Ketemu (Selesai) selama 3 hari');

Schedule::command('yourbarang:purge-completed')->hourly()->withoutOverlapping(60);

Artisan::command('yourbarang:index-matches {--scheduled}', function (EmbeddingModels $models, ReportEmbeddings $embeddings, ReportMatches $matches): int {
    foreach (Report::visible()->where('status', Report::ACTIVE)->where('kind', Report::FOUND)->lazyById() as $found) {
        $matches->notifyNewPairs($found);
    }

    if (! $models->photoAvailable() && ! $models->textAvailable()) {
        if (! $this->option('scheduled')) {
            $this->error('Model belum dipasang. Jalankan python scripts/matching/setup_models.py.');

            return 1;
        }

        return 0;
    }

    $failed = 0;
    foreach (Report::visible()->with('embedding')->lazyById() as $report) {
        try {
            $embeddings->refresh($report);
        } catch (Throwable $exception) {
            report($exception);
            $this->warn('Indeks laporan #'.$report->id.' gagal diperbarui.');
            $failed++;
        }
    }

    $this->info('Pemutakhiran indeks selesai. Laporan gagal: '.$failed.'.');

    return $failed ? 1 : 0;
})->purpose('Perbarui saran dan indeks pencocokan untuk laporan yang sudah ada');

Schedule::command('yourbarang:index-matches --scheduled')->hourly()->withoutOverlapping(60);
