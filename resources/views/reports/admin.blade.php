@extends('layout')

@section('title', 'Kelola Barang Ketemu')

@section('content')
    <a class="back-link" href="{{ route('dashboard') }}">← Kembali ke Dashboard</a>
    <h1 class="mb-4">Kelola Barang Ketemu</h1>
    <div class="d-flex flex-wrap gap-2 mb-3">
        <a class="btn btn-outline-secondary" href="{{ route('admin.completions.index') }}">Verifikasi Selesai</a>
        <a class="btn btn-outline-secondary" href="{{ route('admin.disputes.index') }}">Sengketa Klaim</a>
        <a class="btn btn-outline-secondary" href="{{ route('admin.moderation.index') }}">Moderasi Forum</a>
    </div>

    <section class="row g-3 mb-4" aria-label="Statistik forum">
        <div class="col-6 col-md-3">
            <div class="panel h-100">
                <div class="small text-muted">Laporan Aktif</div>
                <div class="fs-3 fw-semibold">{{ $stats['active_reports'] }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="panel h-100">
                <div class="small text-muted">Laporan Selesai</div>
                <div class="fs-3 fw-semibold">{{ $stats['completed_reports'] }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="panel h-100">
                <div class="small text-muted">Klaim</div>
                <div class="fs-3 fw-semibold">{{ $stats['claims'] }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="panel h-100">
                <div class="small text-muted">Pengaduan</div>
                <div class="fs-3 fw-semibold">{{ $stats['complaints'] }}</div>
            </div>
        </div>
    </section>

    @forelse ($reports as $report)
        <article class="panel mb-3">
            <div class="section-heading">
                <h2><a href="{{ route('reports.show', $report) }}">{{ $report->title }}</a></h2>
                <span class="small text-muted">Selesai · <x-wib-time :date="$report->status_updated_at" /></span>
            </div>
            <details class="filter-panel">
                <summary>Arsipkan Laporan</summary>
                <form method="post" action="{{ route('admin.reports.archive', $report) }}" class="mt-3">
                    @csrf
                    @method('PATCH')
                    <label class="form-label" for="reason-{{ $report->id }}">Alasan pengarsipan</label>
                    <textarea class="form-control" id="reason-{{ $report->id }}" name="reason" required minlength="10" maxlength="300"></textarea>
                    <button class="btn btn-primary mt-2">Arsipkan</button>
                </form>
            </details>
        </article>
    @empty
        <div class="empty-state"><p class="mb-0">Belum ada laporan selesai yang tampil di Barang Ketemu.</p></div>
    @endforelse
    {{ $reports->links() }}
@endsection
