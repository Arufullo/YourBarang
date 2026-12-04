<?php

namespace App\Http\Controllers;

use App\Models\Claim;
use App\Models\Message;
use App\Models\Report;
use App\Models\User;
use App\Notifications\MessageReceived;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MessageController extends Controller
{
    public function show(Request $request, Report $report, ?User $peer = null): View|Response
    {
        abort_unless($report->isVisible(), 404);
        $peer ??= $report->owner;
        $conversation = $this->reportConversation($report, $request->user()->id, $peer->id);

        return $this->renderConversation($request, $peer, $conversation, $report);
    }

    public function direct(Request $request, User $peer): View|Response
    {
        $user = $request->user();
        $conversation = Message::between($user->id, $peer->id)->whereNull('report_id')->whereNull('claim_id');
        abort_unless($user->id !== $peer->id && $conversation->exists(), 404);

        return $this->renderConversation($request, $peer, $conversation);
    }

    public function open(Request $request, Message $message): RedirectResponse
    {
        $user = $request->user();
        abort_unless(in_array($user->id, [$message->sender_id, $message->recipient_id], true), 404);
        $peer = $user->id === $message->sender_id ? $message->recipient_id : $message->sender_id;

        return match (true) {
            $message->claim_id !== null => redirect(route('claims.show', $message->claim_id).'#percakapan'),
            $message->report_id !== null => to_route('reports.messages', [$message->report_id, $peer]),
            default => to_route('messages.direct', $peer),
        };
    }

    private function renderConversation(Request $request, User $peer, Builder $conversation, ?Report $report = null): View|Response
    {
        $messages = $conversation->with('sender')->latest('id')->paginate(20)->fragment('percakapan');

        if ($request->header('X-Chat-Timeline') === '1') {
            return response()->view('messages.timeline', compact('messages'), headers: ['Cache-Control' => 'private, no-store']);
        }

        return view('reports.messages', [
            'report' => $report,
            'peer' => $peer,
            'messages' => $messages,
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'recipient_id' => ['required', 'integer', 'exists:users,id', Rule::notIn([$user->id])],
            'body' => ['required', 'string', 'min:1', 'max:1000'],
            'report_id' => ['nullable', 'integer', 'exists:reports,id'],
            'claim_id' => ['nullable', 'integer', 'exists:claims,id'],
        ]);

        DB::transaction(function () use ($user, $data): void {
            $peer = User::findOrFail($data['recipient_id']);
            if (isset($data['claim_id'])) {
                $claim = Claim::with('foundReport')->findOrFail($data['claim_id']);
                Gate::authorize('view-claim', $claim);
                $expected = $claim->finderIs($user) ? $claim->claimant_id : $claim->foundReport->user_id;
                abort_unless($peer->id === $expected && (! isset($data['report_id'])
                    || (int) $data['report_id'] === $claim->found_report_id), 404);
            } elseif (isset($data['report_id'])) {
                $report = Report::lockForUpdate()->findOrFail($data['report_id']);
                $this->reportConversation($report, $user->id, $peer->id);
            }

            $message = Message::create([
                'sender_id' => $user->id,
                'recipient_id' => $peer->id,
                'report_id' => isset($data['claim_id']) ? null : ($data['report_id'] ?? null),
                'claim_id' => $data['claim_id'] ?? null,
                'body' => $data['body'],
            ]);

            $peer->notify(new MessageReceived($message, $user->name));
        }, 3);

        return $request->expectsJson() ? response()->json(['message' => 'Pesan terkirim.'], 201) : back()->with('notice', 'Pesan terkirim.');
    }

    public function markRead(Request $request, Message $message): RedirectResponse|Response
    {
        abort_unless($message->recipient_id === $request->user()->id, 404);
        $message->markAsRead();

        return $request->expectsJson() ? response()->noContent() : back();
    }

    private function reportConversation(Report $report, int $user, int $peer): Builder
    {
        abort_unless($report->isVisible() && $user !== $peer && in_array($report->user_id, [$user, $peer], true), 404);
        $conversation = Message::between($user, $peer)->where('report_id', $report->id)->whereNull('claim_id');
        abort_if($user === $report->user_id && ! $conversation->exists() && ! $report->hasFoundNoticeFrom($peer), 404);

        return $conversation;
    }
}
