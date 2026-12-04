<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Complaint;
use App\Models\Report;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ModerationController extends Controller
{
    public function store(Request $request, Report $report): RedirectResponse
    {
        $data = $request->validate([
            'comment_id' => ['nullable', 'integer'],
            'reason' => ['required', 'string', 'min:10', 'max:300'],
        ]);

        DB::transaction(function () use ($request, $report, $data): void {
            $report = Report::lockForUpdate()->findOrFail($report->id);
            abort_unless($report->isVisible(), 404);
            $comment = isset($data['comment_id'])
                ? Comment::where('report_id', $report->id)->whereNull('hidden_at')
                    ->where(fn ($query) => $query->whereNull('parent_id')->orWhereHas('parent', fn ($parent) => $parent->whereNull('hidden_at')))
                    ->findOrFail($data['comment_id'])
                : null;

            $target = ['report_id' => $report->id, 'comment_id' => $comment?->id, 'reporter_id' => $request->user()->id];
            if (! Complaint::where($target)->whereNull('hidden_at')->exists()) {
                Complaint::create($target + ['reason' => $data['reason']]);
            }
        }, 3);

        return back()->with('notice', 'Aduan dikirim ke moderator.');
    }

    public function index(): View
    {
        return view('admin.moderation.index', [
            'complaints' => Complaint::with(['report', 'comment', 'reporter'])->orderByRaw('CASE WHEN hidden_at IS NULL THEN 0 ELSE 1 END')
                ->latest('id')->paginate(18),
        ]);
    }

    public function show(Complaint $complaint): View
    {
        return view('admin.moderation.show', [
            'complaint' => $complaint->load(['report', 'comment.author', 'reporter', 'moderatorWhoHid', 'moderatorWhoRestored']),
        ]);
    }

    public function update(Request $request, Complaint $complaint): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['hide', 'restore'])],
            'reason' => ['required', 'string', 'min:10', 'max:300'],
        ]);

        DB::transaction(function () use ($request, $complaint, $data): void {
            $report = Report::lockForUpdate()->findOrFail($complaint->report_id);
            $complaint = Complaint::lockForUpdate()->findOrFail($complaint->id);
            $target = $complaint->comment_id ? Comment::lockForUpdate()->findOrFail($complaint->comment_id) : $report;
            $hide = $data['action'] === 'hide';

            abort_unless($hide
                ? $complaint->hidden_at === null && $target->hidden_at === null
                : $complaint->hidden_at !== null && $complaint->restored_at === null && $target->hidden_at !== null, 409);

            $target->forceFill(['hidden_at' => $hide ? now() : null])->save();
            $complaint->forceFill($hide
                ? ['hidden_at' => now(), 'hidden_by' => $request->user()->id, 'hide_reason' => $data['reason']]
                : ['restored_at' => now(), 'restored_by' => $request->user()->id, 'restore_reason' => $data['reason']])->save();

        }, 3);

        return to_route('admin.moderation.show', $complaint)->with('notice', 'Keputusan moderasi disimpan.');
    }
}
