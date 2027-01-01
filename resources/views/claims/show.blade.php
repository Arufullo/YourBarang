@extends('layout')

@section('title', 'Klaim Barang')

@section('content')
    @php
        $schedule = $claim->handovers->first();
        $isFinder = $claim->finderIs(auth()->user());
        $isComplete = $schedule?->isComplete();
        $canSchedule = $claim->status === App\Models\Claim::APPROVED && ! $isComplete;
        $hasSchedule = $schedule && ! $schedule->cancelled_at;
    @endphp
    <section class="form-page">
        <a class="back-link" href="{{ route('dashboard') }}">← Kembali ke Dashboard</a>
        <h1>Klaim Barang</h1>
        <div class="panel">
            <div class="label-row mb-3">
                <span class="status-label">{{ $claim->status }}</span>
                @if ($isComplete)
                    <span class="status-label status-found">Serah terima selesai</span>
                @endif
            </div>
            <h2>{{ $claim->foundReport->title }}</h2>
            @if ($claim->lostReport)
                <p class="small text-muted">Laporan hilang terkait · {{ $claim->lostReport->title }}</p>
            @endif
            <h3>Bukti kepemilikan</h3>
            <p class="description">{{ $claim->evidence }}</p>
            @if ($claim->attachment)
                <a href="{{ route('claims.attachment', $claim) }}">Lihat lampiran privat</a>
            @endif
            @if ($claim->reason)
                <p class="description mb-0">Alasan · {{ $claim->reason }}</p>
            @endif
            @if ($claim->dispute_reason)
                <p class="description mb-0 mt-2">Alasan sengketa · {{ $claim->dispute_reason }}</p>
            @endif
            @php
                $canDispute = ($claim->status === App\Models\Claim::REJECTED
                        && $claim->claimant_id === auth()->id()
                        && in_array($claim->foundReport->status, App\Models\Report::OPEN, true))
                    || ($claim->status === App\Models\Claim::APPROVED
                        && ($claim->claimant_id === auth()->id() || $isFinder)
                        && ! $isComplete);
            @endphp
            @if ($canDispute)
                <details class="filter-panel mt-3">
                    <summary>Ajukan Peninjauan</summary>
                    <form class="mt-3" method="post" action="{{ route('claims.dispute', $claim) }}">
                        @csrf
                        <label class="form-label" for="dispute-reason">Alasan peninjauan</label>
                        <textarea class="form-control" id="dispute-reason" name="reason" required minlength="10" maxlength="300">{{ old('reason') }}</textarea>
                        <button class="btn btn-outline-secondary mt-2">Kirim ke Antrean Admin</button>
                    </form>
                </details>
            @endif
            @if (auth()->user()->isAdmin() && $claim->status === App\Models\Claim::UNDER_REVIEW)
                <div class="section-divider">
                    <h3>Keputusan Peninjauan Admin</h3>
                    <form class="mt-2" method="post" action="{{ route('admin.disputes.resolve', $claim) }}">
                        @csrf
                        @method('PATCH')
                        <label class="form-label" for="admin-dispute-reason">Alasan keputusan admin</label>
                        <textarea class="form-control" id="admin-dispute-reason" name="reason" required minlength="10" maxlength="300"></textarea>
                        <div class="d-flex flex-wrap gap-2 mt-2">
                            <button class="btn btn-primary" name="decision" value="return">Kembalikan ke Pemeriksaan</button>
                            <button class="btn btn-outline-secondary" name="decision" value="reject">Tolak Klaim</button>
                        </div>
                    </form>
                </div>
            @endif
            @if ($isFinder && $claim->status === App\Models\Claim::PENDING)
                <div class="section-divider">
                    <form method="post" action="{{ route('claims.decide', $claim) }}">
                        @csrf
                        <button class="btn btn-primary" name="decision" value="approve">Setujui Klaim</button>
                    </form>
                    <details class="filter-panel mt-3">
                        <summary>Tolak Klaim</summary>
                        <form class="mt-3" method="post" action="{{ route('claims.decide', $claim) }}">
                            @csrf
                            <label class="form-label" for="reject-reason">Alasan penolakan</label>
                            <textarea class="form-control" id="reject-reason" name="reason" required maxlength="300">{{ old('reason') }}</textarea>
                            <button class="btn btn-outline-secondary mt-2" name="decision" value="reject">Simpan Penolakan</button>
                        </form>
                    </details>
                </div>
            @endif
        </div>
        @if ($canSchedule || $isComplete)
            <section class="panel mt-4" aria-labelledby="pickup">
                <h2 id="pickup">Jadwal Pengambilan</h2>
                @if ($hasSchedule)
                    <p class="mb-1"><x-wib-time :date="$schedule->scheduled_at" /></p>
                    <p class="mb-3">{{ $schedule->location }}</p>
                    <span class="status-label">{{ $isComplete ? 'Selesai' : ($schedule->accepted_at ? 'Disepakati' : 'Diusulkan') }}</span>
                    @if ($schedule->accepted_at)
                        <div class="confirmation-row"><span>Penemu</span><strong>{{ $schedule->finder_confirmed_at ? 'Sudah konfirmasi' : 'Menunggu konfirmasi' }}</strong></div>
                        <div class="confirmation-row"><span>Pencari</span><strong>{{ $schedule->claimant_confirmed_at ? 'Sudah konfirmasi' : 'Menunggu konfirmasi' }}</strong></div>
                    @endif
                    @if ($canSchedule)
                        <form class="d-flex flex-wrap gap-2 mt-3" method="post" action="{{ route('handovers.update', [$claim, $schedule]) }}">
                            @csrf
                            @method('PATCH')
                            @if (! $schedule->accepted_at && $schedule->proposer_id !== auth()->id())
                                <button class="btn btn-primary" name="action" value="accept">Setujui Jadwal</button>
                            @elseif ($schedule->accepted_at && ! ($isFinder ? $schedule->finder_confirmed_at : $schedule->claimant_confirmed_at))
                                <button class="btn btn-primary" name="action" value="confirm">Konfirmasi Serah Terima</button>
                            @endif
                            <button class="btn btn-outline-secondary" name="action" value="cancel">Batalkan Jadwal</button>
                        </form>
                    @endif
                @endif
                @if ($canSchedule)
                    <details class="filter-panel mt-3" @if (! $hasSchedule || $errors->hasAny(['scheduled_at', 'location'])) open @endif>
                        <summary>{{ $hasSchedule ? 'Ubah Jadwal' : 'Ajukan Jadwal' }}</summary>
                        <form class="mt-3" method="post" action="{{ route('handovers.store', $claim) }}">
                            @csrf
                            <div class="field-group">
                                <label class="form-label" for="scheduled_at">Tanggal dan jam (WIB)</label>
                                <input class="form-control" type="datetime-local" name="scheduled_at" id="scheduled_at" value="{{ old('scheduled_at') }}" required>
                            </div>
                            <div class="field-group">
                                <label class="form-label" for="location">Lokasi pertemuan</label>
                                <input class="form-control" id="location" name="location" value="{{ old('location') }}" required minlength="5" maxlength="120">
                            </div>
                            <button class="btn btn-primary">Kirim Usulan</button>
                        </form>
                    </details>
                @endif
                @if ($claim->handovers->contains(fn ($handover) => $handover->cancelled_at))
                    <div class="section-divider">
                        <h3>Riwayat jadwal</h3>
                        <ul class="mb-0">
                            @foreach ($claim->handovers->whereNotNull('cancelled_at') as $previous)
                                <li><x-wib-time :date="$previous->scheduled_at" /> · {{ $previous->location }} · Dibatalkan</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </section>
        @endif
        <section class="panel mt-4" aria-labelledby="claim-history">
            <h2 id="claim-history">Riwayat Klaim</h2>
            <ul class="mb-0">
                <li>Klaim diajukan · <x-wib-time :date="$claim->created_at" /> · {{ $claim->claimant->name }}</li>
                @if ($claim->disputed_at)
                    <li>Sengketa diajukan · <x-wib-time :date="$claim->disputed_at" /> · {{ $claim->disputer?->name ?? 'Pihak terkait' }}@if ($claim->dispute_reason) — {{ $claim->dispute_reason }}@endif</li>
                @endif
                @if ($claim->reviewed_at)
                    <li>Keputusan Peninjauan Admin ({{ $claim->status }}) · <x-wib-time :date="$claim->reviewed_at" /> · {{ $claim->reviewer?->name ?? 'Admin' }}@if ($claim->reason) — {{ $claim->reason }}@endif</li>
                @elseif (in_array($claim->status, [App\Models\Claim::APPROVED, App\Models\Claim::REJECTED], true))
                    <li>Keputusan Penemu ({{ $claim->status }}) · <x-wib-time :date="$claim->updated_at" /> · {{ $claim->foundReport->owner->name }}@if ($claim->reason) — {{ $claim->reason }}@endif</li>
                @endif
            </ul>
        </section>
        @if ($isAdminReviewer ?? false)
            <section class="panel mt-4" id="percakapan" aria-labelledby="chat-heading">
                <h2 id="chat-heading">Percakapan Privat (Peninjauan Admin)</h2>
                @if ($messages->isEmpty())
                    <p class="text-muted mb-0">Belum ada percakapan privat pada klaim ini.</p>
                @else
                    <ul class="list-unstyled mb-0">
                        @foreach ($messages->getCollection()->reverse() as $message)
                            <li class="border-bottom pb-2 mb-2">
                                <strong>{{ $message->sender->name }}</strong>
                                <small class="text-muted">· <x-wib-time :date="$message->created_at" /></small>
                                <p class="mb-0 mt-1">{{ $message->body }}</p>
                            </li>
                        @endforeach
                    </ul>
                    {{ $messages->links() }}
                @endif
            </section>
        @else
            @include('messages.conversation', ['claimId' => $claim->id, 'chatReport' => $claim->foundReport])
        @endif
    </section>
@endsection
