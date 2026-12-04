<?php

namespace Database\Factories;

use App\Models\Claim;
use App\Models\Handover;
use App\Models\Report;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Handover>
 */
class HandoverFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'claim_id' => Claim::factory()->approved(),
            'proposer_id' => fn (array $attributes): int => Claim::findOrFail($attributes['claim_id'])->foundReport->user_id,
            'scheduled_at' => now()->addDay(),
            'location' => 'Meja layanan Perpustakaan kampus',
        ];
    }

    public function accepted(): static
    {
        return $this->state(['accepted_at' => now()]);
    }

    public function completed(): static
    {
        return $this->accepted()->state([
            'scheduled_at' => now(),
            'finder_confirmed_at' => now(),
            'claimant_confirmed_at' => now(),
        ])->afterCreating(function (Handover $handover): void {
            $claim = $handover->claim;
            foreach ([$claim->foundReport, $claim->lostReport] as $report) {
                $report?->changeStatus(Report::COMPLETED, $claim->claimant_id, 'Kedua pihak mengonfirmasi serah terima pada jadwal yang sama.');
            }
        });
    }
}
