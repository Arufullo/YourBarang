<?php

namespace App\Models;

use Database\Factories\ReportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['category_id', 'area_id', 'kind', 'title', 'description', 'private_details', 'occurred_on', 'occurred_at', 'photo'])]
class Report extends Model
{
    /** @use HasFactory<ReportFactory> */
    use HasFactory;

    public const LOST = 'Hilang';

    public const FOUND = 'Temuan';

    public const ACTIVE = 'Aktif';

    public const PENDING = 'Menunggu Pengambilan';

    public const COMPLETED = 'Selesai';

    public const ARCHIVED = 'Diarsipkan';

    public const OPEN = [self::ACTIVE, self::PENDING];

    public const PUBLIC = [...self::OPEN, self::COMPLETED];

    protected function casts(): array
    {
        return ['occurred_on' => 'date', 'status_updated_at' => 'datetime'];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function history(): HasMany
    {
        return $this->hasMany(StatusEvent::class)->latest('id');
    }

    public function isVisible(): bool
    {
        return in_array($this->status, self::PUBLIC, true);
    }

    public function embedding(): HasOne
    {
        return $this->hasOne(ReportEmbedding::class);
    }

    public function changeStatus(string $status, ?int $actorId, ?string $reason = null): void
    {
        $this->status = $status;
        $this->status_updated_at = now();
        $this->save();
        $this->history()->create(['status' => $status, 'actor_id' => $actorId, 'reason' => $reason]);
    }
}
