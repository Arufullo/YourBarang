@extends('layout')

@section('title', 'Verifikasi Selesai')

@section('content')
    <a class="back-link" href="{{ route('dashboard') }}">← Kembali ke Dashboard</a>
    <h1 class="mb-2">Verifikasi Laporan Selesai</h1>
    <p class="text-muted mb-4">Laporan di bawah baru dikonfirmasi selesai oleh 1 pihak. Periksa kebenarannya lalu masukkan ke Barang Ketemu bila sudah valid.</p>

    <div class="d-flex flex-wrap gap-2 mb-4">
        <a class="btn btn-outline-secondary" href="{{ route('admin.disputes.index') }}">Sengketa Klaim</a>
        <a class="btn btn-outline-secondary" href="{{ route('admin.reports.index') }}">Kelola Barang Ketemu</a>
        <a class="btn btn-outline-secondary" href="{{ route('admin.moderation.index') }}">Moderasi Forum</a>
    </div>

    @forelse ($reports as $report)
        <article class="panel mb-3">
            <div class="section-heading">
                <div>
                    <h2 class="mb-1"><a href="{{ route('reports.show', $report) }}">{{ $report->title }}</a></h2>
                    <div class="label-row">
                        <span @class(['kind-label', 'lost' => $report->kind === App\Models\Report::LOST])>{{ $report->kind }}</span>
                        <span class="status-label">{{ $report->status }}</span>
                        <span class="small text-muted">{{ $report->area->name }} · {{ $report->category->name }}</span>
                    </div>
                </div>
                <span class="small text-muted">Diajukan <x-wib-time :date="$report->completion_requested_at" /></span>
            </div>
            <p class="small mb-2">
                <strong>Pelapor:</strong> {{ $report->owner->name }} ({{ $report->owner->email }})
                @if ($report->completionRequester)
                    · <strong>Konfirmasi oleh:</strong> {{ $report->completionRequester->name }}
                @endif
            </p>
            @if ($report->completion_note)
                <p class="small text-muted mb-3">Catatan: {{ $report->completion_note }}</p>
            @endif
            <form method="post" action="{{ route('admin.completions.approve', $report) }}">
                @csrf
                @method('PATCH')
                <div class="mb-2">
                    <label class="form-label" for="note-{{ $report->id }}">Catatan verifikasi admin (opsional)</label>
                    <input class="form-control" id="note-{{ $report->id }}" name="note" maxlength="300" placeholder="Sudah diverifikasi admin.">
                </div>
                <button class="btn btn-primary">Masukkan ke Barang Ketemu</button>
            </form>
        </article>
    @empty
        <div class="empty-state">
            <p class="mb-0">Tidak ada laporan yang menunggu verifikasi selesai dari admin.</p>
        </div>
    @endforelse

    {{ $reports->links() }}
@endsection
