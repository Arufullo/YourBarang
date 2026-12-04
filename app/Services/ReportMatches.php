<?php

namespace App\Services;

use App\Models\Report;
use App\Notifications\SuggestionMatchFound;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ReportMatches
{
    public function forUser(int $userId, bool $bySimilarity): LengthAwarePaginator
    {
        $candidates = collect();
        $mine = Report::query()->where('user_id', $userId)->where('status', Report::ACTIVE)->with('area');
        if ($bySimilarity) {
            $mine->with('embedding');
        }

        foreach ($mine->lazyById() as $own) {
            $query = $this->candidates($own)->with('area');
            if ($bySimilarity) {
                $query->with('embedding');
            }

            foreach ($query->lazyById() as $other) {
                $sameArea = $own->area_id === $other->area_id;
                $dayGap = (int) $own->occurred_on->diffInDays($other->occurred_on, absolute: true);
                $candidates->push([
                    'own' => $own,
                    'report' => $other,
                    'same_area' => $sameArea,
                    'day_gap' => $dayGap,
                    'similarity' => $bySimilarity ? $this->similarity($own, $other, $sameArea, $dayGap) : null,
                ]);
            }
        }

        $ordered = $candidates->sortBy(fn (array $match) => [
            -($match['similarity']['score'] ?? 0),
            ! $match['same_area'],
            $match['day_gap'],
            -$match['report']->created_at?->getTimestamp(),
            -$match['report']->id,
            -$match['own']->id,
        ])->values();

        $page = LengthAwarePaginator::resolveCurrentPage('saran');

        return (new LengthAwarePaginator($ordered->forPage($page, 8), $ordered->count(), 8, $page, [
            'pageName' => 'saran',
            'path' => route('dashboard'),
        ]))->withQueryString()->fragment('saran');
    }

    public function notifyNewPairs(Report $report): void
    {
        if ($report->status !== Report::ACTIVE || ! $report->isVisible()) {
            return;
        }

        foreach ($this->candidates($report)->where('area_id', $report->area_id)->lazyById() as $candidate) {
            $lostId = $report->kind === Report::LOST ? $report->id : $candidate->id;
            $foundId = $report->kind === Report::FOUND ? $report->id : $candidate->id;

            DB::transaction(function () use ($lostId, $foundId): void {
                $pair = Report::whereKey([$lostId, $foundId])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                $lost = $pair->get($lostId);
                $found = $pair->get($foundId);
                if (! $lost || ! $found || $lost->status !== Report::ACTIVE || $found->status !== Report::ACTIVE
                    || $lost->kind !== Report::LOST || $found->kind !== Report::FOUND
                    || $lost->user_id === $found->user_id
                    || $lost->category_id !== $found->category_id || $lost->area_id !== $found->area_id
                    || $found->occurred_on->lt($lost->occurred_on) || $found->occurred_on->gt($lost->occurred_on->copy()->addDays(7))) {
                    return;
                }

                $dayGap = (int) $lost->occurred_on->diffInDays($found->occurred_on, absolute: true);

                foreach ([[$lost, $found], [$found, $lost]] as [$own, $other]) {
                    $created = DB::table('notified_suggestions')->insertOrIgnore([
                        'user_id' => $own->user_id,
                        'lost_report_id' => $lostId,
                        'found_report_id' => $foundId,
                        'created_at' => now(),
                    ]);

                    if ($created) {
                        $own->owner->notify(new SuggestionMatchFound($own, $other, $dayGap));
                    }
                }
            }, 3);
        }
    }

    private function candidates(Report $report): Builder
    {
        $lost = $report->kind === Report::LOST;
        $from = $report->occurred_on->copy()->addDays($lost ? 0 : -7)->toDateString();
        $until = $report->occurred_on->copy()->addDays($lost ? 8 : 1)->toDateString();

        return Report::query()
            ->where('status', Report::ACTIVE)
            ->where('user_id', '!=', $report->user_id)
            ->where('kind', $lost ? Report::FOUND : Report::LOST)
            ->where('category_id', $report->category_id)
            ->where('occurred_on', '>=', $from)
            ->where('occurred_on', '<', $until);
    }

    private function similarity(Report $own, Report $other, bool $sameArea, int $dayGap): array
    {
        $ownText = ReportEmbeddings::textVector($own);
        $otherText = ReportEmbeddings::textVector($other);
        $ownPhoto = ReportEmbeddings::photoVector($own);
        $otherPhoto = ReportEmbeddings::photoVector($other);
        $photo = $ownPhoto && $otherPhoto;

        $textScore = $ownText && $otherText
            ? max(0, EmbeddingModels::cosine($ownText, $otherText))
            : $this->sharedWords($own, $other);
        $weights = config('yourbarang.match_weights');
        $dataScore = (0.65 * (int) $sameArea) + (0.35 * (1 - $dayGap / 7));
        $score = $textScore * $weights['text'] + $dataScore * $weights['incident'];
        $weight = $weights['text'] + $weights['incident'];

        if ($photo) {
            $score += max(0, EmbeddingModels::cosine($ownPhoto, $otherPhoto)) * $weights['photo'];
            $weight += $weights['photo'];
        }

        return ['score' => $score / $weight, 'photo_compared' => $photo];
    }

    private function sharedWords(Report $a, Report $b): float
    {
        $tokens = static function (Report $report): array {
            $words = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($report->title.' '.$report->description), flags: PREG_SPLIT_NO_EMPTY);

            return array_unique(array_diff($words, ['di', 'ke', 'dari', 'dan', 'yang', 'ada', 'ini', 'pada', 'dengan', 'saya', 'barang']));
        };
        $left = $tokens($a);
        $right = $tokens($b);
        $total = count(array_unique([...$left, ...$right]));

        return $total ? count(array_intersect($left, $right)) / $total : 0.0;
    }
}
