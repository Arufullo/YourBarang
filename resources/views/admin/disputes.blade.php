@extends('layout')

@section('title', 'Sengketa Klaim')

@section('content')
    <a class="back-link" href="{{ route('dashboard') }}">← Kembali ke Dashboard</a>
    <h1 class="mb-2">Antrean Sengketa Klaim</h1>
    <p class="text-muted mb-4">Tinjau bukti privat dan alasan sengketa, lalu kembalikan ke pemeriksaan atau tolak klaim.</p>

    <div class="d-flex flex-wrap gap-2 mb-4">
        <a class="btn btn-outline-secondary" href="{{ route('admin.completions.index') }}">Verifikasi Selesai</a>
        <a class="btn btn-outline-secondary" href="{{ route('admin.reports.index') }}">Kelola Barang Ketemu</a>
        <a class="btn btn-outline-secondary" href="{{ route('admin.moderation.index') }}">Moderasi Forum</a>
    </div>

    @forelse ($claims as $claim)
        <article class="panel mb-3">
            <div class="section-heading">
                <div>
                    <h2 class="mb-1"><a href="{{ route('claims.show', $claim) }}">{{ $claim->foundReport->title }}</a></h2>
                    <p class="small text-muted mb-1">
                        Penemu: {{ $claim->foundReport->owner->name }} · Pengaju: {{ $claim->claimant->name }}
                        @if ($claim->disputer)
                            · Pengaju sengketa: {{ $claim->disputer->name }}
                        @endif
                    </p>
                </div>
                <span class="status-label">{{ $claim->status }}</span>
            </div>
            @if ($claim->dispute_reason)
                <p class="mb-2"><strong>Alasan sengketa:</strong> {{ $claim->dispute_reason }}</p>
            @endif
            <p class="small text-muted mb-3">Bukti klaim: {{ $claim->evidence }}</p>
            <div class="d-flex flex-wrap gap-2 mb-3">
                <a class="btn btn-outline-secondary" href="{{ route('claims.show', $claim) }}">Buka Detail Klaim</a>
            </div>
            <form method="post" action="{{ route('admin.disputes.resolve', $claim) }}">
                @csrf
                @method('PATCH')
                <label class="form-label" for="dispute-admin-reason-{{ $claim->id }}">Alasan keputusan admin</label>
                <textarea class="form-control mb-2" id="dispute-admin-reason-{{ $claim->id }}" name="reason" required minlength="10" maxlength="300"></textarea>
                <div class="d-flex flex-wrap gap-2">
                    <button class="btn btn-primary" name="decision" value="return">Kembalikan ke Pemeriksaan</button>
                    <button class="btn btn-outline-secondary" name="decision" value="reject">Tolak Klaim</button>
                </div>
            </form>
        </article>
    @empty
        <div class="empty-state">
            <p class="mb-0">Belum ada sengketa klaim yang perlu ditinjau.</p>
        </div>
    @endforelse

    {{ $claims->links() }}
@endsection
