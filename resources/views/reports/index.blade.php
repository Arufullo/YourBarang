@extends('layout')

@section('title', $found ? 'Barang Ketemu' : 'Barang Hilang dan Temuan')

@section('content')
    <h1>{{ $found ? 'Barang Ketemu' : 'Barang Hilang dan Temuan' }}</h1>
    <div class="list-tools mb-3">
        @if ($photo)
            <form class="photo-search-active" method="post" action="{{ route('photo-search.destroy', $filters) }}">
                @csrf
                @method('delete')
                <img src="data:image/jpeg;base64,{{ $photo['preview'] }}" width="38" height="36" alt="Foto pencarian">
                <span>Pencarian foto aktif</span>
                <button class="text-button" type="submit">Hapus Foto</button>
            </form>
        @else
            <label class="visually-hidden" for="q">Cari nama barang atau lokasi</label>
            <input class="form-control" type="search" form="report-filters" id="q" name="q" placeholder="Cari nama barang atau lokasi" value="{{ $filters['q'] ?? '' }}" maxlength="100">
            <button class="btn btn-outline-secondary" type="submit" form="report-filters">Cari</button>
        @endif
        @unless ($found)
            <button class="btn btn-outline-secondary photo-search-trigger" type="button" id="open-photo-search" aria-haspopup="dialog" aria-controls="photo-dialog" hidden>
                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg>
                {{ $photo ? 'Ganti Foto' : 'Cari lewat foto' }}
            </button>
        @endunless
    </div>
    @unless ($found)
        @include('reports.photo-search')
    @endunless
    <form method="get" id="report-filters" action="{{ route($found ? 'reports.found' : 'reports.index') }}">
        @if ($photo && isset($filters['q']))
            <input type="hidden" name="q" value="{{ $filters['q'] }}">
        @endif
        <details class="filter-panel mb-4" @if (collect($filters)->except('q')->filter()->isNotEmpty()) open @endif>
            <summary>Filter laporan</summary>
            <div class="panel mt-2">
                <div class="form-columns">
                    <div>
                        <label class="form-label" for="kind">Jenis</label>
                        <select class="form-select" id="kind" name="kind">
                            <option value="">Semua jenis</option>
                            @foreach ([App\Models\Report::LOST, App\Models\Report::FOUND] as $kind)
                                <option @selected(($filters['kind'] ?? '') === $kind)>{{ $kind }}</option>
                            @endforeach
                        </select>
                    </div>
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
                <div class="d-flex flex-wrap gap-2 mt-3">
                    <button class="btn btn-primary">Terapkan Filter</button>
                    <a class="btn btn-outline-secondary" href="{{ route($found ? 'reports.found' : 'reports.index', $photo ? array_intersect_key($filters, ['q' => true]) : []) }}">Reset Filter</a>
                </div>
            </div>
        </details>
    </form>
    <p class="small text-muted" @if ($photo) role="status" @endif>{{ $photo ? $reports->total().' kandidat berdasarkan foto' : $reports->total().' laporan' }}</p>
    <div class="report-grid">
        @forelse ($reports as $report)
            <a class="report-card" href="{{ route('reports.show', $report) }}">
                <x-report-photo :report="$report" />
                <div class="card-body">
                    <h2>{{ $report->title }}</h2>
                    <span @class(['kind-label', 'lost' => $report->kind === App\Models\Report::LOST])>{{ $report->kind }}</span>
                    @if ($found)
                        <span class="status-label status-found">Sudah Ketemu</span>
                        <p class="card-meta status-update">Diperbarui <x-wib-time :date="$report->status_updated_at" /></p>
                    @else
                        <p class="card-meta">{{ $report->occurred_on->translatedFormat('j M Y') }}{{ $report->occurred_at ? ' · '.substr($report->occurred_at, 0, 5).' WIB' : '' }}</p>
                    @endif
                    <p class="card-meta">{{ $report->area->name }}</p>
                </div>
            </a>
        @empty
            <div class="empty-state">
                <p class="mb-0">{{ $photo ? 'Belum ada barang yang mirip.' : (collect($filters)->filter()->isNotEmpty() ? 'Belum ada laporan yang cocok.' : ($found ? 'Belum ada barang yang selesai diserahkan.' : 'Belum ada laporan aktif.')) }}</p>
                @if ($photo)
                    <p class="small text-muted mt-2 mb-0">Coba foto dari sudut lain atau longgarkan filter.</p>
                @endif
            </div>
        @endforelse
    </div>
    <div class="mt-4">{{ $reports->links() }}</div>
@endsection
