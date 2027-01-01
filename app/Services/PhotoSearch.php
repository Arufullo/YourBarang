<?php

namespace App\Services;

use App\Models\Report;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use RuntimeException;

class PhotoSearch
{
    private const SESSION_KEY = 'report_photo_search';

    public function start(Request $request, array $vectors, string $preview): void
    {
        $key = 'yourbarang:photo-search:'.Str::uuid();
        if (! Cache::put($key, [
            'vectors' => $vectors,
            'preview' => $preview,
            'model' => EmbeddingModels::PHOTO_VERSION,
        ], now()->addMinutes(15))) {
            throw new RuntimeException('The photo search could not be cached.');
        }

        $this->clear($request);
        $request->session()->put(self::SESSION_KEY, $key);
    }

    public function active(Request $request): ?array
    {
        $key = $request->session()->get(self::SESSION_KEY);
        if (! $key) {
            return null;
        }

        $photo = Cache::get($key);
        if (($photo['model'] ?? null) !== EmbeddingModels::PHOTO_VERSION) {
            $this->clear($request);
            $request->session()->flash('notice', 'Pencarian foto sudah berakhir. Unggah lagi untuk mencari lewat foto.');

            return null;
        }

        $photo['vectors'] ??= [$photo['vector']];

        return $photo;
    }

    public function clear(Request $request): void
    {
        $key = $request->session()->pull(self::SESSION_KEY);
        if ($key) {
            Cache::forget($key);
        }
    }

    public function results(Builder $query, array $vectors): LengthAwarePaginator
    {
        $page = LengthAwarePaginator::resolveCurrentPage();
        $perPage = 18;
        $multiple = count($vectors) > 1;
        $threshold = config($multiple ? 'yourbarang.multi_photo_threshold' : 'yourbarang.photo_threshold');
        $ranked = [];
        $candidates = (clone $query)->without('area')->with('embedding')
            ->whereNotNull('photo')->whereHas('embedding', static fn (Builder $embedding) => $embedding
                ->where('photo_model', EmbeddingModels::PHOTO_VERSION)
                ->whereColumn('photo_source', 'reports.photo'));

        foreach ($candidates->lazyById() as $report) {
            $indexedVector = $report->embedding->photo_vector ?? [];
            $scores = array_map(static fn (array $vector) => EmbeddingModels::cosine($vector, $indexedVector), $vectors);
            // A strong angle can lead, while corroboration from the other angles improves the rank.
            $score = $multiple ? 0.65 * max($scores) + 0.35 * (array_sum($scores) / count($scores)) : $scores[0];
            if ($score > $threshold) {
                $ranked[$report->id] = [$score, $report->created_at->getTimestamp(), $report->id];
            }
        }

        arsort($ranked);
        $ids = array_keys(array_slice($ranked, ($page - 1) * $perPage, $perPage, true));
        // Reapply the public query in case a report changed while it was being ranked.
        $reports = $ids ? $query->whereKey($ids)->get()->keyBy('id') : collect();
        $items = collect($ids)->map(fn ($id) => $reports->get($id))->filter()->values();

        return (new LengthAwarePaginator($items, count($ranked), $perPage, $page, [
            'path' => route('reports.index'),
        ]))->withQueryString();
    }
}
