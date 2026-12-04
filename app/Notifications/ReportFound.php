<?php

namespace App\Notifications;

use App\Models\Report;
use App\Models\User;
use Illuminate\Notifications\Notification;

class ReportFound extends Notification
{
    public function __construct(private Report $report, private User $finder) {}

    public function via(): array
    {
        return ['database'];
    }

    public function toDatabase(): array
    {
        return [
            'report_id' => $this->report->id,
            'finder_id' => $this->finder->id,
            'title' => $this->report->title,
            'message' => $this->finder->name.' memberi tahu bahwa ia menemukan barang Anda.',
        ];
    }
}
