<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class ReportMatchFound extends Notification
{
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Saran laporan baru',
            'message' => 'Ada laporan di area yang sama. Buka Saran untuk memeriksa laporannya.',
        ];
    }
}
