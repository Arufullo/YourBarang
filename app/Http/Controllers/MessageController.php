<?php

namespace App\Http\Controllers;

use App\Models\Claim;
use App\Models\Message;
use App\Models\User;
use App\Notifications\MessageReceived;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MessageController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'recipient_id' => ['required', 'integer', 'exists:users,id', Rule::notIn([$user->id])],
            'body' => ['required', 'string', 'min:1', 'max:1000'],
            'report_id' => ['nullable', 'integer', 'exists:reports,id'],
            'claim_id' => ['nullable', 'integer', 'exists:claims,id'],
        ]);

        if (! empty($data['claim_id'])) {
            $claim = Claim::with('foundReport')->findOrFail($data['claim_id']);
            $participants = [$claim->claimant_id, $claim->foundReport->user_id];
            abort_unless(
                in_array($user->id, $participants, true) && in_array((int) $data['recipient_id'], $participants, true),
                403
            );
        }

        $message = Message::create([
            'sender_id' => $user->id,
            'recipient_id' => (int) $data['recipient_id'],
            'report_id' => $data['report_id'] ?? null,
            'claim_id' => $data['claim_id'] ?? null,
            'body' => $data['body'],
        ]);

        User::findOrFail($message->recipient_id)->notify(new MessageReceived($message, $user->name));

        return back()->with('notice', 'Pesan terkirim.');
    }

    public function markRead(Request $request, Message $message): RedirectResponse
    {
        abort_unless($message->recipient_id === $request->user()->id, 404);
        $message->markAsRead();

        return back();
    }
}
