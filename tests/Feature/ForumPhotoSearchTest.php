<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\ReportEmbedding;
use App\Services\EmbeddingModels;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ForumPhotoSearchTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_photo_results_keep_filters_skip_hidden_and_expire_or_clear(): void
    {
        $this->freezeTime();
        $near = Report::factory()->found()->create(['title' => 'Barang visual pertama', 'area_id' => 1, 'photo' => 'near.jpg']);
        $other = Report::factory()->found()->create(['title' => 'Barang visual lain', 'area_id' => 2, 'photo' => 'other.jpg']);
        $hidden = Report::factory()->found()->create(['title' => 'Barang yang disembunyikan', 'area_id' => 1, 'photo' => 'hidden.jpg', 'hidden_at' => now()]);
        $text = Report::factory()->found()->create(['title' => 'Kata kunci tersimpan', 'area_id' => 1]);
        foreach ([$near, $other, $hidden] as $report) {
            ReportEmbedding::updateOrCreate(['report_id' => $report->id], [
                'photo_source' => $report->photo, 'photo_model' => EmbeddingModels::PHOTO_VERSION,
                'photo_vector' => [1, 0],
            ]);
        }
        $this->mock(EmbeddingModels::class, function ($mock): void {
            $mock->shouldReceive('photoAvailable')->andReturnTrue();
            $mock->shouldReceive('photo')->twice()->andReturn(['vector' => [1, 0], 'preview' => 'eA==']);
        });
        $filters = ['area_id' => 1, 'q' => 'Kata kunci tersimpan'];
        $landing = route('reports.index', $filters);
        $jpeg = file_get_contents(database_path('seeders/demo/item-01.jpg'));
        $this->post(route('photo-search.store', $filters), ['search_photo' => UploadedFile::fake()->create('bukan.jpg', 4, 'text/plain')])
            ->assertRedirect($landing)->assertSessionHasErrorsIn('photoSearch', 'search_photo');
        $this->post(route('photo-search.store', $filters), ['search_photo' => UploadedFile::fake()->createWithContent('foto.jpg', $jpeg)->size(5121)])
            ->assertRedirect($landing)->assertSessionHasErrorsIn('photoSearch', 'search_photo');

        $this->post(route('photo-search.store', $filters), ['search_photo' => UploadedFile::fake()->createWithContent('foto.jpg', $jpeg)])->assertRedirect($landing);
        $this->get($landing)->assertOk()->assertSee($near->title)->assertDontSee($other->title)->assertDontSee($hidden->title)->assertSee('Hapus Foto');
        $this->get(route('reports.index', ['area_id' => 3]))->assertOk()->assertSee('Belum ada barang yang mirip.');
        $this->delete(route('photo-search.destroy', $filters))->assertRedirect($landing);
        $this->get($landing)->assertOk()->assertSee($text->title)->assertDontSee($near->title)->assertDontSee('Hapus Foto');

        $this->post(route('photo-search.store', $filters), ['search_photo' => UploadedFile::fake()->createWithContent('foto.jpg', $jpeg)])->assertRedirect($landing);
        $this->travel(16)->minutes();
        $this->get($landing)->assertOk()->assertSee('Pencarian foto sudah berakhir')->assertSee($text->title)->assertDontSee('Hapus Foto');
    }
}
