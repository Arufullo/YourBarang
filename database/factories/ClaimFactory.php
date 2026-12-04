<?php

namespace Database\Factories;

use App\Models\Claim;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Claim>
 */
class ClaimFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'found_report_id' => Report::factory()->found(),
            'claimant_id' => User::factory(),
            'evidence' => 'Ada stiker nama dan tanda kecil di bagian bawah barang.',
            'status' => Claim::PENDING,
        ];
    }

    public function rejected(): static
    {
        return $this->state([
            'status' => Claim::REJECTED,
            'reason' => 'Ciri khusus yang disampaikan tidak sesuai dengan barang temuan.',
        ]);
    }

    public function approved(): static
    {
        return $this->state(['status' => Claim::APPROVED, 'reason' => null])
            ->afterCreating(function (Claim $claim): void {
                foreach ([$claim->foundReport, $claim->lostReport] as $report) {
                    $report?->changeStatus(Report::PENDING, $claim->foundReport->user_id, 'Klaim disetujui oleh penemu.');
                }
            });
    }
}
