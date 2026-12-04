<?php

namespace App\Notifications;

use App\Models\Message;
use App\Models\User;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class MessageReceived extends Notification
{
    public function __construct(
        public Message $message,
        public string $senderName,
    ) {}

    public function via(User $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(User $notifiable): array
    {
        return [
            'kind' => 'message',
            'message_id' => $this->message->id,
            'sender_id' => $this->message->sender_id,
            'report_id' => $this->message->report_id,
            'claim_id' => $this->message->claim_id,
            'title' => 'Pesan baru dari '.$this->senderName,
            'message' => Str::limit($this->message->body, 120),
            'url' => route('messages.open', $this->message),
        ];
    }
}
