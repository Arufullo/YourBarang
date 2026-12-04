<?php

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$finder = App\Models\User::factory()->create();
$seeker = App\Models\User::factory()->create([
    'name' => 'Penguji YourBarang',
    'email' => 'seeker@example.test',
    'password' => 'local-browser-pass',
]);
App\Models\User::factory()->admin()->create([
    'name' => 'Admin Demo',
    'email' => 'admin@example.test',
    'password' => 'local-browser-pass',
]);

$today = now('Asia/Jakarta')->toDateString();
$yesterday = now('Asia/Jakarta')->subDay()->toDateString();

foreach ([
    ['Botol biru temuan', 'Botol biru dari logam dengan tutup hitam.', 2, 'item-02.jpg'],
    ['Dompet hitam temuan', 'Dompet kulit hitam ditemukan di kantin.', 1, 'item-01.jpg'],
] as [$title, $description, $categoryId, $file]) {
    $path = 'browser/'.$file;
    Illuminate\Support\Facades\Storage::disk('local')->put($path, file_get_contents(database_path('seeders/demo/'.$file)));
    App\Models\Report::factory()->for($finder, 'owner')->create([
        'kind' => App\Models\Report::FOUND,
        'area_id' => 2,
        'category_id' => $categoryId,
        'title' => $title,
        'description' => $description,
        'occurred_on' => $today,
        'photo' => $path,
    ]);
}

App\Models\Report::factory()->for($seeker, 'owner')->create([
    'kind' => App\Models\Report::LOST,
    'area_id' => 2,
    'category_id' => 2,
    'title' => 'Botol biru hilang',
    'description' => 'Botol minum biru dengan tutup hitam tertinggal di kantin.',
    'occurred_on' => $yesterday,
]);
