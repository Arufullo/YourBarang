@extends('layout')

@section('title', $report->title)

@section('content')
    <a class="back-link" href="{{ route($report->status === App\Models\Report::COMPLETED ? 'reports.found' : 'reports.index') }}">← Kembali ke daftar</a>
    <article class="detail-grid">
        <x-report-photo :report="$report" detail />
        <div class="detail-info">
            <div class="label-row">
                <span @class(['kind-label', 'lost' => $report->kind === App\Models\Report::LOST])>{{ $report->kind }}</span>
                @if ($report->status === App\Models\Report::COMPLETED)
                    <span class="status-label status-found">Sudah Ketemu</span>
                @else
                    <span class="status-label">{{ $report->status }}</span>
                @endif
            </div>
            <h1>{{ $report->title }}</h1>
            <dl class="detail-facts">
                <dt>Kategori</dt><dd>{{ $report->category->name }}</dd>
                <dt>Area</dt><dd>{{ $report->area->name }}</dd>
                <dt>Kejadian</dt><dd>{{ $report->occurred_on->translatedFormat('j M Y') }}{{ $report->occurred_at ? ' · '.substr($report->occurred_at, 0, 5).' WIB' : '' }}</dd>
                <dt>Diperbarui</dt><dd><x-wib-time :date="$report->status_updated_at" /></dd>
            </dl>
            <p class="description">{{ $report->description }}</p>
            <p class="report-author">Dilaporkan oleh {{ $report->owner->name }}</p>
            @if (auth()->id() === $report->user_id && $report->private_details)
                <div class="subtle-note">
                    <strong>Ciri khusus privat</strong>
                    <p class="description mb-0">{{ $report->private_details }}</p>
                </div>
            @endif
            @if ($report->kind === App\Models\Report::FOUND && $report->status === App\Models\Report::ACTIVE && auth()->id() !== $report->user_id)
                <a class="btn btn-primary mt-3" href="{{ route('claims.create', $report) }}">Ajukan Klaim</a>
            @endif
            @if (auth()->id() === $report->user_id)
                <a class="btn btn-outline-secondary mt-3" href="{{ route('dashboard') }}">Lihat Aktivitas Saya</a>
            @endif
        </div>
    </article>
@endsection
