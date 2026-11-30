<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Notification;

class ClaimUpdate extends Notification
{
    public function __construct(
        public int $claimId,
        public string $title,
        public string $message,
    ) {}

    public function via(User $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(User $notifiable): array
    {
        return ['claim_id' => $this->claimId, 'title' => $this->title, 'message' => $this->message];
    }
}
