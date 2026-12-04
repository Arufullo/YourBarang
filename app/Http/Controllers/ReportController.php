<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Models\Category;
use App\Models\Claim;
use App\Models\Message;
use App\Models\Report;
use App\Services\ReportSuggestionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $found = $request->routeIs('reports.found');
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'kind' => ['nullable', Rule::in([Report::LOST, Report::FOUND])],
            'category_id' => ['nullable', 'integer'],
            'area_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['nullable', Rule::in(Report::OPEN)],
        ]);

        $reports = Report::with('area')->whereIn('status', $found ? [Report::COMPLETED] : Report::OPEN);

        foreach (['kind', 'category_id', 'area_id', ...($found ? [] : ['status'])] as $field) {
            if (isset($filters[$field])) {
                $reports->where($field, $filters[$field]);
            }
        }

        if (isset($filters['q'])) {
            $search = '%'.$filters['q'].'%';
            $reports->where(fn ($query) => $query->whereLike('title', $search)
                ->orWhereLike('description', $search)
                ->orWhereHas('area', fn ($area) => $area->whereLike('name', $search)));
        }
        if (isset($filters['from'])) {
            $reports->where('occurred_on', '>=', $filters['from']);
        }
        if (isset($filters['to'])) {
            $reports->where('occurred_on', '<=', $filters['to']);
        }

        return view('reports.index', [
            ...$this->lookups(),
            'reports' => $reports->latest($found ? 'status_updated_at' : 'created_at')->latest('id')->paginate(18)->withQueryString(),
            'found' => $found,
            'filters' => $filters,
        ]);
    }

    public function show(Report $report): View
    {
        abort_unless($report->isVisible(), 404);

        return view('reports.show', ['report' => $report->load('owner', 'category', 'area')]);
    }

    public function photo(Report $report): StreamedResponse
    {
        abort_unless($report->isVisible() && $report->photo && Storage::disk('local')->exists($report->photo), 404);

        return Storage::disk('local')->response($report->photo, headers: [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function create(): View
    {
        return view('reports.create', $this->lookups());
    }

    public function store(Request $request): RedirectResponse
    {
        $today = now('Asia/Jakarta');
        $data = $request->validate([
            'kind' => ['required', Rule::in([Report::LOST, Report::FOUND])],
            'title' => ['required', 'string', 'min:5', 'max:60'],
            'description' => ['required', 'string', 'min:10', 'max:300'],
            'private_details' => ['nullable', 'string', 'max:300'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('active', true)],
            'area_id' => ['required', 'integer', Rule::exists('areas', 'id')->where('active', true)],
            'occurred_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.$today->toDateString()],
            'occurred_at' => ['nullable', 'date_format:H:i'],
            'photo' => ['nullable', 'image', 'mimetypes:image/jpeg,image/png,image/webp', 'max:5120'],
        ]);

        if ($data['occurred_on'] === $today->toDateString() && ($data['occurred_at'] ?? '') > $today->format('H:i')) {
            throw ValidationException::withMessages(['occurred_at' => 'Waktu kejadian tidak boleh di masa depan (WIB).']);
        }

        $user = $request->user();
        $data['photo'] = $request->file('photo')?->store('reports', 'local');
        abort_if($data['photo'] === false, 500, 'Foto gagal disimpan.');

        try {
            $report = DB::transaction(function () use ($user, $data): Report {
                $report = $user->reports()->make($data);
                $report->changeStatus(Report::ACTIVE, $user->id, 'Laporan diterbitkan.');

                return $report;
            });
        } catch (Throwable $exception) {
            if ($data['photo']) {
                Storage::disk('local')->delete($data['photo']);
            }

            throw $exception;
        }

        app(ReportSuggestionService::class)->notifySameAreaMatches($report);

        return to_route('reports.show', $report)->with('notice', 'Laporan diterbitkan.');
    }

    public function dashboard(Request $request, ReportSuggestionService $suggestionService): View
    {
        $user = $request->user();

        return view('dashboard', [
            'reports' => $user->reports()->with('history.actor')->latest('id')->paginate(10, pageName: 'laporan'),
            'claims' => Claim::with('foundReport', 'latestHandover')
                ->where(fn ($query) => $query->where('claimant_id', $user->id)->orWhereHas('foundReport', fn ($report) => $report->where('user_id', $user->id)))
                ->latest('id')->paginate(10, pageName: 'klaim'),
            'messages' => Message::with(['sender', 'recipient', 'report', 'claim.foundReport'])
                ->where(fn ($query) => $query->where('sender_id', $user->id)->orWhere('recipient_id', $user->id))
                ->latest('id')->paginate(10, pageName: 'pesan'),
            'unreadMessagesCount' => Message::where('recipient_id', $user->id)->whereNull('read_at')->count(),
            'suggestions' => $suggestionService->suggestionsForUser($user),
            'notifications' => $user->notifications()->paginate(10, pageName: 'notifikasi'),
            'unreadNotificationsCount' => $user->unreadNotifications()->count(),
        ]);
    }

    private function lookups(): array
    {
        return [
            'categories' => Category::where('active', true)->orderBy('name')->get(),
            'areas' => Area::where('active', true)->orderBy('name')->get(),
        ];
    }
}
