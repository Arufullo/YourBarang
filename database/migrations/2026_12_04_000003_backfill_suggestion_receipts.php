<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('report_match_notifications')) {
            return;
        }

        DB::table('report_match_notifications as pairs')
            ->join('reports as lost', 'lost.id', '=', 'pairs.lost_report_id')
            ->join('reports as found', 'found.id', '=', 'pairs.found_report_id')
            ->select('pairs.lost_report_id', 'pairs.found_report_id', 'lost.user_id as lost_owner', 'found.user_id as found_owner')
            ->orderBy('pairs.lost_report_id')
            ->orderBy('pairs.found_report_id')
            ->chunk(200, function ($pairs): void {
                $receipts = [];
                foreach ($pairs as $pair) {
                    foreach (array_unique([$pair->lost_owner, $pair->found_owner]) as $ownerId) {
                        $receipts[] = [
                            'user_id' => $ownerId,
                            'lost_report_id' => $pair->lost_report_id,
                            'found_report_id' => $pair->found_report_id,
                            'created_at' => now(),
                        ];
                    }
                }

                DB::table('notified_suggestions')->insertOrIgnore($receipts);
            });
    }

    public function down(): void
    {
        // The receipts also prevent duplicate notifications after a rollback.
    }
};
