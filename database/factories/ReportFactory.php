<?php

namespace Database\Factories;

use App\Models\Area;
use App\Models\Category;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Report>
 */
class ReportFactory extends Factory
{
    public function definition(): array
    {
        $item = fake()->randomElement(['Botol minum', 'Dompet', 'Jaket', 'Tas', 'Tempat pensil']);
        $color = fake()->randomElement(['biru', 'hijau', 'hitam', 'merah', 'putih']);
        $title = $item.' '.$color;

        return [
            'user_id' => User::factory(),
            'category_id' => fn () => Category::where('active', true)->inRandomOrder()->firstOrFail()->id,
            'area_id' => fn () => Area::where('active', true)->inRandomOrder()->firstOrFail()->id,
            'kind' => Report::LOST,
            'title' => $title,
            'description' => $title.' terakhir terlihat di area kampus.',
            'occurred_on' => now('Asia/Jakarta')->subDays(fake()->numberBetween(1, 14))->toDateString(),
            'status' => Report::ACTIVE,
            'status_updated_at' => now(),
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Report $report): void {
            $report->history()->create([
                'actor_id' => $report->user_id,
                'status' => $report->status,
                'reason' => 'Laporan contoh diterbitkan.',
            ]);
        });
    }

    public function lost(): static
    {
        return $this->state(['kind' => Report::LOST]);
    }

    public function found(): static
    {
        return $this->state(fn (array $attributes): array => [
            'kind' => Report::FOUND,
            'description' => $attributes['title'].' ditemukan di area kampus.',
        ]);
    }
}
