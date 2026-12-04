<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\User;
use App\Notifications\SuggestionMatchFound;
use App\Services\EmbeddingModels;
use App\Services\ReportEmbeddings;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class MatchingTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['yourbarang.model_directory' => storage_path('framework/testing/no-models')]);
    }

    public function test_suggestions_rank_public_active_pairs_and_notify_once(): void
    {
        $lost = $this->report(Report::LOST, 'Dompet hitam hilang', '2026-11-01');
        $weekLater = $this->report(Report::FOUND, 'Temuan tujuh hari', '2026-11-08');
        $nearest = $this->report(Report::FOUND, 'Temuan esok hari', '2026-11-02');
        $otherArea = $this->report(Report::FOUND, 'Temuan di area lain', '2026-11-01', ['area_id' => 2]);
        $this->report(Report::FOUND, 'Temuan terlalu awal', '2026-10-31');
        $this->report(Report::FOUND, 'Temuan terlalu lambat', '2026-11-09');
        $this->report(Report::FOUND, 'Temuan kategori lain', '2026-11-01', ['category_id' => 2]);
        $this->report(Report::FOUND, 'Temuan diarsipkan', '2026-11-01', ['status' => Report::ARCHIVED]);

        $this->actingAs($lost->owner)->get(route('dashboard'))->assertOk()
            ->assertSeeInOrder([$nearest->title, $weekLater->title, $otherArea->title])
            ->assertSee('Area sama, selisih 1 hari')->assertSee('Saran pasangan laporan di area sama')
            ->assertDontSee('Temuan terlalu awal')->assertDontSee('Temuan terlalu lambat')
            ->assertDontSee('Temuan kategori lain')->assertDontSee('Temuan diarsipkan');
        $this->assertSame(2, $lost->owner->notifications()->where('type', SuggestionMatchFound::class)->count());
        $this->assertSame(1, $nearest->owner->notifications()->where('type', SuggestionMatchFound::class)->count());

        $nearest->changeStatus(Report::PENDING, $nearest->user_id);
        $this->get(route('dashboard'))->assertViewHas('matches', fn ($matches) => $matches
            ->every(fn (array $match) => ! $match['report']->is($nearest)));
        $nearest->changeStatus(Report::ACTIVE, $nearest->user_id);
        $otherArea->update(['area_id' => 1]);
        $this->assertSame(3, $lost->owner->notifications()->where('type', SuggestionMatchFound::class)->count());
        $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertDontSee($nearest->title);
    }

    public function test_hybrid_suggestions_use_current_text_and_work_without_photos(): void
    {
        $lost = $this->report(Report::LOST, 'Dompet lipat cokelat', '2026-11-01');
        $good = $this->report(Report::FOUND, 'Dompet kulit ditemukan', '2026-11-03');
        $poor = $this->report(Report::FOUND, 'Kartu akses rusak', '2026-11-01');

        foreach ([[$lost, [1.0, 0.0]], [$good, [1.0, 0.0]], [$poor, [0.0, 1.0]]] as [$report, $vector]) {
            $report->embedding()->create([
                'text_source' => ReportEmbeddings::textSource($report),
                'text_model' => EmbeddingModels::TEXT_VERSION,
                'text_vector' => $vector,
            ]);
        }

        $this->actingAs($lost->owner)->get(route('dashboard'))->assertSeeInOrder([$poor->title, $good->title]);
        $this->get(route('dashboard', ['urutan_saran' => 'kemiripan']))
            ->assertSeeInOrder([$good->title, $poor->title])
            ->assertSee('Kata yang sama')->assertDontSee('Foto tampak mirip');
    }

    public function test_photo_search_reuses_filters_rank_and_session_until_cleared_or_expired(): void
    {
        $earliest = $this->report(Report::FOUND, 'Foto mirip pertama', '2026-11-01', ['photo' => 'reports/first.jpg']);
        $latest = $this->report(Report::FOUND, 'Foto mirip terbaru', '2026-11-02', ['photo' => 'reports/latest.jpg']);
        $differentArea = $this->report(Report::FOUND, 'Foto area berbeda', '2026-11-01', ['photo' => 'reports/other.jpg', 'area_id' => 2]);
        $stale = $this->report(Report::FOUND, 'Foto telah diganti', '2026-11-01', ['photo' => 'reports/updated.jpg']);
        $archived = $this->report(Report::FOUND, 'Foto sudah diarsipkan', '2026-11-01', ['photo' => 'reports/archive.jpg', 'status' => Report::ARCHIVED]);
        $weak = $this->report(Report::FOUND, 'Foto berbeda jauh', '2026-11-01', ['photo' => 'reports/weak.jpg']);
        $completed = $this->report(Report::FOUND, 'Foto serah terima selesai', '2026-11-01', ['photo' => 'reports/completed.jpg', 'status' => Report::COMPLETED]);
        $latest->forceFill(['created_at' => $earliest->created_at->copy()->addSecond()])->save();

        foreach ([$earliest, $latest, $differentArea, $stale, $archived, $weak, $completed] as $report) {
            $report->embedding()->create([
                'photo_model' => EmbeddingModels::PHOTO_VERSION,
                'photo_source' => $report->is($stale) ? 'reports/old.jpg' : $report->photo,
                'photo_vector' => $report->is($weak) ? [0.0, 1.0] : [1.0, 0.0],
            ]);
        }

        $this->partialMock(EmbeddingModels::class, function ($mock): void {
            $mock->shouldReceive('photoAvailable')->andReturn(true);
            $mock->shouldReceive('photo')->twice()->andReturn(['vector' => [1.0, 0.0], 'preview' => 'aGVsbG8=']);
        });
        $filter = ['area_id' => 1, 'q' => $weak->title];
        $url = route('reports.index', $filter);
        $this->post(route('photo-search.store', $filter), ['search_photo' => $this->photo()])->assertRedirect($url);
        $key = session('report_photo_search');
        $this->assertNotNull($key);
        $this->get($url)->assertOk()->assertSee('2 kandidat berdasarkan foto')->assertSeeInOrder([$latest->title, $earliest->title])
            ->assertDontSee($differentArea->title)->assertDontSee($stale->title)->assertDontSee('<h3 class="report-card-title">'.$weak->title.'</h3>', false)
            ->assertDontSee($archived->title)->assertDontSee($completed->title);
        $this->get(route('reports.index', ['status' => Report::COMPLETED]))->assertSee($completed->title)->assertDontSee($latest->title);

        $this->delete(route('photo-search.destroy', $filter))->assertRedirect($url)->assertSessionMissing('report_photo_search');
        $this->assertNull(Cache::get($key));
        $this->get($url)->assertSee('<h3 class="report-card-title">'.$weak->title.'</h3>', false)->assertDontSee($earliest->title)->assertDontSee('Pencarian foto aktif');
        $this->post(route('photo-search.store', $filter), ['search_photo' => $this->photo()])->assertRedirect($url);
        $this->travel(16)->minutes();
        $this->get($url)->assertSee('Pencarian foto sudah berakhir.')->assertSee($weak->title)->assertSessionMissing('report_photo_search');
    }

    public function test_optional_photos_reorder_results_and_invalid_extras_keep_the_active_search(): void
    {
        $lookalike = $this->report(Report::FOUND, 'Botol polos serupa', '2026-11-01', ['photo' => 'reports/plain.jpg']);
        $match = $this->report(Report::FOUND, 'Botol dengan stiker', '2026-11-01', ['photo' => 'reports/sticker.jpg']);
        foreach ([[$lookalike, [1.0, 0.0]], [$match, [0.8, 0.6]]] as [$report, $vector]) {
            $report->embedding()->create([
                'photo_model' => EmbeddingModels::PHOTO_VERSION,
                'photo_source' => $report->photo,
                'photo_vector' => $vector,
            ]);
        }

        $models = $this->partialMock(EmbeddingModels::class);
        $models->shouldReceive('photoAvailable')->andReturn(true);
        $models->shouldReceive('photo')->once()->andReturn(['vector' => [1.0, 0.0], 'preview' => 'aGVsbG8=']);
        $models->shouldReceive('searchPhotos')->once()->withArgs(fn (array $paths) => count($paths) === 3)
            ->andReturn([
                ['vector' => [1.0, 0.0], 'preview' => 'aGVsbG8='],
                ['vector' => [0.8, 0.6]],
                ['vector' => [0.8, 0.6]],
            ]);

        $upload = route('photo-search.store');
        $this->post($upload, ['search_photo' => $this->photo()])->assertSessionHasNoErrors();
        $legacyKey = session('report_photo_search');
        // A search started before deployment can still be read from the old cache format.
        Cache::put($legacyKey, ['vector' => [1.0, 0.0], 'preview' => 'aGVsbG8=', 'model' => EmbeddingModels::PHOTO_VERSION], 900);
        $this->get(route('reports.index'))->assertSeeInOrder([$lookalike->title, $match->title]);

        $this->post($upload, [
            'search_photo' => $this->photo(),
            'extra_photos' => ['detail' => UploadedFile::fake()->create('detail.pdf')],
        ])->assertSessionHasErrorsIn('photoSearch', 'search_photo')->assertSessionHas('report_photo_search', $legacyKey);
        $this->post($upload, [
            'search_photo' => $this->photo(),
            'extra_photos' => ['detail' => $this->photo(), 'angle' => $this->photo(), 'fourth' => $this->photo()],
        ])->assertSessionHasErrorsIn('photoSearch', 'search_photo')->assertSessionHas('report_photo_search', $legacyKey);

        $this->post($upload, [
            'search_photo' => $this->photo(),
            'extra_photos' => ['detail' => $this->photo(), 'angle' => $this->photo()],
        ])->assertSessionHasNoErrors();
        $this->assertNull(Cache::get($legacyKey));
        $this->get(route('reports.index'))->assertSee('3 foto')->assertSeeInOrder([$match->title, $lookalike->title]);
    }

    public function test_photo_results_paginate_and_validate_uploads(): void
    {
        $this->partialMock(EmbeddingModels::class, function ($mock): void {
            $mock->shouldReceive('photoAvailable')->andReturn(true);
            $mock->shouldReceive('photo')->once()->andReturn(['vector' => [1.0, 0.0], 'preview' => 'aGVsbG8=']);
        });

        $filters = ['area_id' => 1, 'kind' => Report::FOUND];
        $url = route('reports.index', $filters);
        $upload = route('photo-search.store', $filters);
        $this->post($upload, ['search_photo' => $this->photo()->size(5121)])
            ->assertRedirect($url)->assertSessionHasErrorsIn('photoSearch', 'search_photo');
        $this->post($upload, ['search_photo' => UploadedFile::fake()->create('contoh.pdf')])
            ->assertRedirect($url)->assertSessionHasErrorsIn('photoSearch', 'search_photo');

        $this->post($upload, ['search_photo' => $this->photo()])->assertRedirect($url);
        $this->get($url)->assertSee('Belum ada barang yang mirip.');

        for ($i = 1; $i <= 19; $i++) {
            $report = $this->report(Report::FOUND, 'Kandidat uji '.sprintf('%02d', $i), '2026-11-01', ['photo' => "reports/test-{$i}.jpg"]);
            $report->embedding()->create([
                'photo_model' => EmbeddingModels::PHOTO_VERSION,
                'photo_source' => $report->photo,
                'photo_vector' => [1.0, 0.0],
            ]);
        }
        $this->get($url)->assertSee('19 kandidat berdasarkan foto')->assertDontSee('Kandidat uji 01');
        $lastPageReport = Report::where('title', 'Kandidat uji 01')->sole();
        $page = ['kind' => Report::FOUND, 'area_id' => 1, 'page' => 2];
        $detail = route('reports.show', ['report' => $lastPageReport, 'asal' => 'hasil', ...$page]);
        $this->get(route('reports.index', $page))
            ->assertSee('Kandidat uji 01')->assertDontSee('Kandidat uji 19')->assertSee($detail);
        $this->get($detail)->assertOk()
            ->assertSee(route('reports.index', $page).'#laporan-'.$lastPageReport->id);
    }

    public function test_report_details_use_known_return_routes_and_ignore_invalid_query_values(): void
    {
        $report = $this->report(Report::FOUND, 'Dompet temuan', '2026-11-01', ['status' => Report::COMPLETED]);
        $direct = ['report' => $report, 'asal' => 'https://example.test'];

        $this->get(route('reports.show', $direct))->assertOk()->assertViewHas('backLink', [
            'url' => route('reports.found'),
            'label' => 'Kembali ke daftar',
        ]);
        $this->get(route('reports.show', [
            'report' => $report, 'asal' => 'ketemu', 'q' => 'dompet', 'area_id' => [2], 'page' => -1,
        ]))->assertOk()->assertViewHas('backLink', [
            'url' => route('reports.found', ['q' => 'dompet']).'#laporan-'.$report->id,
            'label' => 'Kembali ke Barang Ketemu',
        ]);
    }

    private function report(string $kind, string $title, string $date, array $changes = []): Report
    {
        return Report::factory()->create($changes + [
            'kind' => $kind,
            'title' => $title,
            'occurred_on' => $date,
            'category_id' => 1,
            'area_id' => 1,
        ]);
    }

    private function photo(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('barang.jpg', file_get_contents(database_path('seeders/demo/item-02.jpg')));
    }
}
