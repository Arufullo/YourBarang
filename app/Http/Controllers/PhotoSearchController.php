<?php

namespace App\Http\Controllers;

use App\Services\EmbeddingModels;
use App\Services\PhotoSearch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Throwable;

class PhotoSearchController extends Controller
{
    public function store(Request $request, EmbeddingModels $models, PhotoSearch $search): RedirectResponse
    {
        $back = to_route('reports.index', $this->filters($request));
        $message = 'Pilih hingga tiga foto JPG, PNG, atau WebP, maksimal 5 MB per foto.';
        $photoRules = ['image', 'mimetypes:image/jpeg,image/png,image/webp', 'max:5120'];
        $validator = Validator::make($request->all(), [
            'search_photo' => ['required', ...$photoRules],
            'extra_photos' => ['sometimes', 'array:detail,angle'],
            'extra_photos.*' => ['nullable', ...$photoRules],
        ]);

        if ($validator->fails()) {
            return $back->withErrors(['search_photo' => $message], 'photoSearch');
        }

        $extraPhotos = array_filter($request->file('extra_photos', []) ?? []);
        $files = [$request->file('search_photo'), ...array_values($extraPhotos)];
        $paths = array_map(static fn (UploadedFile $file) => $file->getPathname(), $files);
        try {
            if (! $models->photoAvailable()) {
                return $back->withErrors(['search_photo' => 'Pencarian foto belum tersedia. Gunakan pencarian teks sementara ini.'], 'photoSearch');
            }

            if (count($paths) === 1) {
                $photo = $models->photo($paths[0], preview: true);
                $search->start($request, [$photo['vector']], $photo['preview']);
            } else {
                $photos = $models->searchPhotos($paths);
                $search->start($request, array_column($photos, 'vector'), $photos[0]['preview']);
            }
        } catch (Throwable $exception) {
            report($exception);

            return $back->withErrors(['search_photo' => 'Foto tidak bisa diproses. Coba gambar lain atau ulangi sebentar lagi.'], 'photoSearch');
        } finally {
            foreach ($paths as $path) {
                if (is_uploaded_file($path)) {
                    unlink($path);
                }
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
