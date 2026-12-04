@extends('layout')

@section('title', $report->title)

@section('content')
    @php
        $ownsReport = auth()->id() === $report->user_id;
        $canClaim = $report->kind === App\Models\Report::FOUND && $report->status === App\Models\Report::ACTIVE && ! $ownsReport;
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
                @if ($canClaim || $ownsReport)
                    <div class="report-detail-actions">
                        @if ($canClaim)
                            <a class="btn btn-primary" href="{{ route('claims.create', $report) }}">Ajukan Klaim</a>
                        @else
                            <a class="btn btn-outline-secondary" href="{{ route('dashboard') }}">Lihat Aktivitas Saya</a>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </article>
@endsection
