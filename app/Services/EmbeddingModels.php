<?php

namespace App\Services;

use Illuminate\Support\Facades\Process;
use RuntimeException;

class EmbeddingModels
{
    public const PHOTO_VERSION = 'dinov2-small-int8-cls-v1';

    public const TEXT_VERSION = 'multilingual-e5-small-int8-mean-v1';

    public function photoAvailable(): bool
    {
        return is_readable($this->modelPath('dinov2-small.onnx'));
    }

    public function textAvailable(): bool
    {
        return is_readable($this->modelPath('multilingual-e5-small.onnx'))
            && is_readable($this->modelPath('multilingual-e5-tokenizer.json'));
    }

    public function photo(string $path, bool $preview = false): array
    {
        return $this->validatedEmbedding($this->infer('photo', ['path' => $path, 'preview' => $preview]), $preview);
    }

    public function searchPhotos(array $paths): array
    {
        $results = $this->infer('photos', ['paths' => $paths]);
        if (! array_is_list($results) || count($results) !== count($paths)) {
            throw new RuntimeException('The photo model did not return all requested embeddings.');
        }

        return array_map(
            fn (array $result, int $index) => $this->validatedEmbedding($result, $index === 0),
            $results,
            array_keys($results),
        );
    }

    public function text(string $title, string $description): array
    {
        return $this->validatedEmbedding($this->infer('text', ['text' => $title."\n".$description]))['vector'];
    }

    public static function cosine(array $a, array $b): float
    {
        if (count($a) !== count($b)) {
            return 0.0;
        }

        $dot = 0.0;
        $left = 0.0;
        $right = 0.0;
        foreach ($a as $i => $value) {
            $dot += $value * $b[$i];
            $left += $value * $value;
            $right += $b[$i] * $b[$i];
        }

        return $left > 0 && $right > 0 ? max(-1.0, min(1.0, $dot / sqrt($left * $right))) : 0.0;
    }

    private function infer(string $mode, array $input): array
    {
        $result = Process::timeout(15)->input(json_encode($input, JSON_THROW_ON_ERROR))->run([
            config('yourbarang.model_python'),
            base_path('scripts/matching/embed.py'),
            $mode,
            config('yourbarang.model_directory'),
        ]);

        if ($result->failed()) {
            throw new RuntimeException('The matching model failed to run.');
        }

        return json_decode($result->output(), true, flags: JSON_THROW_ON_ERROR);
    }

    private function validatedEmbedding(array $data, bool $preview = false): array
    {
        $vector = $data['vector'] ?? null;
        if (! is_array($vector) || ! array_is_list($vector) || count($vector) !== 384
            || array_filter($vector, fn ($value) => ! is_numeric($value) || ! is_finite((float) $value))) {
            throw new RuntimeException('The matching model returned an invalid embedding.');
        }
        if ($preview && ! preg_match('~^[a-zA-Z0-9+/]+={0,2}$~D', $data['preview'] ?? '')) {
            throw new RuntimeException('The photo model did not return a preview.');
        }

        return $data;
    }

    private function modelPath(string $file): string
    {
        return rtrim(config('yourbarang.model_directory'), '/\\').DIRECTORY_SEPARATOR.$file;
    }
}
