@extends('layout')

@section('title', $report->title)

@section('content')
    @php
        $ownsReport = auth()->id() === $report->user_id;
    @endphp
    <a class="back-link" href="{{ $backLink['url'] }}">
        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m12 6-6 6 6 6M6 12h13"/></svg>
        {{ $backLink['label'] }}
    </a>
    <article class="report-detail">
        <header class="page-intro report-detail-heading">
            <h1>{{ $report->title }}</h1>
            <div class="label-row">
                <span @class(['kind-label', 'lost' => $report->kind === App\Models\Report::LOST])>{{ $report->kind }}</span>
                @if ($report->status === App\Models\Report::COMPLETED)
                    <span class="status-label status-found">Sudah Ketemu</span>
                @else
                    <span class="status-label">{{ $report->status }}</span>
                @endif
            </div>
        </header>

        <div @class(['detail-grid', 'detail-grid-no-photo' => ! $report->photo])>
            <x-report-photo :report="$report" detail />
            <div class="panel detail-info report-detail-info">
                <h2>Deskripsi</h2>
                <p class="description">{{ $report->description }}</p>
                <dl class="detail-facts">
                    <dt>Kategori</dt><dd>{{ $report->category->name }}</dd>
                    <dt>Area</dt><dd>{{ $report->area->name }}</dd>
                    <dt>Kejadian</dt><dd>{{ $report->occurred_on->locale('id')->translatedFormat('j M Y') }}{{ $report->occurred_at ? ' · '.substr($report->occurred_at, 0, 5).' WIB' : '' }}</dd>
                    <dt>Diperbarui</dt><dd><x-wib-time :date="$report->status_updated_at" /></dd>
                </dl>
                <p class="report-author">Dilaporkan oleh {{ $report->owner->name }}</p>
                @if ($ownsReport && $report->private_details)
                    <div class="subtle-note">
                        <strong>Ciri khusus privat</strong>
                        <p class="description mb-0">{{ $report->private_details }}</p>
                    </div>
                @endif
                <div class="report-detail-actions" id="aksi-temuan" tabindex="-1">
                    @if ($report->isVisible() && $report->kind === App\Models\Report::FOUND && $report->status === App\Models\Report::ACTIVE && auth()->id() !== $report->user_id)
                        <a class="btn btn-primary mt-3" href="{{ route('claims.create', $report) }}">Ajukan Klaim</a>
                    @elseif ($canReportFound)
                        @auth
                            @unless ($foundNoticeSent)
                                <form class="mt-3 d-inline" method="post" action="{{ route('reports.foundNotice.store', $report) }}">
                                    @csrf
                                    <button class="btn btn-primary" type="submit">Saya Menemukan Barang Ini</button>
                                </form>
                            @endunless
                        @else
                            <a class="btn btn-primary mt-3" href="{{ route('reports.foundNotice', $report) }}">Saya Menemukan Barang Ini</a>
                        @endauth
                    @endif
                    @if (auth()->id() === $report->user_id)
                        @if ($report->status === App\Models\Report::ACTIVE)
                            <a class="btn btn-outline-secondary mt-3" href="{{ route('reports.edit', $report) }}">Ubah Laporan</a>
                        @endif
                        <a class="btn btn-outline-secondary mt-3" href="{{ route('dashboard') }}">Lihat Aktivitas Saya</a>
                        @if (in_array($report->status, App\Models\Report::OPEN, true))
                            @if ($report->completion_requested_at)
                                <p class="small text-muted mt-3 mb-0">Verifikasi selesai dari pihak Anda sudah dicatat (<x-wib-time :date="$report->completion_requested_at" />). Menunggu verifikasi pihak lain atau persetujuan admin.</p>
                            @else
                                <details class="filter-panel mt-3">
                                    <summary>Tandai Selesai</summary>
                                    <form method="post" action="{{ route('reports.complete', $report) }}" class="mt-2">
                                        @csrf
                                        <label class="form-label" for="complete-note">Catatan penyelesaian (opsional)</label>
                                        <textarea class="form-control" id="complete-note" name="note" maxlength="300" placeholder="Misal: Barang sudah dikembalikan ke pemilik."></textarea>
                                        <button class="btn btn-primary mt-2">Verifikasi Selesai</button>
                                    </form>
                                </details>
                            @endif
                        @endif
                    @elseif ($report->isVisible())
                        <a class="btn btn-outline-secondary mt-3" href="{{ route('reports.messages', $report) }}">Kirim Pesan</a>
                    @endif
                    @if ($canArchive)
                        <details class="filter-panel mt-3">
                            <summary>Arsipkan Laporan</summary>
                            <form method="post" action="{{ route('reports.archive', $report) }}" class="mt-2">
                                @csrf
                                @method('PATCH')
                                <label class="form-label" for="archive-reason">Alasan pengarsipan</label>
                                <textarea class="form-control" id="archive-reason" name="reason" required minlength="10" maxlength="300"></textarea>
                                <button class="btn btn-outline-secondary mt-2">Arsipkan</button>
                            </form>
                        </details>
                    @endif
                </div>
                @if ($canReportFound)
                    <p class="small text-muted mt-2 mb-0">{{ $foundNoticeSent ? 'Pemilik sudah diberi tahu.' : 'Beri tahu pemilik bahwa Anda menemukan barangnya.' }}</p>
                @endif
            </div>
        </div>
    </article>
    @if (auth()->id() === $report->user_id)
        <section class="panel mt-4">
            <h2>Riwayat Status</h2>
            @if ($report->hidden_at)
                <p>Laporan disembunyikan dari forum oleh moderator.</p>
            @endif
            <ul class="mb-0">
                @foreach ($report->history as $event)
                    <li>{{ $event->status }} · <x-wib-time :date="$event->created_at" /> {{ $event->reason }}</li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($report->isVisible())
        <section class="panel mt-4" id="tautan">
            <h2>Laporan Terkait</h2>
            @forelse ($linkedReports as $linked)
                <p class="mb-1">
                    <a href="{{ route('reports.show', $linked) }}">{{ $linked->title }}</a> · {{ $linked->kind }}
                    @if ($ownsReport && $report->kind === App\Models\Report::LOST && $linked->kind === App\Models\Report::FOUND && $linked->status === App\Models\Report::ACTIVE && $linked->user_id !== auth()->id())
                        · <a href="{{ route('claims.create', [$linked, 'laporan_hilang' => $report->id]) }}">Ajukan Klaim</a>
                    @endif
                </p>
            @empty
                <p>Belum ada laporan terkait.</p>
            @endforelse
            @auth
                @if ($ownReports->isNotEmpty())
                    <form method="post" action="{{ route('reports.links.store', $report) }}" class="mt-3">
                        @csrf
                        <label class="form-label" for="own-report">{{ $canReportFound ? 'Pilih laporan Temuan milik Anda' : 'Pilih laporan milik Anda' }}</label>
                        <select class="form-select" name="own_report_id" id="own-report" required>
                            <option value="">Pilih laporan</option>
                            @foreach ($ownReports as $own)
                                <option value="{{ $own->id }}">{{ $own->title }} · {{ $own->kind }}</option>
                            @endforeach
                        </select>
                        <button class="btn {{ $report->kind === App\Models\Report::LOST ? 'btn-primary' : 'btn-outline-secondary' }} mt-2">Tautkan Laporan</button>
                    </form>
                @endif
                @if ($canReportFound)
                    <a class="btn {{ $ownReports->isEmpty() ? 'btn-primary' : 'btn-outline-secondary' }} mt-2"
                       href="{{ route('reports.create', ['laporan_hilang' => $report->id]) }}">Buat Laporan Temuan (opsional)</a>
                @endif
                @include('reports.complaint-form')
            @else
                <a class="btn btn-outline-secondary mt-2" href="{{ route('reports.links', $report) }}">
                    {{ $canReportFound ? 'Buat atau tautkan laporan Temuan (opsional)' : 'Tautkan Laporan' }}
                </a>
            @endauth
        </section>

        <section class="panel mt-4" id="diskusi">
            <h2>Diskusi</h2>
            @forelse ($comments as $comment)
                @include('reports.comment', ['comment' => $comment])
                @foreach ($replies->get($comment->id, []) as $reply)
                    <div class="ms-3">@include('reports.comment', ['comment' => $reply])</div>
                @endforeach
            @empty
                <p>Belum ada komentar.</p>
            @endforelse
            {{ $comments->links() }}
            @auth
                <form method="post" action="{{ route('reports.comments.store', $report) }}">
                    @csrf
                    <label class="form-label" for="comment-body">Komentar</label>
                    <textarea class="form-control" name="body" id="comment-body" rows="3" required maxlength="1000"></textarea>
                    <button class="btn btn-primary mt-2">Kirim Komentar</button>
                </form>
            @else
                <a href="{{ route('reports.discuss', $report) }}">Masuk untuk menanggapi</a>
            @endauth
        </section>
    @endif
@endsection
