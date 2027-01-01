<?php

namespace App\Http\Controllers;

use App\Models\Claim;
use App\Models\Message;
use App\Models\Report;
use App\Models\User;
use App\Notifications\ClaimUpdate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ClaimController extends Controller
{
    public function create(Request $request, Report $report): View
    {
        $this->ensureClaimable($report, $request->user());
        $lostReports = $request->user()->reports()->visible()->where('kind', Report::LOST)->where('status', Report::ACTIVE)->latest('id')->get();
        $requestedLostId = $request->integer('laporan_hilang');
        $selectedLostReportId = $lostReports->contains('id', $requestedLostId) ? $requestedLostId : null;

        return view('claims.create', [
            'report' => $report,
            'lostReports' => $lostReports,
            'selectedLostReportId' => $selectedLostReportId,
        ]);
    }

    public function store(Request $request, Report $report): RedirectResponse
    {
        $user = $request->user();
        $this->ensureClaimable($report, $user);
        $data = $request->validate([
            'evidence' => ['required', 'string', 'min:10', 'max:600'],
            'attachment' => ['nullable', 'image', 'mimetypes:image/jpeg,image/png,image/webp', 'max:5120'],
            'lost_report_id' => ['nullable', 'integer', Rule::exists('reports', 'id')->where('user_id', $user->id)->where('kind', Report::LOST)->where('status', Report::ACTIVE)->whereNull('hidden_at')],
        ]);
        $data['attachment'] = $request->file('attachment')?->store('claims', 'local');
        abort_if($data['attachment'] === false, 500, 'Lampiran gagal disimpan.');

        try {
            $claim = DB::transaction(function () use ($report, $user, $data): Claim {
                $reports = Report::whereKey(array_filter([$report->id, $data['lost_report_id'] ?? null]))
                    ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                $report = $reports->get($report->id);
                $this->ensureClaimable($report, $user);
                if (isset($data['lost_report_id'])) {
                    $lost = $reports->get($data['lost_report_id']);
                    abort_unless($lost?->isVisible() && $lost->status === Report::ACTIVE
                        && $lost->kind === Report::LOST && $lost->user_id === $user->id, 409);
                }
                abort_if(
                    Claim::whereBelongsTo($report, 'foundReport')
                        ->where('claimant_id', $user->id)
                        ->whereIn('status', [Claim::PENDING, Claim::UNDER_REVIEW, Claim::APPROVED])
                        ->exists(),
                    409,
                    'Anda sudah memiliki klaim yang masih berjalan untuk barang ini.'
                );

                $claim = new Claim($data + ['claimant_id' => $user->id]);
                $claim->foundReport()->associate($report);
                $claim->save();
                $report->owner->notify(new ClaimUpdate($claim->id, $report->title, 'Klaim baru menunggu pemeriksaan.'));

                return $claim;
            }, 3);
        } catch (Throwable $exception) {
            if ($data['attachment']) {
                Storage::disk('local')->delete($data['attachment']);
            }

            throw $exception;
        }

        return to_route('claims.show', $claim)->with('notice', 'Klaim dikirim ke penemu.');
    }

    public function show(Request $request, Claim $claim): View|Response
    {
        Gate::authorize('view-claim', $claim);

        $claim->load('foundReport.owner', 'claimant');
        $user = $request->user();
        $isAdminReviewer = $user->isAdmin() && ! $claim->finderIs($user) && $claim->claimant_id !== $user->id;
        $peer = $claim->finderIs($user) ? $claim->claimant : $claim->foundReport->owner;
        $messages = ($isAdminReviewer
            ? Message::between($claim->claimant_id, $claim->foundReport->user_id)
            : Message::between($user->id, $peer->id))
            ->where('claim_id', $claim->id)
            ->with('sender')->latest('id')->paginate(20, pageName: 'pesan')->fragment('percakapan');

        if ($request->header('X-Chat-Timeline') === '1') {
            return response()->view('messages.timeline', compact('messages'), headers: ['Cache-Control' => 'private, no-store']);
        }

        return view('claims.show', [
            'claim' => $claim->load('lostReport', 'handovers', 'disputer', 'reviewer'),
            'peer' => $peer,
            'messages' => $messages,
            'isAdminReviewer' => $isAdminReviewer,
        ]);
    }

    public function attachment(Claim $claim): StreamedResponse
    {
        Gate::authorize('view-claim', $claim);
        abort_unless($claim->attachment && Storage::disk('local')->exists($claim->attachment), 404);

        return Storage::disk('local')->response($claim->attachment, headers: [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function decide(Request $request, Claim $claim): RedirectResponse
    {
        Gate::authorize('view-claim', $claim);
        $user = $request->user();
        abort_unless($claim->finderIs($user), 403);
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'reject'])],
            'reason' => ['required_if:decision,reject', 'nullable', 'string', 'max:300'],
        ]);

        DB::transaction(function () use ($claim, $data, $user): void {
            $claim = Claim::lockForUpdate()->findOrFail($claim->id);
            abort_unless($claim->status === Claim::PENDING, 409, 'Klaim ini sudah diputuskan.');

            $approved = $data['decision'] === 'approve';
            if ($approved) {
                $reports = Report::whereKey(array_filter([$claim->found_report_id, $claim->lost_report_id]))
                    ->orderBy('id')->lockForUpdate()->get();
                abort_if($reports->contains(fn (Report $report): bool => $report->status !== Report::ACTIVE), 409, 'Laporan terkait sudah ditangani melalui klaim lain.');

                foreach ($reports as $report) {
                    $report->changeStatus(Report::PENDING, $user->id, 'Klaim disetujui oleh penemu.');
                }
            }

            $claim->status = $approved ? Claim::APPROVED : Claim::REJECTED;
            $claim->reason = $approved ? null : $data['reason'];
            $claim->save();
            $claim->claimant->notify(new ClaimUpdate($claim->id, $claim->foundReport->title, 'Klaim '.$claim->status.'.'));
        }, 3);

        return to_route('claims.show', $claim)->with('notice', 'Keputusan klaim disimpan.');
    }

    public function dispute(Request $request, Claim $claim): RedirectResponse
    {
        Gate::authorize('view-claim', $claim);
        $user = $request->user();
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:300'],
        ]);

        DB::transaction(function () use ($claim, $user, $data): void {
            $locked = Claim::with('foundReport.owner', 'claimant', 'latestHandover')->lockForUpdate()->findOrFail($claim->id);
            $isRejectedDispute = $locked->status === Claim::REJECTED
                && $locked->claimant_id === $user->id
                && in_array($locked->foundReport->status, Report::OPEN, true);
            $isApprovedDispute = $locked->status === Claim::APPROVED
                && ($locked->claimant_id === $user->id || $locked->finderIs($user))
                && ! $locked->latestHandover?->isComplete();

            abort_unless($isRejectedDispute || $isApprovedDispute, 409, 'Klaim ini tidak dapat disengketakan.');

            if ($locked->latestHandover && ! $locked->latestHandover->cancelled_at) {
                $locked->latestHandover->cancelled_at = now();
                $locked->latestHandover->save();
            }

            $locked->status = Claim::UNDER_REVIEW;
            $locked->dispute_reason = $data['reason'];
            $locked->disputed_by = $user->id;
            $locked->disputed_at = now();
            $locked->save();

            $otherParty = $locked->finderIs($user) ? $locked->claimant : $locked->foundReport->owner;
            $otherParty->notify(new ClaimUpdate($locked->id, $locked->foundReport->title, 'Klaim diajukan ke antrean peninjauan admin.'));
        }, 3);

        return to_route('claims.show', $claim)->with('notice', 'Sengketa dikirim ke antrean peninjauan admin.');
    }

    public function disputeIndex(): View
    {
        return view('admin.disputes', [
            'claims' => Claim::with(['foundReport.owner', 'lostReport', 'claimant', 'disputer'])
                ->where('status', Claim::UNDER_REVIEW)
                ->latest('disputed_at')
                ->paginate(18),
        ]);
    }

    public function resolveDispute(Request $request, Claim $claim): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        $user = $request->user();
        $data = $request->validate([
            'decision' => ['required', Rule::in(['return', 'reject'])],
            'reason' => ['required', 'string', 'min:10', 'max:300'],
        ]);

        DB::transaction(function () use ($claim, $user, $data): void {
            $locked = Claim::with('foundReport.owner', 'claimant')->lockForUpdate()->findOrFail($claim->id);
            abort_unless($locked->status === Claim::UNDER_REVIEW, 409, 'Klaim ini tidak sedang dalam peninjauan.');

            $hasOtherApprovedClaim = Claim::where('found_report_id', $locked->found_report_id)
                ->where('id', '!=', $locked->id)
                ->where('status', Claim::APPROVED)
                ->orderBy('id')
                ->lockForUpdate()
                ->exists();
            $isHoldingReport = ! $hasOtherApprovedClaim && $locked->reason === null;

            if ($isHoldingReport) {
                $reports = Report::whereKey(array_filter([$locked->found_report_id, $locked->lost_report_id]))
                    ->orderBy('id')->lockForUpdate()->get();
                foreach ($reports as $report) {
                    if ($report->status === Report::PENDING) {
                        $report->changeStatus(Report::ACTIVE, $user->id, 'Admin menyelesaikan sengketa klaim: '.$data['reason']);
                    }
                }
            }

            $locked->status = $data['decision'] === 'return' ? Claim::PENDING : Claim::REJECTED;
            $locked->reason = $data['reason'];
            $locked->reviewed_by = $user->id;
            $locked->reviewed_at = now();
            $locked->save();

            $message = $data['decision'] === 'return'
                ? 'Admin mengembalikan klaim ke pemeriksaan.'
                : 'Admin menolak klaim dalam peninjauan.';
            Notification::sendNow(
                [$locked->foundReport->owner, $locked->claimant],
                new ClaimUpdate($locked->id, $locked->foundReport->title, $message),
            );
        }, 3);

        return to_route('admin.disputes.index')->with('notice', 'Keputusan sengketa disimpan.');
    }

    private function ensureClaimable(Report $report, User $user): void
    {
        abort_unless($report->isVisible() && $report->kind === Report::FOUND && $report->status === Report::ACTIVE, 404);
        abort_if($report->user_id === $user->id, 403);
    }
}
