<?php

namespace App\Notifications;

use App\Models\Report;
use Illuminate\Notifications\Notification;

class ForumResponse extends Notification
{
    public function __construct(
        private Report $report,
        private string $message,
        private string $section = 'diskusi',
        private ?int $commentId = null,
    ) {}

    public function via(): array
    {
        return ['database'];
    }

    public function toDatabase(): array
    {
        return [
            'report_id' => $this->report->id,
            'title' => $this->report->title,
            'message' => $this->message,
            'url' => $this->commentId
                ? route('reports.show', ['report' => $this->report, 'komentar' => $this->commentId]).'#komentar-'.$this->commentId
                : route('reports.show', $this->report).'#'.$this->section,
        ];
    }
}
