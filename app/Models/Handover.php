<?php

namespace App\Models;

use Database\Factories\HandoverFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['proposer_id', 'scheduled_at', 'location'])]
class Handover extends Model
{
    /** @use HasFactory<HandoverFactory> */
    use HasFactory;

    public function claim(): BelongsTo
    {
        return $this->belongsTo(Claim::class);
    }

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'accepted_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'finder_confirmed_at' => 'datetime',
            'claimant_confirmed_at' => 'datetime',
        ];
    }

    public function isComplete(): bool
    {
        return $this->finder_confirmed_at !== null && $this->claimant_confirmed_at !== null;
    }
}
