<?php

namespace App\Services;

use App\Models\Report;
use App\Models\User;
use App\Notifications\SuggestionMatchFound;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReportSuggestionService
{
    /**
     * @return Collection<int, array{
     *     user_report: Report,
     *     matched_report: Report,
     *     same_area: bool,
     *     days_diff: int,
     *     reason: string,
     * }>
     */
    public function suggestionsForUser(User $user): Collection
    {
        $userReports = $user->reports()
            ->where('status', Report::ACTIVE)
            ->with(['category', 'area'])
            ->get();

        if ($userReports->isEmpty()) {
            return collect();
        }

        $candidates = Report::query()
            ->where('status', Report::ACTIVE)
            ->where('user_id', '!=', $user->id)
            ->whereIn('category_id', $userReports->pluck('category_id')->unique())
            ->with(['category', 'area', 'owner'])
            ->get();

        $suggestions = collect();

        foreach ($userReports as $userReport) {
            foreach ($candidates as $candidate) {
                $daysDiff = $this->matchingDaysDiff($userReport, $candidate);
                if ($daysDiff === null) {
                    continue;
                }

                $sameArea = $userReport->area_id === $candidate->area_id;
                $areaLabel = $sameArea
                    ? "Area sama ({$candidate->area->name})"
                    : "Area {$candidate->area->name}";

                $suggestions->push([
                    'user_report' => $userReport,
                    'matched_report' => $candidate,
                    'same_area' => $sameArea,
                    'days_diff' => $daysDiff,
                    'reason' => "Kategori {$candidate->category->name} · {$areaLabel} · Selisih {$daysDiff} hari",
                ]);
            }
        }

        return $suggestions->sort(function (array $a, array $b): int {
            if ($a['same_area'] !== $b['same_area']) {
                return $a['same_area'] ? -1 : 1;
            }
            if ($a['days_diff'] !== $b['days_diff']) {
                return $a['days_diff'] <=> $b['days_diff'];
            }
            $createdCmp = $b['matched_report']->created_at <=> $a['matched_report']->created_at;
            if ($createdCmp !== 0) {
                return $createdCmp;
            }

            return $b['matched_report']->id <=> $a['matched_report']->id;
        })->values();
    }

    public function notifySameAreaMatches(Report $report): void
    {
        if ($report->status !== Report::ACTIVE) {
            return;
        }

        $report->loadMissing(['owner', 'category', 'area']);
        $oppositeKind = $report->kind === Report::LOST ? Report::FOUND : Report::LOST;

        $candidates = Report::query()
            ->where('status', Report::ACTIVE)
            ->where('user_id', '!=', $report->user_id)
            ->where('kind', $oppositeKind)
            ->where('category_id', $report->category_id)
            ->where('area_id', $report->area_id)
            ->with(['owner', 'category', 'area'])
            ->get();

        foreach ($candidates as $candidate) {
            $daysDiff = $this->matchingDaysDiff($report, $candidate);
            if ($daysDiff === null) {
                continue;
            }

            $lost = $report->kind === Report::LOST ? $report : $candidate;
            $found = $report->kind === Report::FOUND ? $report : $candidate;

            $this->notifyOnce($report->owner, $report, $candidate, $lost, $found, $daysDiff);
            $this->notifyOnce($candidate->owner, $candidate, $report, $lost, $found, $daysDiff);
        }
    }

    private function matchingDaysDiff(Report $first, Report $second): ?int
    {
        if ($first->kind === $second->kind || $first->category_id !== $second->category_id) {
            return null;
        }

        $lost = $first->kind === Report::LOST ? $first : $second;
        $found = $first->kind === Report::FOUND ? $first : $second;

        $daysDiff = (int) $lost->occurred_on->diffInDays($found->occurred_on, false);

        return ($daysDiff >= 0 && $daysDiff <= 7) ? $daysDiff : null;
    }

    private function notifyOnce(
        User $recipient,
        Report $userReport,
        Report $matchedReport,
        Report $lost,
        Report $found,
        int $daysDiff,
    ): void {
        $inserted = DB::table('notified_suggestions')->insertOrIgnore([
            'user_id' => $recipient->id,
            'lost_report_id' => $lost->id,
            'found_report_id' => $found->id,
            'created_at' => now(),
        ]);

        if ($inserted > 0) {
            $recipient->notify(new SuggestionMatchFound($userReport, $matchedReport, $daysDiff));
        }
    }
}
