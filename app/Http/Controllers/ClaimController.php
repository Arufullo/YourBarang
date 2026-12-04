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

        return view('claims.create', [
            'report' => $report,
            'lostReports' => $request->user()->reports()->visible()->where('kind', Report::LOST)->where('status', Report::ACTIVE)->latest('id')->get(),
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
                abort_if(Claim::whereBelongsTo($report, 'foundReport')->where('claimant_id', $user->id)->where('status', Claim::PENDING)->exists(), 409, 'Anda sudah mengajukan klaim untuk barang ini.');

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
        $peer = $claim->finderIs($user) ? $claim->claimant : $claim->foundReport->owner;
        $messages = Message::between($user->id, $peer->id)->where('claim_id', $claim->id)
            ->with('sender')->latest('id')->paginate(20, pageName: 'pesan')->fragment('percakapan');

        if ($request->header('X-Chat-Timeline') === '1') {
            return response()->view('messages.timeline', compact('messages'), headers: ['Cache-Control' => 'private, no-store']);
        }

        return view('claims.show', [
            'claim' => $claim->load('lostReport', 'handovers'),
            'peer' => $peer,
            'messages' => $messages,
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

    private function ensureClaimable(Report $report, User $user): void
    {
        abort_unless($report->isVisible() && $report->kind === Report::FOUND && $report->status === Report::ACTIVE, 404);
        abort_if($report->user_id === $user->id, 403);
    }
}
