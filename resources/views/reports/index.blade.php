@extends('layout')

@php
    $mode = $dashboardMode ?? ($found ? 'ketemu' : 'all');
    $pageTitles = [
        'lost' => ['Dashboard Hilang', 'Daftar laporan barang hilang yang masih aktif atau menunggu pengambilan.'],
        'found' => ['Dashboard Temuan', 'Daftar laporan barang temuan yang masih aktif atau menunggu pengambilan.'],
        'ketemu' => ['Barang Ketemu', 'Postingan bertag Selesai yang sudah diterima kembali dan akan otomatis dihapus setelah 3 hari.'],
        'all' => ['Barang Hilang dan Temuan', 'Cari barang yang hilang atau lihat temuan warga kampus.'],
    ];
    [$pageTitle, $pageSubtitle] = $pageTitles[$mode];
@endphp

@section('title', $pageTitle)

@pushOnce('scripts')
    <script src="{{ asset('assets/report-form.js') }}" defer></script>
@endPushOnce

@section('content')
    @php
        $listingRoute = match ($mode) {
            'lost' => 'reports.dashboard.lost',
            'found' => 'reports.dashboard.found',
            'ketemu' => 'reports.found',
            default => 'reports.index',
        };
        $detailSource = match ($mode) {
            'lost' => 'hilang',
            'found' => 'temuan',
            'ketemu' => 'ketemu',
            default => 'hasil',
        };
        $detailContext = ['asal' => $detailSource, ...$filters];
        if ($reports->currentPage() > 1) {
            $detailContext['page'] = $reports->currentPage();
        }
        $keywordOnly = array_intersect_key($filters, ['q' => true]);
        $filterChips = array_filter([
            'kind' => in_array($mode, ['lost', 'found'], true) ? null : ($filters['kind'] ?? null),
            'category_id' => isset($filters['category_id']) ? ($categories->firstWhere('id', $filters['category_id'])?->name ?? 'Kategori') : null,
            'area_id' => isset($filters['area_id']) ? ($areas->firstWhere('id', $filters['area_id'])?->name ?? 'Area') : null,
            'status' => $found ? null : ($filters['status'] ?? null),
            'from' => isset($filters['from']) ? 'Dari '.\Illuminate\Support\Carbon::parse($filters['from'])->format('d/m/Y') : null,
            'to' => isset($filters['to']) ? 'Hingga '.\Illuminate\Support\Carbon::parse($filters['to'])->format('d/m/Y') : null,
        ]);
    @endphp

    <div class="listing-masthead @if ($mode === 'all') listing-masthead--home @endif">
        <header class="page-intro">
            @if ($mode === 'all')
                <h1>Cari barang yang hilang di kampus.</h1>
                <p>Telusuri barang temuan dengan nama, lokasi, atau foto.</p>
            @else
                <h1>{{ $pageTitle }}</h1>
                <p>{{ $pageSubtitle }}</p>
            @endif
        </header>

    <section class="report-search" aria-label="Pencarian laporan">
        <div class="report-search-tools">
            @if ($photo)
                <div class="photo-search-selection">
                    <img src="data:image/jpeg;base64,{{ $photo['preview'] }}" width="52" height="52" alt="Foto pencarian">
                    <div>
                        <strong>Pencarian foto aktif</strong>
                        <p>{{ count($photo['vectors']) }} foto · Diurutkan berdasarkan kemiripan</p>
                    </div>
                </div>
                <form id="clear-photo-search" class="photo-clear-form" method="post" action="{{ route('photo-search.destroy', $filters) }}">
                    @csrf
                    @method('delete')
                    <button class="btn btn-outline-secondary" type="submit">Hapus Foto</button>
                </form>
            @else
                <div class="report-search-field">
                    <label class="visually-hidden" for="q">Cari nama barang atau lokasi</label>
                    <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4 4"/></svg>
                    <input class="form-control" type="search" form="report-filters" id="q" name="q" placeholder="Barang atau lokasi" value="{{ $filters['q'] ?? '' }}" maxlength="100" enterkeyhint="search">
                </div>
                <button class="btn btn-primary report-text-submit" type="submit" form="report-filters" aria-label="Cari">
                    <x-interface-icon class="search-submit-icon" name="search" />
                    <span>Cari</span>
                </button>
            @endif
            @unless ($found)
                <button class="btn {{ $photo ? 'btn-primary' : 'btn-outline-secondary' }} photo-search-trigger" type="button" id="open-photo-search"
                    aria-label="{{ $photo ? 'Ganti Foto' : 'Cari lewat foto' }}" aria-haspopup="dialog" aria-controls="photo-dialog" hidden>
                    <x-interface-icon name="photo" />
                    <span class="photo-trigger-label">{{ $photo ? 'Ganti Foto' : 'Cari lewat foto' }}</span>
                    <span class="photo-trigger-compact" aria-hidden="true">{{ $photo ? 'Ganti' : 'Foto' }}</span>
                </button>
            @endunless
        </div>

        @unless ($found)
            @include('reports.photo-search')
        @endunless

        <div class="report-search-refine">
            <form method="get" id="report-filters" action="{{ route($listingRoute) }}">
                @if ($photo && isset($filters['q']))
                    <input type="hidden" name="q" value="{{ $filters['q'] }}">
                @endif
                <details class="report-filter">
                    <summary>
                        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M7 12h10m-7 6h4"/></svg>
                        <span>Filter laporan</span>
                        @if (count($filterChips))
                            <span class="filter-count">{{ count($filterChips) }} aktif</span>
                        @endif
                        <svg class="icon filter-chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </summary>
                <div class="report-filter-fields">
                    <div class="report-filter-grid">
                        @unless (in_array($mode, ['lost', 'found'], true))
                            <div>
                                <label class="form-label" for="kind">Jenis</label>
                                <select class="form-select" id="kind" name="kind">
                                    <option value="">Semua jenis</option>
                                    @foreach ([App\Models\Report::LOST, App\Models\Report::FOUND] as $kind)
                                        <option @selected(($filters['kind'] ?? '') === $kind)>{{ $kind }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endunless
                        @foreach (['category_id' => ['Kategori', $categories], 'area_id' => ['Area', $areas]] as $field => [$label, $options])
                            <div>
                                <label class="form-label" for="{{ $field }}">{{ $label }}</label>
                                <select class="form-select" id="{{ $field }}" name="{{ $field }}">
                                    <option value="">Semua {{ strtolower($label) }}</option>
                                    @foreach ($options as $option)
                                        <option value="{{ $option->id }}" @selected(($filters[$field] ?? null) == $option->id)>{{ $option->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endforeach
                        @unless ($found)
                            <div>
                                <label class="form-label" for="status">Status</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="">Semua laporan terbuka</option>
                                    @foreach (App\Models\Report::PUBLIC as $status)
                                        <option @selected(($filters['status'] ?? '') === $status)>{{ $status }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endunless
                        @foreach (['from' => 'Dari tanggal', 'to' => 'Sampai tanggal'] as $field => $label)
                            <div>
                                <label class="form-label" for="{{ $field }}">{{ $label }}</label>
                                <input class="form-control" type="date" id="{{ $field }}" name="{{ $field }}" value="{{ $filters[$field] ?? '' }}">
                            </div>
                        @endforeach
                    </div>
                    <div class="report-filter-actions">
                        <button class="btn btn-primary">Terapkan Filter</button>
                        <a class="btn btn-outline-secondary" href="{{ route($listingRoute, $keywordOnly) }}">Reset Filter</a>
                    </div>
                </div>
                </details>
            </form>

            @if ($filterChips)
                <ul class="report-filter-chips" aria-label="Filter aktif">
                    @foreach ($filterChips as $name => $label)
                        <li>
                            <a class="report-filter-chip" aria-label="Hapus filter {{ $label }}"
                                href="{{ route($listingRoute, array_diff_key($filters, [$name => true])) }}">
                                <span>{{ $label }}</span>
                                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>
    </div>

    <section class="report-catalog" aria-labelledby="report-list-heading">
        <div class="report-catalog-header">
            <h2 id="report-list-heading">{{ $photo ? 'Hasil pencarian foto' : 'Daftar laporan' }}</h2>
            <nav class="status-dashboard-tabs" aria-label="Dashboard status laporan">
                <a href="{{ route('reports.index') }}" @if ($mode === 'all') aria-current="page" @endif>Semua</a>
                <a href="{{ route('reports.dashboard.lost') }}" @if ($mode === 'lost') aria-current="page" @endif>Hilang</a>
                <a href="{{ route('reports.dashboard.found') }}" @if ($mode === 'found') aria-current="page" @endif>Temuan</a>
                <a href="{{ route('reports.found') }}" @if ($mode === 'ketemu') aria-current="page" @endif>Barang Ketemu</a>
            </nav>
            @unless ($loadFailed)
                <p class="report-result-count" role="status">{{ $photo ? $reports->total().' kandidat berdasarkan foto' : $reports->total().' laporan' }}</p>
            @endunless
        </div>

    <p id="report-loading" class="small text-muted" role="status" hidden>Memuat laporan…</p>
    @if ($loadFailed)
        <p class="alert alert-danger" role="alert">Laporan gagal dimuat. <a href="{{ request()->fullUrl() }}">Coba lagi</a>.</p>
    @else
    <div class="report-grid report-results-grid">
        @forelse ($reports as $report)
            <a class="report-card" id="laporan-{{ $report->id }}" href="{{ route('reports.show', ['report' => $report, ...$detailContext]) }}">
                <x-report-photo :report="$report" :priority="$loop->index < 2" />
                <div class="card-body">
                    <div class="report-card-labels">
                        <span @class(['kind-label', 'lost' => $report->kind === App\Models\Report::LOST])>{{ $report->kind }}</span>
                        @if ($found)
                            <span class="status-label status-found">Sudah Ketemu</span>
                            <span class="status-label">Selesai</span>
                        @endif
                    </div>
                    <h3 class="report-card-title">{{ $report->title }}</h3>
                    <p class="card-meta report-card-area"><x-interface-icon name="location" />{{ $report->area->name }}</p>
                    @if ($found)
                        @php($expiresAt = $report->status_updated_at->copy()->addDays(3))
                        <p class="card-meta status-update">Diperbarui <x-wib-time :date="$report->status_updated_at" /> · Dihapus otomatis {{ $expiresAt->locale('id')->diffForHumans() }}</p>
                    @else
                        <p class="card-meta">{{ $report->occurred_on->locale('id')->translatedFormat('j M Y') }}{{ $report->occurred_at ? ' · '.substr($report->occurred_at, 0, 5).' WIB' : '' }}</p>
                    @endif
                </div>
            </a>
        @empty
            <div class="empty-state report-empty">
                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4 4"/></svg>
                <p><strong>{{ $photo ? 'Belum ada barang yang mirip.' : (collect($filters)->filter()->isNotEmpty() ? 'Belum ada laporan yang cocok.' : ($found ? 'Belum ada barang yang selesai diserahkan.' : 'Belum ada laporan aktif.')) }}</strong></p>
                @if ($photo)
                    <p>Coba foto dari sudut lain atau longgarkan filter.</p>
                @elseif (isset($filters['q']))
                    <p>Coba nama barang yang lebih singkat atau kata kunci lokasi.</p>
                @endif
                @if ($filterChips)
                    <a class="btn btn-outline-secondary" href="{{ route($listingRoute, $keywordOnly) }}">Reset Filter</a>
                @elseif (! $photo && isset($filters['q']))
                    <a class="btn btn-outline-secondary" href="{{ route($listingRoute) }}">Hapus kata kunci</a>
                @endif
            </div>
        @endforelse
    </div>
    @if ($reports->hasPages())
        <div class="mt-4">{{ $reports->links() }}</div>
    @endif
    @endif
    </section>
@endsection
