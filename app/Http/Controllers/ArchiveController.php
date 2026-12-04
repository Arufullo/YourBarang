<?php

namespace App\Http\Controllers;

use App\Models\Claim;
use App\Models\Report;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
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
                'complaints' => Schema::hasTable('complaints') ? DB::table('complaints')->count() : 0,
            ],
        ]);
    }

    public function update(Request $request, Report $report): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:10', 'max:300']]);

        DB::transaction(function () use ($request, $report, $data): void {
            $report = Report::lockForUpdate()->findOrFail($report->id);
            abort_unless($report->status === Report::COMPLETED, 409, 'Hanya laporan selesai yang dapat diarsipkan di sini.');
            $report->changeStatus(Report::ARCHIVED, $request->user()->id, $data['reason']);
        }, 3);

        return to_route('admin.reports.index')->with('notice', 'Laporan diarsipkan.');
    }
}
