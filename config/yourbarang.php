<?php

return [
    'archive_after_days' => (int) env('YOURBARANG_ARCHIVE_AFTER_DAYS', 0),
    'model_python' => env('YOURBARANG_MODEL_PYTHON', 'python'),
    'model_directory' => env('YOURBARANG_MODEL_DIRECTORY', storage_path('app/private/matching-models')),
    'photo_threshold' => (float) env('YOURBARANG_PHOTO_THRESHOLD', 0.58),
    'multi_photo_threshold' => (float) env('YOURBARANG_MULTI_PHOTO_THRESHOLD', 0.71),
    'match_weights' => ['photo' => 0.45, 'text' => 0.35, 'incident' => 0.20],
];
