<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('found_report_id')->constrained('reports')->restrictOnDelete();
            $table->foreignId('lost_report_id')->nullable()->constrained('reports')->restrictOnDelete();
            $table->foreignId('claimant_id')->constrained('users')->restrictOnDelete();
            $table->text('evidence');
            $table->string('attachment')->nullable();
            $table->string('status', 30)->default('Menunggu Pemeriksaan');
            $table->string('reason', 300)->nullable();
            $table->timestamps();
            $table->index(['found_report_id', 'claimant_id', 'status']);
        });

        Schema::create('handovers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('claim_id')->constrained()->restrictOnDelete();
            $table->foreignId('proposer_id')->constrained('users')->restrictOnDelete();
            $table->dateTime('scheduled_at');
            $table->string('location', 120);
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('finder_confirmed_at')->nullable();
            $table->timestamp('claimant_confirmed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('handovers');
        Schema::dropIfExists('claims');
    }
};
