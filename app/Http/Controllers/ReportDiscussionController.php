<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Report;
use App\Models\User;
use App\Notifications\ForumResponse;
use App\Notifications\ReportFound;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class ReportDiscussionController extends Controller
{
    public function notifyFound(Request $request, Report $report): RedirectResponse
    {
        $finder = $request->user();
        $sent = DB::transaction(function () use ($finder, $report): bool {
            $report = Report::lockForUpdate()->findOrFail($report->id);
            abort_unless($report->canBeReportedFoundBy($finder->id), 404);

            if ($report->hasFoundNoticeFrom($finder->id)) {
                return false;
            }

            $report->owner->notify(new ReportFound($report, $finder));

            return true;
        }, 3);

        return redirect(route('reports.show', $report).'#aksi-temuan')
            ->with('notice', $sent ? 'Notifikasi dikirim ke pemilik barang.' : 'Pemilik barang sudah menerima notifikasi Anda.');
    }

    public function comment(Request $request, Report $report): RedirectResponse
    {
        $input = $request->validate([
            'body' => ['required', 'string', 'max:1000'],
            'parent_id' => ['nullable', 'integer'],
        ]);

        $comment = DB::transaction(function () use ($request, $report, $input): Comment {
            $report = Report::lockForUpdate()->findOrFail($report->id);
            abort_unless($report->isVisible(), 404);

            $parent = isset($input['parent_id'])
                ? Comment::where('report_id', $report->id)->whereNull('parent_id')->whereNull('hidden_at')->findOrFail($input['parent_id'])
                : null;

            $comment = Comment::create([
                'report_id' => $report->id,
                'user_id' => $request->user()->id,
                'parent_id' => $parent?->id,
                'body' => $input['body'],
            ]);

            $recipients = User::whereKey(array_filter([$report->user_id, $parent?->user_id]))
                ->whereKeyNot($request->user()->id)->get();
            Notification::send($recipients, new ForumResponse($report, $parent ? 'Ada balasan baru di diskusi.' : 'Ada komentar baru di laporan.', commentId: $comment->id));

            return $comment;
        }, 3);

        return redirect(route('reports.show', ['report' => $report, 'komentar' => $comment->id]).'#komentar-'.$comment->id)
            ->with('notice', 'Tanggapan dikirim.');
    }

    public function link(Request $request, Report $report): RedirectResponse
    {
        $input = $request->validate(['own_report_id' => ['required', 'integer']]);

        DB::transaction(function () use ($request, $report, $input): void {
            $reports = Report::whereKey([$report->id, $input['own_report_id']])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $target = $reports->get($report->id);
            $own = $reports->get($input['own_report_id']);
            abort_unless($target?->isVisible() && $own?->isVisible() && $own->user_id === $request->user()->id, 404);
            abort_if($target->kind === $own->kind, 422, 'Pilih laporan dengan jenis yang berbeda.');

            $target->linkTo($own);
        }, 3);

        return redirect(route('reports.show', $report).'#tautan')->with('notice', 'Tautan laporan tersimpan.');
    }
}
