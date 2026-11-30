<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('user');
        });

        $lookups = [
            'categories' => ['Dompet & kartu', 'Botol minum', 'Kunci', 'Aksesori', 'Elektronik', 'Tas', 'Pakaian', 'Alat tulis', 'Lainnya'],
            'areas' => ['Perpustakaan', 'Kantin', 'Parkiran', 'Gedung A', 'Gedung B', 'Lapangan'],
        ];

        foreach ($lookups as $name => $entries) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique();
                $table->boolean('active')->default(true);
            });
            DB::table($name)->insert(array_map(fn (string $entry): array => ['name' => $entry], $entries));
        }

        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->foreignId('area_id')->constrained()->restrictOnDelete();
            $table->string('kind', 20);
            $table->string('title', 60);
            $table->text('description');
            $table->string('private_details', 300)->nullable();
            $table->date('occurred_on');
            $table->time('occurred_at')->nullable();
            $table->string('photo')->nullable();
            $table->string('status', 30);
            $table->timestamp('status_updated_at');
            $table->timestamps();
            $table->index(['status', 'status_updated_at']);
        });

        Schema::create('status_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 30);
            $table->string('reason', 300)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('status_events');
        Schema::dropIfExists('reports');
        Schema::dropIfExists('areas');
        Schema::dropIfExists('categories');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('role'));
    }
};
