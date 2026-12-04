<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Services\EmbeddingModels;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MatchingModelTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_installed_models_index_a_report_and_search_the_public_grid(): void
    {
        $models = $this->requireInstalledModels();

        $bytes = file_get_contents(database_path('seeders/demo/item-02.jpg'));
        Storage::fake('local')->put('reports/sample.jpg', $bytes);

        $report = Report::factory()->create([
            'kind' => Report::FOUND,
            'title' => 'Botol minum biru',
            'description' => 'Botol minum biru berbahan logam dengan penutup hitam.',
            'photo' => 'reports/sample.jpg',
        ]);

        $indexed = $report->fresh()->embedding;
        $this->assertNotNull($indexed);
        $this->assertCount(384, $indexed->photo_vector);
        $this->assertCount(384, $indexed->text_vector);

        $match = $models->text('Tumbler biru', 'Botol air biru dari metal dengan tutup warna hitam.');
        $different = $models->text('Kartu akses kantor', 'Kartu plastik putih untuk masuk gedung.');
        $this->assertGreaterThan(
            EmbeddingModels::cosine($indexed->text_vector, $different),
            EmbeddingModels::cosine($indexed->text_vector, $match),
        );

        $filters = ['area_id' => $report->area_id, 'kind' => Report::FOUND];
        $url = route('reports.index', $filters);
        $this->post(route('photo-search.store', $filters), [
            'search_photo' => UploadedFile::fake()->createWithContent('search.jpg', $bytes),
            'extra_photos' => ['detail' => UploadedFile::fake()->createWithContent('detail.jpg', $bytes)],
        ])->assertRedirect($url)->assertSessionHasNoErrors();
        $this->get($url)->assertOk()->assertSee('2 foto')->assertSee('1 kandidat berdasarkan foto')->assertSee($report->title);
    }

    public function test_hybrid_sort_promotes_the_same_item_over_a_similar_item(): void
    {
        $this->requireInstalledModels();

        $disk = Storage::fake('local');
        $disk->put('reports/blue.jpg', file_get_contents(database_path('seeders/demo/item-02.jpg')));
        $disk->put('reports/green.jpg', file_get_contents(database_path('seeders/demo/item-16.jpg')));

        $attributes = [
            'category_id' => 2,
            'area_id' => 2,
            'occurred_on' => '2026-11-01',
        ];

        $lost = Report::factory()->create([
            ...$attributes,
            'kind' => Report::LOST,
            'title' => 'Tumbler biru hilang',
            'description' => 'Botol logam warna biru dengan tutup hitam tertinggal di kantin.',
            'photo' => 'reports/blue.jpg',
        ]);
        $similar = Report::factory()->create([
            ...$attributes,
            'kind' => Report::FOUND,
            'title' => 'Botol hijau temuan',
            'description' => 'Botol minum plastik hijau dengan tutup putih.',
            'photo' => 'reports/green.jpg',
        ]);
        $match = Report::factory()->create([
            ...$attributes,
            'kind' => Report::FOUND,
            'title' => 'Botol biru temuan',
            'description' => 'Botol minum biru dari logam dengan tutup hitam.',
            'occurred_on' => '2026-11-02',
            'photo' => 'reports/blue.jpg',
        ]);

        $this->actingAs($lost->owner)->get(route('dashboard'))
            ->assertSeeInOrder([$similar->title, $match->title]);
        $this->get(route('dashboard', ['urutan_saran' => 'kemiripan']))
            ->assertSeeInOrder([$match->title, $similar->title])
            ->assertSee('Foto tampak mirip')->assertSee('Kata yang sama');
    }

    private function requireInstalledModels(): EmbeddingModels
    {
        if (getenv('YOURBARANG_TEST_REAL_MODELS') !== '1') {
            $this->markTestSkipped('Set YOURBARANG_TEST_REAL_MODELS=1 after installing the ONNX models.');
        }

        $models = app(EmbeddingModels::class);
        $this->assertTrue($models->photoAvailable(), 'Install the DINOv2 model before running this test.');
        $this->assertTrue($models->textAvailable(), 'Install the multilingual E5 model and tokenizer.');

        return $models;
    }
}
