<?php

namespace App\Models;

use Database\Factories\MessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['sender_id', 'recipient_id', 'report_id', 'claim_id', 'body', 'read_at'])]
class Message extends Model
{
    /** @use HasFactory<MessageFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_id');
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }

    public function claim(): BelongsTo
    {
        return $this->belongsTo(Claim::class);
    }

    public function markAsRead(): void
    {
        if ($this->read_at === null) {
            static::whereKey($this->getKey())->whereNull('read_at')->update(['read_at' => now()]);
        }
    }

    public static function between(int $first, int $second): Builder
    {
        return self::query()->where(fn (Builder $query) => $query
            ->where(fn (Builder $sent) => $sent->where('sender_id', $first)->where('recipient_id', $second))
            ->orWhere(fn (Builder $received) => $received->where('sender_id', $second)->where('recipient_id', $first)));
    }
}
