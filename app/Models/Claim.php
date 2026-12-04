<?php

namespace App\Models;

use Database\Factories\ClaimFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['claimant_id', 'lost_report_id', 'evidence', 'attachment'])]
class Claim extends Model
{
    /** @use HasFactory<ClaimFactory> */
    use HasFactory;

    public const PENDING = 'Menunggu Pemeriksaan';

    public const APPROVED = 'Disetujui';

    public const REJECTED = 'Ditolak';

    public const UNDER_REVIEW = 'Dalam Peninjauan';

    protected function casts(): array
    {
        return [
            'disputed_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function disputer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disputed_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function foundReport(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }

    public function lostReport(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }

    public function claimant(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function handovers(): HasMany
    {
        return $this->hasMany(Handover::class)->latest('id');
    }

    public function latestHandover(): HasOne
    {
        return $this->hasOne(Handover::class)->latestOfMany();
    }

    public function finderIs(User $user): bool
    {
        return $this->foundReport->user_id === $user->id;
    }
}
