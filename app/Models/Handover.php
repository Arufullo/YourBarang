<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['proposer_id', 'scheduled_at', 'location'])]
class Handover extends Model
{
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
