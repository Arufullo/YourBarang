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
        if (getenv('YOURBARANG_TEST_REAL_MODELS') !== '1') {
            $this->markTestSkipped('Set YOURBARANG_TEST_REAL_MODELS=1 after installing the ONNX models.');
        }

        $models = app(EmbeddingModels::class);
        $this->assertTrue($models->photoAvailable(), 'Install the DINOv2 model before running this test.');
        $this->assertTrue($models->textAvailable(), 'Install the multilingual E5 model and tokenizer.');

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
        ])->assertRedirect($url)->assertSessionHasNoErrors();
        $this->get($url)->assertOk()->assertSee('1 kandidat berdasarkan foto')->assertSee($report->title);
    }
}
