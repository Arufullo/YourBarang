<?php

namespace App\Observers;

use App\Models\Report;
use App\Services\ReportEmbeddings;
use App\Services\ReportMatches;
use Illuminate\Support\Facades\DB;
use Throwable;

class ReportMatchingObserver
{
    public function saved(Report $report): void
    {
        $matchChanged = $report->isVisible() && $report->status === Report::ACTIVE && ($report->wasRecentlyCreated
            || $report->wasChanged(['status', 'kind', 'category_id', 'area_id', 'occurred_on', 'hidden_at']));
        $embeddingChanged = $report->isVisible() && ($report->wasRecentlyCreated
            || $report->wasChanged(['photo', 'title', 'description', 'hidden_at'])
            || ($report->wasChanged('status') && ! in_array($report->getOriginal('status'), Report::PUBLIC, true)));

        if (! $matchChanged && ! $embeddingChanged) {
            return;
        }

        $id = $report->id;
        DB::afterCommit(static function () use ($id, $matchChanged, $embeddingChanged): void {
            try {
                $current = Report::with('embedding')->find($id);
                if ($current && $matchChanged) {
                    app(ReportMatches::class)->notifyNewPairs($current);
                }
                if ($current && $embeddingChanged) {
                    app(ReportEmbeddings::class)->refresh($current);
                }
            } catch (Throwable $exception) {
                report($exception);
            }
        });
    }
}
