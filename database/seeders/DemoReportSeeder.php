<?php

namespace Database\Seeders;

use App\Models\Area;
use App\Models\Category;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class DemoReportSeeder extends Seeder
{
    public function run(?User $owner = null): void
    {
        $directory = __DIR__.'/demo';
        $examples = json_decode(file_get_contents($directory.'/reports.json'), true, 512, JSON_THROW_ON_ERROR);
        $categories = Category::pluck('id', 'name');
        $areas = Area::pluck('id', 'name');

        DB::transaction(function () use ($examples, $directory, $owner, $categories, $areas): void {
            $owner ??= User::firstOrCreate(
                ['email' => 'demo@yourbarang.test'],
                ['name' => 'Pelapor Demo', 'password' => Str::random(40)],
            );
            $owner = User::lockForUpdate()->findOrFail($owner->id);

            foreach ($examples as $example) {
                $name = isset($example['photo']) ? basename($example['photo']) : null;
                $path = $name ? 'demo/'.$name : null;
                $existing = $owner->reports()->where('photo', $path);
                if ($path === null) {
                    $existing->where('title', $example['title'])->where('kind', $example['kind'])->whereDate('occurred_on', $example['date']);
                }
                if ($existing->exists()) {
                    continue;
                }
                if ($path !== null && ! Storage::disk('local')->put($path, file_get_contents($directory.'/'.$name))) {
                    throw new RuntimeException('Foto contoh gagal disimpan.');
                }

                Report::factory()->for($owner, 'owner')->create([
                    'title' => $example['title'],
                    'kind' => $example['kind'],
                    'description' => $example['description'],
                    'category_id' => $categories[$example['category']],
                    'area_id' => $areas[$example['area']],
                    'occurred_on' => $example['date'],
                    'occurred_at' => $example['time'],
                    'photo' => $path,
                ]);
            }
        });
    }
}
