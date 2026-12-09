<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Models\Category;
use App\Models\Claim;
use App\Models\Message;
use App\Models\Report;
use App\Services\PhotoSearch;
use App\Services\ReportMatches;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ReportController extends Controller
{
    public static function filterRules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'kind' => ['nullable', Rule::in([Report::LOST, Report::FOUND])],
            'category_id' => ['nullable', 'integer'],
            'area_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['nullable', Rule::in(Report::PUBLIC)],
        ];
    }

    public function index(Request $request, PhotoSearch $photoSearch): View
    {
        $dashboardMode = match (true) {
            $request->routeIs('reports.dashboard.lost') => 'lost',
            $request->routeIs('reports.dashboard.found') => 'found',
            $request->routeIs('reports.found') => 'ketemu',
            default => 'all',
        };

        if ($dashboardMode === 'ketemu') {
            Report::purgeExpiredCompleted();
        }

        $found = $dashboardMode === 'ketemu';
        $filters = $request->validate(self::filterRules());
        $photo = $found ? null : $photoSearch->active($request);
        $statuses = $found ? [Report::COMPLETED] : (isset($filters['status']) ? [$filters['status']] : Report::OPEN);
        $reports = Report::with('area')->visible()->whereIn('status', $statuses);

        if ($dashboardMode === 'lost') {
            $reports->where('kind', Report::LOST);
        } elseif ($dashboardMode === 'found') {
            $reports->where('kind', Report::FOUND);
        }

        foreach (['kind', 'category_id', 'area_id'] as $field) {
            if ($field === 'kind' && in_array($dashboardMode, ['lost', 'found'], true)) {
                continue;
            }
            if (isset($filters[$field])) {
                $reports->where($field, $filters[$field]);
            }
        }

        if (! $photo && isset($filters['q'])) {
            $search = '%'.$filters['q'].'%';
            $reports->where(fn ($query) => $query->whereLike('title', $search)
                ->orWhereLike('description', $search)
                ->orWhereHas('area', fn ($area) => $area->whereLike('name', $search)));
        }
        if (isset($filters['from'])) {
            $reports->where('occurred_on', '>=', $filters['from']);
        }
        if (isset($filters['to'])) {
            $reports->where('occurred_on', '<', Carbon::parse($filters['to'])->addDay()->toDateString());
        }

        try {
            $lookups = $this->lookups();
            $reports = $photo
                ? $photoSearch->results($reports, $photo['vectors'])
                : $reports->latest($found ? 'status_updated_at' : 'created_at')->latest('id')->paginate(18)->withQueryString();
            $loadFailed = false;
        } catch (QueryException $exception) {
            report($exception);
            $lookups = ['categories' => collect(), 'areas' => collect()];
            $reports = new LengthAwarePaginator([], 0, 18);
            $loadFailed = true;
        }

        return view('reports.index', [
            ...$lookups,
            'reports' => $reports,
            'found' => $found,
            'dashboardMode' => $dashboardMode,
            'filters' => $filters,
            'photo' => $photo,
            'loadFailed' => $loadFailed,
        ]);
    }

    public function show(Request $request, Report $report): View
    {
        $owner = $request->user()?->id === $report->user_id;
        abort_unless($report->isVisible() || $owner, 404);
        $canReportFound = $report->canBeReportedFoundBy($request->user()?->id);
        $discussion = $report->comments()->whereNull('hidden_at')->whereNull('parent_id');
        $discussionPage = null;
        if ($commentId = $request->integer('komentar')) {
            $comment = $report->comments()->whereNull('hidden_at')->find($commentId);
            $rootId = $comment?->parent_id ?? $comment?->id;
            if ($rootId && (clone $discussion)->whereKey($rootId)->exists()) {
                $discussionPage = 1 + intdiv((clone $discussion)->where('id', '<', $rootId)->count(), 15);
            }
        }
        $comments = $discussion->with('author')->oldest('id')
            ->paginate(15, pageName: 'diskusi', page: $discussionPage)->fragment('diskusi');
        $replies = $report->comments()->whereNull('hidden_at')->whereIn('parent_id', $comments->pluck('id'))
            ->with('author')->oldest('id')->get()->groupBy('parent_id');
        $column = $report->kind === Report::LOST ? 'lost_report_id' : 'found_report_id';
        $other = $report->kind === Report::LOST ? 'found_report_id' : 'lost_report_id';

        return view('reports.show', [
            'report' => $report->load('owner', 'category', 'area', ...($owner ? ['history.actor'] : [])),
            'backLink' => $this->detailBackLink($request, $report),
            'canReportFound' => $canReportFound,
            'foundNoticeSent' => $canReportFound && $request->user() && $report->hasFoundNoticeFrom($request->user()->id),
            'comments' => $comments,
            'replies' => $replies,
            'linkedReports' => Report::visible()->whereIn('id', DB::table('report_links')->where($column, $report->id)->select($other))->latest('id')->get(),
            'ownReports' => $request->user()?->reports()->visible()->where('kind', '!=', $report->kind)->latest('id')->get() ?? collect(),
            'canArchive' => ($owner || $request->user()?->isAdmin())
                && in_array($report->status, [Report::ACTIVE, Report::COMPLETED], true) && ! $report->hasRunningClaims(),
        ]);
    }

    public function photo(Report $report): StreamedResponse
    {
        abort_unless($report->isVisible() && $report->photo && Storage::disk('local')->exists($report->photo), 404);

        return Storage::disk('local')->response($report->photo, headers: [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function create(Request $request): View
    {
        $input = $request->validate(['laporan_hilang' => ['sometimes', 'required', 'integer', 'min:1']]);
        $lostReport = isset($input['laporan_hilang']) ? Report::findOrFail($input['laporan_hilang']) : null;
        abort_if($lostReport && ! $lostReport->canBeReportedFoundBy($request->user()->id), 404);

        return view('reports.create', [...$this->lookups(), 'lostReport' => $lostReport]);
    }

    public function store(Request $request): RedirectResponse
    {
        $link = $request->validate(['laporan_hilang' => ['sometimes', 'required', 'integer', 'min:1']]);
        $data = $this->reportData($request);
        $lostReportId = $link['laporan_hilang'] ?? null;
        if ($lostReportId !== null && $data['kind'] !== Report::FOUND) {
            throw ValidationException::withMessages(['kind' => 'Jenis laporan untuk barang yang ditemukan harus Temuan.']);
        }
        $user = $request->user();
        $data['photo'] = $request->file('photo')?->store('reports', 'local');
        abort_if($data['photo'] === false, 500, 'Foto gagal disimpan.');

        try {
            $report = DB::transaction(function () use ($user, $data, $lostReportId): Report {
                $lostReport = $lostReportId !== null ? Report::lockForUpdate()->findOrFail($lostReportId) : null;
                abort_if($lostReport && ! $lostReport->canBeReportedFoundBy($user->id), 409, 'Laporan Hilang ini sudah tidak dapat ditautkan.');

                $report = $user->reports()->make($data);
                $report->changeStatus(Report::ACTIVE, $user->id, 'Laporan diterbitkan.');
                $lostReport?->linkTo($report);

                return $report;
            });
        } catch (Throwable $exception) {
            if ($data['photo']) {
                Storage::disk('local')->delete($data['photo']);
            }

            throw $exception;
        }

        return to_route('reports.show', $report)
            ->with('notice', $lostReportId !== null ? 'Laporan Temuan diterbitkan dan ditautkan.' : 'Laporan diterbitkan.');
    }

    public function edit(Request $request, Report $report): View
    {
        $this->authorizeEdit($request, $report);

        return view('reports.create', [...$this->lookups($report), 'report' => $report]);
    }

    public function update(Request $request, Report $report): RedirectResponse
    {
        $this->authorizeEdit($request, $report);
        $data = $this->reportData($request, $report);
        $photo = $request->file('photo')?->store('reports', 'local');
        abort_if($photo === false, 500, 'Foto gagal disimpan.');
        unset($data['photo']);

        try {
            [$report, $oldPhoto] = DB::transaction(function () use ($request, $report, $data, $photo): array {
                $current = Report::lockForUpdate()->findOrFail($report->id);
                $this->authorizeEdit($request, $current);
                $old = $current->photo;
                $current->update($photo === null ? $data : [...$data, 'photo' => $photo]);

                return [$current, $old];
            }, 3);
        } catch (Throwable $exception) {
            if ($photo !== null) {
                Storage::disk('local')->delete($photo);
            }

            throw $exception;
        }

        if ($photo !== null && str_starts_with($oldPhoto ?? '', 'reports/') && ! Report::where('photo', $oldPhoto)->exists()) {
            Storage::disk('local')->delete($oldPhoto);
        }

        return to_route('reports.show', $report)->with('notice', 'Perubahan laporan disimpan.');
    }

    public function markComplete(Request $request, Report $report): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->id === $report->user_id, 403);
        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:300'],
            'paired_report_id' => ['nullable', 'integer', 'min:1'],
            'from_suggestion' => ['nullable', 'boolean'],
        ]);

        $autoCompleted = DB::transaction(function () use ($report, $user, $data): bool {
            $current = Report::lockForUpdate()->findOrFail($report->id);
            abort_unless(in_array($current->status, Report::OPEN, true), 409, 'Laporan ini sudah selesai atau diarsipkan.');

            $paired = $current->pairedReports();
            $targetId = isset($data['paired_report_id']) ? (int) $data['paired_report_id'] : null;

            if ($targetId !== null) {
                $target = $paired->firstWhere('id', $targetId);
                if ($target) {
                    $target->linkTo($current);
                    $paired = collect([$target]);
                }
            }

            $otherVerified = $paired->filter(
                fn (Report $other): bool => $other->completion_requested_at !== null && $other->completion_requested_by !== $user->id
            );

            if ($otherVerified->isNotEmpty()) {
                $current->changeStatus(Report::COMPLETED, $user->id, 'Kedua pihak memverifikasi laporan selesai.');
                foreach ($otherVerified as $other) {
                    $lockedOther = Report::lockForUpdate()->find($other->id);
                    if ($lockedOther && in_array($lockedOther->status, Report::OPEN, true)) {
                        $lockedOther->changeStatus(Report::COMPLETED, $user->id, 'Kedua pihak memverifikasi laporan selesai.');
                    }
                }

                return true;
            }

            $current->completion_requested_at = now();
            $current->completion_requested_by = $user->id;
            $current->completion_note = $data['note'] ?? null;
            $current->save();

            return false;
        }, 3);

        $notice = $autoCompleted
            ? 'Kedua pihak telah memverifikasi. Laporan otomatis masuk ke Barang Ketemu.'
            : 'Verifikasi selesai dari 1 pihak dicatat. Menunggu verifikasi pihak lain atau pemeriksaan admin.';

        if ($request->boolean('from_suggestion')) {
            return redirect(route('dashboard').'#saran')->with('notice', $notice);
        }

        return to_route('reports.show', $report)->with('notice', $notice);
    }

    private function authorizeEdit(Request $request, Report $report): void
    {
        abort_unless($request->user()->id === $report->user_id, 403);
        abort_unless($report->status === Report::ACTIVE, 409, 'Hanya laporan Aktif yang dapat diubah.');
    }

    private function reportData(Request $request, ?Report $report = null): array
    {
        $today = now('Asia/Jakarta');
        $data = $request->validate([
            'kind' => $report ? ['sometimes', Rule::in([$report->kind])] : ['required', Rule::in([Report::LOST, Report::FOUND])],
            'title' => ['required', 'string', 'min:5', 'max:60'],
            'description' => ['required', 'string', 'min:10', 'max:300'],
            'private_details' => ['nullable', 'string', 'max:300'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where(fn ($query) => $query->where('active', true)->orWhere('id', $report?->category_id))],
            'area_id' => ['required', 'integer', Rule::exists('areas', 'id')->where(fn ($query) => $query->where('active', true)->orWhere('id', $report?->area_id))],
            'occurred_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.$today->toDateString()],
            'occurred_at' => ['nullable', 'date_format:H:i'],
            'photo' => ['nullable', 'image', 'mimetypes:image/jpeg,image/png,image/webp', 'max:5120'],
        ]);

        if ($data['occurred_on'] === $today->toDateString() && ($data['occurred_at'] ?? '') > $today->format('H:i')) {
            throw ValidationException::withMessages(['occurred_at' => 'Waktu kejadian tidak boleh di masa depan (WIB).']);
        }

        if ($report) {
            unset($data['kind']);
        }

        return $data;
    }

    public function dashboard(Request $request, ReportMatches $matches): View|Response
    {
        $user = $request->user();
        $threads = Message::query()
            ->selectRaw('MAX(id) as latest_id, SUM(CASE WHEN recipient_id = ? AND read_at IS NULL THEN 1 ELSE 0 END) as unread_count', [$user->id])
            ->where(fn ($query) => $query->where('sender_id', $user->id)->orWhere('recipient_id', $user->id))
            ->groupBy('claim_id')
            ->groupByRaw('CASE WHEN claim_id IS NULL THEN report_id END, CASE WHEN sender_id = ? THEN recipient_id ELSE sender_id END', [$user->id]);

        $inbox = [
            'messages' => Message::with(['sender', 'recipient', 'report', 'claim.foundReport'])
                ->joinSub($threads, 'threads', 'threads.latest_id', '=', 'messages.id')
                ->select('messages.*', 'threads.unread_count')
                ->latest('messages.id')->paginate(10, pageName: 'pesan'),
            'unreadMessagesCount' => Message::where('recipient_id', $user->id)->whereNull('read_at')->count(),
            'notifications' => $user->notifications()->paginate(10, pageName: 'notifikasi'),
            'unreadNotificationsCount' => $user->unreadNotifications()->count(),
        ];
        if ($request->header('X-Chat-Inbox') === '1') {
            return response(view('messages.activity', $inbox)->render().view('messages.notifications', $inbox)->render())
                ->header('Cache-Control', 'private, no-store');
        }

        $bySimilarity = $request->query('urutan_saran') === 'kemiripan';

        return view('dashboard', [
            'user' => $user,
            'stats' => $user->accountStats(),
            'matches' => $matches->forUser($user->id, $bySimilarity),
            'matchesBySimilarity' => $bySimilarity,
            ...$inbox,
            'reports' => $user->reports()->with('history.actor')->latest('id')->paginate(10, pageName: 'laporan'),
            'claims' => Claim::with('foundReport', 'latestHandover')
                ->where(fn ($query) => $query->where('claimant_id', $user->id)->orWhereHas('foundReport', fn ($report) => $report->where('user_id', $user->id)))
                ->latest('id')->paginate(10, pageName: 'klaim'),
        ]);
    }

    private function detailBackLink(Request $request, Report $report): array
    {
        if (! $report->isVisible()) {
            return ['url' => route('dashboard').'#my-reports', 'label' => 'Kembali ke Laporan Saya'];
        }

        $source = $request->query('asal');
        $pageRule = ['integer', 'min:1'];

        $sourceMap = [
            'hasil' => ['reports.index', 'Kembali ke hasil pencarian'],
            'ketemu' => ['reports.found', 'Kembali ke Barang Ketemu'],
            'hilang' => ['reports.dashboard.lost', 'Kembali ke Dashboard Hilang'],
            'temuan' => ['reports.dashboard.found', 'Kembali ke Dashboard Temuan'],
        ];

        if (isset($sourceMap[$source])) {
            [$route, $label] = $sourceMap[$source];
            $rules = [...self::filterRules(), 'page' => $pageRule];
            $query = array_intersect_key(Validator::make($request->query(), $rules)->valid(), $rules);

            return [
                'url' => route($route, $query).'#laporan-'.$report->id,
                'label' => $label,
            ];
        }

        if ($source === 'saran' && $request->user()) {
            $rules = [
                'urutan_saran' => [Rule::in(['kemiripan'])],
                'saran' => $pageRule,
                'laporan_asal' => $pageRule,
            ];
            $query = array_intersect_key(Validator::make($request->query(), $rules)->valid(), $rules);
            $ownReport = $query['laporan_asal'] ?? null;
            unset($query['laporan_asal']);

            return [
                'url' => route('dashboard', $query).($ownReport ? '#pasangan-'.$ownReport.'-'.$report->id : '#saran'),
                'label' => 'Kembali ke saran pasangan',
            ];
        }

        return [
            'url' => route($report->status === Report::COMPLETED ? 'reports.found' : 'reports.index'),
            'label' => 'Kembali ke daftar',
        ];
    }

    private function lookups(?Report $report = null): array
    {
        return [
            'categories' => Category::where('active', true)->orWhere('id', $report?->category_id)->orderBy('name')->get(),
            'areas' => Area::where('active', true)->orWhere('id', $report?->area_id)->orderBy('name')->get(),
        ];
    }
}
