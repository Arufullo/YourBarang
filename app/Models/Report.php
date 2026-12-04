<?php

namespace App\Models;

use App\Notifications\ForumResponse;
use App\Notifications\ReportFound;
use App\Services\ReportMatches;
use Database\Factories\ReportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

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
        return [
            'occurred_on' => 'date',
            'status_updated_at' => 'datetime',
            'completion_requested_at' => 'datetime',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function completionRequester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completion_requested_by');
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
        if ($status === self::COMPLETED) {
            $this->completion_requested_at = null;
            $this->completion_requested_by = null;
            $this->completion_note = null;
        }
        $this->save();
        $this->history()->create(['status' => $status, 'actor_id' => $actorId, 'reason' => $reason]);
    }

    /**
     * Find opposite-kind reports paired via active/approved claims, report links, or Saran Pasangan.
     *
     * @return Collection<int, Report>
     */
    public function pairedReports(): Collection
    {
        $claimIds = Claim::where(fn (Builder $q) => $q->where('found_report_id', $this->id)->orWhere('lost_report_id', $this->id))
            ->whereIn('status', [Claim::PENDING, Claim::APPROVED])
            ->get(['found_report_id', 'lost_report_id'])
            ->flatMap(fn (Claim $claim): array => [$claim->found_report_id, $claim->lost_report_id]);

        $column = $this->kind === self::LOST ? 'lost_report_id' : 'found_report_id';
        $other = $this->kind === self::LOST ? 'found_report_id' : 'lost_report_id';
        $linkIds = DB::table('report_links')->where($column, $this->id)->pluck($other);

        $suggestionIds = $this->isVisible() && in_array($this->status, self::OPEN, true)
            ? app(ReportMatches::class)->candidates($this)->pluck('id')
            : collect();

        $ids = $claimIds->merge($linkIds)->merge($suggestionIds)
            ->filter(fn ($id): bool => $id !== null && (int) $id !== $this->id)
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            return collect();
        }

        return self::whereKey($ids)->whereIn('status', self::OPEN)->get();
    }

    public function deleteWithRelations(): void
    {
        DB::transaction(function (): void {
            $report = self::lockForUpdate()->find($this->id);
            if (! $report) {
                return;
            }

            $claims = Claim::where('found_report_id', $report->id)
                ->orWhere('lost_report_id', $report->id)
                ->get();

            foreach ($claims as $claim) {
                DB::table('messages')->where('claim_id', $claim->id)->update(['claim_id' => null]);
                $claim->handovers()->delete();
                if ($claim->attachment && Storage::disk('local')->exists($claim->attachment)) {
                    Storage::disk('local')->delete($claim->attachment);
                }
                $claim->delete();
            }

            DB::table('messages')->where('report_id', $report->id)->update(['report_id' => null]);
            DB::table('complaints')->where('report_id', $report->id)->delete();
            $report->comments()->whereNotNull('parent_id')->delete();
            $report->comments()->delete();
            DB::table('report_links')->where('lost_report_id', $report->id)->orWhere('found_report_id', $report->id)->delete();
            $report->history()->delete();

            $photo = $report->photo;
            $report->delete();

            if ($photo && str_starts_with($photo, 'reports/') && ! self::where('photo', $photo)->exists()) {
                Storage::disk('local')->delete($photo);
            }
        }, 3);
    }

    public static function purgeExpiredCompleted(): int
    {
        $cutoff = now()->subDays(3);
        $deleted = 0;

        foreach (self::where('status', self::COMPLETED)->where('status_updated_at', '<=', $cutoff)->select('id')->lazyById() as $candidate) {
            $candidate->deleteWithRelations();
            $deleted++;
        }

        return $deleted;
    }
}
