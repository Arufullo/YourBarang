<?php

namespace App\Models;

use App\Notifications\ForumResponse;
use App\Notifications\ReportFound;
use Database\Factories\ReportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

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
        return $this->hidden_at === null && in_array($this->status, self::PUBLIC, true);
    }

    public function canBeReportedFoundBy(?int $userId): bool
    {
        return $this->kind === self::LOST && $this->status === self::ACTIVE
            && $this->isVisible() && $this->user_id !== $userId;
    }

    public function hasFoundNoticeFrom(int $finderId): bool
    {
        return $this->owner->notifications()->where('type', ReportFound::class)
            ->where('data->report_id', $this->id)->where('data->finder_id', $finderId)->exists();
    }

    public function linkTo(Report $ownReport): void
    {
        [$lost, $found] = $this->kind === self::LOST ? [$this, $ownReport] : [$ownReport, $this];
        $created = DB::table('report_links')->insertOrIgnore([
            'lost_report_id' => $lost->id,
            'found_report_id' => $found->id,
            'user_id' => $ownReport->user_id,
            'created_at' => now(),
        ]);
        if ($created && $this->user_id !== $ownReport->user_id) {
            $this->owner->notify(new ForumResponse($this, 'Ada laporan terkait yang ditautkan.', 'tautan'));
        }
    }

    #[Scope]
    protected function visible(Builder $query): void
    {
        $query->whereNull('hidden_at')->whereIn('status', self::PUBLIC);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function embedding(): HasOne
    {
        return $this->hasOne(ReportEmbedding::class);
    }

    public function hasRunningClaims(): bool
    {
        return Claim::where(fn (Builder $query) => $query->where('found_report_id', $this->id)->orWhere('lost_report_id', $this->id))
            ->where(fn (Builder $query) => $query->whereIn('status', [Claim::PENDING, Claim::UNDER_REVIEW])
                ->orWhere(fn (Builder $approved) => $approved->where('status', Claim::APPROVED)
                    ->whereDoesntHave('latestHandover', fn (Builder $handover) => $handover
                        ->whereNotNull('finder_confirmed_at')->whereNotNull('claimant_confirmed_at')->whereNull('cancelled_at'))))
            ->exists();
    }

    public function changeStatus(string $status, ?int $actorId, ?string $reason = null): void
    {
        $this->status = $status;
        $this->status_updated_at = now();
        $this->save();
        $this->history()->create(['status' => $status, 'actor_id' => $actorId, 'reason' => $reason]);
    }
}
