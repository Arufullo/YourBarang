<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reports', function (Blueprint $table): void {
            $table->index(['status', 'kind', 'category_id', 'occurred_on'], 'reports_matching_lookup');
        });

        Schema::create('report_match_notifications', function (Blueprint $table): void {
            $table->foreignId('lost_report_id')->constrained('reports')->cascadeOnDelete();
            $table->foreignId('found_report_id')->constrained('reports')->cascadeOnDelete();
            $table->primary(['lost_report_id', 'found_report_id'], 'report_match_notification_pk');
        });

        Schema::create('report_embeddings', function (Blueprint $table): void {
            $table->foreignId('report_id')->primary()->constrained('reports')->cascadeOnDelete();
            $table->string('photo_source')->nullable();
            $table->string('photo_model')->nullable();
            $table->json('photo_vector')->nullable();
            $table->string('text_source', 64)->nullable();
            $table->string('text_model')->nullable();
            $table->json('text_vector')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_embeddings');
        Schema::dropIfExists('report_match_notifications');
        Schema::table('reports', fn (Blueprint $table) => $table->dropIndex('reports_matching_lookup'));
    }
};
