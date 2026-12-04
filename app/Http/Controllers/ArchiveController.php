<?php

namespace App\Http\Controllers;

use App\Models\Claim;
use App\Models\Report;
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
