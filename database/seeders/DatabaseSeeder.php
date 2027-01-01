<?php

namespace Database\Seeders;

use App\Models\Area;
use App\Models\Category;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        $examples = array_column(json_decode(file_get_contents(__DIR__.'/demo/reports.json'), true, 512, JSON_THROW_ON_ERROR), null, 'id');
        $examples[1]['title'] = 'Dompet hitam hilang';
        $examples[2]['title'] = 'Botol biru ditemukan';

        DB::transaction(function () use ($examples): void {
            $members = User::factory()->state(['password' => 'DemoBarang123!']);
            foreach ([1 => [1, 2], 2 => [3, 4], 3 => [5, 6], 4 => [7, 8], 5 => [9, 10]] as $number => $items) {
                $email = "anggota{$number}@yourbarang.test";
                $reporter = User::createOrFirst(
                    ['email' => $email],
                    $members->raw(['email' => $email, 'name' => "Anggota Demo {$number}"]),
                );
                $reporter = User::lockForUpdate()->findOrFail($reporter->id);

                foreach ($items as $item) {
                    $this->seedReport($reporter, $examples[$item]);
                }
            }
            $adminEmail = 'admin.demo@yourbarang.test';
            User::createOrFirst(
                ['email' => $adminEmail],
                $members->admin()->raw(['email' => $adminEmail, 'name' => 'Admin Demo']),
            );

        }, 3);
    }

    /** @param array{title: string, kind: string, category: string, area: string, description: string, photo: string} $example */
    private function seedReport(User $reporter, array $example): void
    {
        $report = $reporter->reports()->where('kind', $example['kind'])
            ->where('title', $example['title'])->lockForUpdate()->first();
        $name = basename($example['photo']);
        $path = 'demo/'.$name;

        if ($report?->photo !== null && $report->photo !== $path) {
            return;
        }

        $disk = Storage::disk('local');
        if (! $disk->exists($path)) {
            $contents = file_get_contents(__DIR__.'/demo/'.$name);
            if ($contents === false || ! $disk->put($path, $contents)) {
                throw new RuntimeException('Foto contoh gagal disimpan: '.$name);
            }
        }

        if ($report) {
            if ($report->photo === null) {
                $report->update(['photo' => $path]);
            }

            return;
        }

        Report::factory()->for($reporter, 'owner')->create([
            'kind' => $example['kind'],
            'title' => $example['title'],
            'description' => $example['description'],
            'category_id' => Category::where('name', $example['category'])->sole()->id,
            'area_id' => Area::where('name', $example['area'])->sole()->id,
            'occurred_on' => now('Asia/Jakarta')->subDay()->toDateString(),
            'photo' => $path,
        ]);
    }
}
