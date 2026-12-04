<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reports', function (Blueprint $table): void {
            $table->timestamp('completion_requested_at')->nullable()->after('hidden_at');
            $table->foreignId('completion_requested_by')->nullable()->after('completion_requested_at')->constrained('users')->nullOnDelete();
            $table->string('completion_note', 300)->nullable()->after('completion_requested_by');
        });

        Schema::table('claims', function (Blueprint $table): void {
            $table->string('dispute_reason', 300)->nullable()->after('reason');
            $table->foreignId('disputed_by')->nullable()->after('dispute_reason')->constrained('users')->nullOnDelete();
            $table->timestamp('disputed_at')->nullable()->after('disputed_by');
            $table->foreignId('reviewed_by')->nullable()->after('disputed_at')->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable()->after('reviewed_by');
        });
    }

    public function down(): void
    {
        Schema::table('claims', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropConstrainedForeignId('disputed_by');
            $table->dropColumn(['dispute_reason', 'disputed_at', 'reviewed_at']);
        });

        Schema::table('reports', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('completion_requested_by');
            $table->dropColumn(['completion_requested_at', 'completion_note']);
        });
    }
};
