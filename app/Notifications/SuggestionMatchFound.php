<?php

namespace App\Notifications;

use App\Models\Report;
use App\Models\User;
use Illuminate\Notifications\Notification;

class SuggestionMatchFound extends Notification
{
    public function __construct(
        public Report $userReport,
        public Report $matchedReport,
        public int $daysDiff,
    ) {}

    public function via(User $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(User $notifiable): array
    {
        return [
            'kind' => 'suggestion',
            'report_id' => $this->userReport->id,
            'matched_report_id' => $this->matchedReport->id,
            'title' => 'Saran pasangan laporan di area sama',
            'message' => sprintf(
                '%s (%s) cocok dengan "%s" · Selisih %d hari.',
                $this->matchedReport->title,
                $this->matchedReport->kind,
                $this->userReport->title,
                $this->daysDiff
            ),
            'url' => route('reports.show', [
                'report' => $this->matchedReport,
                'asal' => 'saran',
                'laporan_asal' => $this->userReport->id,
            ]),
        ];
    }
}
