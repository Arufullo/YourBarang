@extends('layout')

@section('title', 'Kelola Barang Ketemu')

@section('content')
    <a class="back-link" href="{{ route('dashboard') }}">← Kembali ke Dashboard</a>
    <h1>Kelola Barang Ketemu</h1>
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
