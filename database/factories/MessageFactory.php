<?php

namespace Database\Factories;

use App\Models\Claim;
use App\Models\Message;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Message>
 */
class MessageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'claim_id' => Claim::factory(),
            'report_id' => fn (array $attributes): int => Claim::findOrFail($attributes['claim_id'])->found_report_id,
            'sender_id' => fn (array $attributes): int => Claim::findOrFail($attributes['claim_id'])->claimant_id,
            'recipient_id' => fn (array $attributes): int => Claim::findOrFail($attributes['claim_id'])->foundReport->user_id,
            'body' => 'Halo, saya ingin memastikan ciri barang dan jadwal pengambilannya.',
        ];
    }
}
