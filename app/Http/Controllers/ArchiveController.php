<?php

namespace App\Http\Controllers;

use App\Models\Claim;
use App\Models\Report;
use App\Notifications\ClaimUpdate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ArchiveController extends Controller
{
    public function index(): View
    {
        return view('reports.admin', [
            'reports' => Report::where('status', Report::COMPLETED)->latest('status_updated_at')->latest('id')->paginate(18),
            'stats' => [
                'active_reports' => Report::where('status', Report::ACTIVE)->count(),
                'completed_reports' => Report::where('status', Report::COMPLETED)->count(),
                'claims' => Claim::count(),
                'complaints' => DB::table('complaints')->count(),
            ],
        ]);
    }

    public function pendingCompletions(): View
    {
        return view('admin.completions', [
            'reports' => Report::with(['owner', 'completionRequester', 'area', 'category'])
                ->whereIn('status', Report::OPEN)
                ->whereNotNull('completion_requested_at')
                ->latest('completion_requested_at')
                ->paginate(18),
        ]);
    }

    public function approveCompletion(Request $request, Report $report): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:300'],
        ]);

        DB::transaction(function () use ($request, $report, $data): void {
            $current = Report::lockForUpdate()->findOrFail($report->id);
            abort_unless(in_array($current->status, Report::OPEN, true), 409, 'Laporan ini sudah selesai atau diarsipkan.');

            $reason = $data['note'] ?: 'Diverifikasi selesai oleh admin.';
            $current->changeStatus(Report::COMPLETED, $request->user()->id, $reason);

            $approvedClaims = Claim::where(fn ($q) => $q->where('found_report_id', $current->id)->orWhere('lost_report_id', $current->id))
                ->where('status', Claim::APPROVED)
                ->get();

            foreach ($approvedClaims as $claim) {
                $pairedIds = array_filter([$claim->found_report_id, $claim->lost_report_id]);
                $pairedReports = Report::whereKey($pairedIds)->where('id', '!=', $current->id)->lockForUpdate()->get();
                foreach ($pairedReports as $paired) {
                    if (in_array($paired->status, Report::OPEN, true)) {
                        $paired->changeStatus(Report::COMPLETED, $request->user()->id, $reason);
                    }
                }
            }
        }, 3);

        return to_route('admin.completions.index')->with('notice', 'Laporan diverifikasi dan dimasukkan ke Barang Ketemu.');
    }

    public function update(Request $request, Report $report): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:10', 'max:300']]);

        DB::transaction(function () use ($request, $report, $data): void {
            $report = Report::lockForUpdate()->findOrFail($report->id);
            abort_unless($request->user()->isAdmin() || $report->user_id === $request->user()->id, 403);
            abort_unless(in_array($report->status, [Report::ACTIVE, Report::COMPLETED], true)
                && ! $report->hasRunningClaims(), 409, 'Laporan dengan klaim berjalan atau status ini tidak dapat diarsipkan.');
            $report->changeStatus(Report::ARCHIVED, $request->user()->id, $data['reason']);
        }, 3);

        return to_route($request->routeIs('admin.reports.archive') ? 'admin.reports.index' : 'dashboard')
            ->with('notice', 'Laporan diarsipkan.');
    }
}
