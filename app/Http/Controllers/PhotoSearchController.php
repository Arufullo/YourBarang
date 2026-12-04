<?php

namespace App\Http\Controllers;

use App\Services\EmbeddingModels;
use App\Services\PhotoSearch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Throwable;

class PhotoSearchController extends Controller
{
    public function store(Request $request, EmbeddingModels $models, PhotoSearch $search): RedirectResponse
    {
        $back = to_route('reports.index', $this->filters($request));
        $message = 'Pilih JPG, PNG, atau WebP maksimal 5 MB.';
        $validator = Validator::make($request->all(), [
            'search_photo' => ['required', 'image', 'mimetypes:image/jpeg,image/png,image/webp', 'max:5120'],
        ]);

        if ($validator->fails()) {
            return $back->withErrors(['search_photo' => $message], 'photoSearch');
        }

        $path = $request->file('search_photo')->getPathname();
        try {
            if (! $models->photoAvailable()) {
                return $back->withErrors(['search_photo' => 'Pencarian foto belum tersedia. Gunakan pencarian teks sementara ini.'], 'photoSearch');
            }

            $search->start($request, $models->photo($path, preview: true));
        } catch (Throwable $exception) {
            report($exception);

            return $back->withErrors(['search_photo' => 'Foto tidak bisa diproses. Coba gambar lain atau ulangi sebentar lagi.'], 'photoSearch');
        } finally {
            if (is_uploaded_file($path)) {
                unlink($path);
            }
        }

        return $back;
    }

    public function destroy(Request $request, PhotoSearch $search): RedirectResponse
    {
        $search->clear($request);

        return to_route('reports.index', $this->filters($request));
    }

    private function filters(Request $request): array
    {
        $rules = ReportController::filterRules();
        $validator = Validator::make($request->query(), $rules);

        return array_intersect_key($validator->valid(), $rules);
    }
}
