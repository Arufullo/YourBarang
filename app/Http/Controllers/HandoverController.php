<?php

namespace App\Http\Controllers;

use App\Models\Claim;
use App\Models\Report;
use App\Notifications\ClaimUpdate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class HandoverController extends Controller
{
    public function store(Request $request, Claim $claim): RedirectResponse
    {
        Gate::authorize('view-claim', $claim);
        $data = $request->validate([
            'scheduled_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'location' => ['required', 'string', 'min:5', 'max:120'],
        ]);
        $scheduledAt = Carbon::createFromFormat('!Y-m-d\TH:i', $data['scheduled_at'], 'Asia/Jakarta')->utc();
        if ($scheduledAt->lt(now()->startOfMinute())) {
            throw ValidationException::withMessages(['scheduled_at' => 'Pilih jadwal sekarang atau setelahnya (WIB).']);
        }
        $user = $request->user();

        DB::transaction(function () use ($claim, $user, $data, $scheduledAt): void {
            $claim = $this->lockApprovedClaim($claim);
            $previous = $claim->latestHandover;
            if ($previous && ! $previous->cancelled_at) {
                $previous->cancelled_at = now();
                $previous->save();
            }

            $claim->handovers()->create([
                'proposer_id' => $user->id,
                'scheduled_at' => $scheduledAt,
                'location' => $data['location'],
            ]);
            $this->notifyParties($claim, $previous ? 'Jadwal pengambilan baru diusulkan.' : 'Jadwal pengambilan diusulkan.');
        }, 3);

        return to_route('claims.show', $claim);
    }

    public function update(Request $request, Claim $claim, int $handover): RedirectResponse
    {
        Gate::authorize('view-claim', $claim);
        $action = $request->validate(['action' => ['required', Rule::in(['accept', 'cancel', 'confirm'])]])['action'];
        $user = $request->user();

        DB::transaction(function () use ($claim, $handover, $action, $user): void {
            $claim = $this->lockApprovedClaim($claim);
            $schedule = $claim->latestHandover;
            abort_unless($schedule && $schedule->id === $handover && ! $schedule->cancelled_at, 409, 'Jadwal ini sudah diganti atau dibatalkan.');

            if ($action === 'cancel') {
                $schedule->cancelled_at = now();
                $schedule->save();
                $this->notifyParties($claim, 'Jadwal pengambilan dibatalkan.');

                return;
            }

            if ($action === 'accept') {
                abort_if($schedule->proposer_id === $user->id, 403);
                if (! $schedule->accepted_at) {
                    $schedule->accepted_at = now();
                    $schedule->save();
                    $this->notifyParties($claim, 'Jadwal pengambilan disepakati.');
                }

                return;
            }

            abort_unless($schedule->accepted_at, 409, 'Jadwal belum disepakati.');
            $field = $claim->finderIs($user) ? 'finder_confirmed_at' : 'claimant_confirmed_at';
            if ($schedule->$field) {
                return;
            }

            $schedule->$field = now();
            $schedule->save();

            if (! $schedule->isComplete()) {
                $reports = Report::whereKey(array_filter([$claim->found_report_id, $claim->lost_report_id]))
                    ->orderBy('id')->lockForUpdate()->get();
                foreach ($reports as $report) {
                    if (in_array($report->status, Report::OPEN, true) && ! $report->completion_requested_at) {
                        $report->completion_requested_at = now();
                        $report->completion_requested_by = $user->id;
                        $report->completion_note = 'Konfirmasi serah terima dari satu pihak.';
                        $report->save();
                    }
                }
                $this->notifyParties($claim, 'Satu pihak sudah mengonfirmasi serah terima.');

                return;
            }

            $reports = Report::whereKey(array_filter([$claim->found_report_id, $claim->lost_report_id]))
                ->orderBy('id')->lockForUpdate()->get();

            foreach ($reports as $report) {
                $report->changeStatus(Report::COMPLETED, $user->id, 'Kedua pihak mengonfirmasi serah terima pada jadwal yang sama.');
            }

            $competing = Claim::where('found_report_id', $claim->found_report_id)
                ->where('status', Claim::PENDING)->with('claimant')->lockForUpdate()->get();
            foreach ($competing as $other) {
                $other->status = Claim::REJECTED;
                $other->reason = 'Barang sudah diserahkan.';
                $other->save();
                $other->claimant->notify(new ClaimUpdate($other->id, $claim->foundReport->title, $other->reason));
            }
            $this->notifyParties($claim, 'Serah terima selesai. Laporan tampil di Barang Ketemu.');
        }, 3);

        return to_route('claims.show', $claim);
    }

    private function lockApprovedClaim(Claim $claim): Claim
    {
        $claim = Claim::lockForUpdate()->findOrFail($claim->id);
        abort_unless($claim->status === Claim::APPROVED && ! $claim->latestHandover?->isComplete(), 409, 'Pengambilan tidak dapat diubah.');

        return $claim;
    }

    private function notifyParties(Claim $claim, string $message): void
    {
        Notification::sendNow(
            [$claim->foundReport->owner, $claim->claimant],
            new ClaimUpdate($claim->id, $claim->foundReport->title, $message),
        );
    }
}
