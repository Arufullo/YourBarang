<?php

namespace App\Services;

use App\Models\Report;
use App\Models\ReportEmbedding;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ReportEmbeddings
{
    public function __construct(private EmbeddingModels $models) {}

    public function refresh(Report $report): void
    {
        if (! $report->isVisible()) {
            return;
        }

        $cached = $report->embedding;
        $updates = [];
        $failure = null;
        $disk = Storage::disk('local');
        $photoCurrent = $cached?->photo_model === EmbeddingModels::PHOTO_VERSION
            && $cached->photo_source === $report->photo && $cached->photo_vector;

        if (! $photoCurrent && $report->photo && $this->models->photoAvailable() && $disk->exists($report->photo)) {
            try {
                $updates['photo_vector'] = $this->models->photo($disk->path($report->photo))['vector'];
                $updates['photo_source'] = $report->photo;
                $updates['photo_model'] = EmbeddingModels::PHOTO_VERSION;
            } catch (Throwable $exception) {
                $failure = $exception;
            }
        }

        $textSource = self::textSource($report);
        $textCurrent = $cached?->text_model === EmbeddingModels::TEXT_VERSION
            && $cached->text_source === $textSource && $cached->text_vector;
        if (! $textCurrent && $this->models->textAvailable()) {
            try {
                $updates['text_vector'] = $this->models->text($report->title, $report->description);
                $updates['text_source'] = $textSource;
                $updates['text_model'] = EmbeddingModels::TEXT_VERSION;
            } catch (Throwable $exception) {
                $failure ??= $exception;
            }
        }

        if ($updates !== []) {
            DB::transaction(function () use ($report, $updates, $textSource): void {
                $current = Report::lockForUpdate()->find($report->id);
                if ($current?->isVisible() && $current->photo === $report->photo && self::textSource($current) === $textSource) {
                    ReportEmbedding::updateOrCreate(['report_id' => $report->id], $updates);
                }
            }, 3);
        }

        if ($failure) {
            throw $failure;
        }
    }

    public static function textSource(Report $report): string
    {
        return hash('sha256', $report->title."\n".$report->description);
    }

    public static function photoVector(Report $report): ?array
    {
        $embedding = $report->embedding;

        return $report->photo && $embedding?->photo_source === $report->photo
            && $embedding->photo_model === EmbeddingModels::PHOTO_VERSION ? $embedding->photo_vector : null;
    }

    public static function textVector(Report $report): ?array
    {
        $embedding = $report->embedding;

        return $embedding?->text_source === self::textSource($report)
            && $embedding->text_model === EmbeddingModels::TEXT_VERSION ? $embedding->text_vector : null;
    }
}
