@extends('layout')

@section('title', 'Detail Aduan')

@section('content')
    <section class="form-page">
        <a class="back-link" href="{{ route('admin.moderation.index') }}">← Kembali ke antrean</a>
        <h1>Detail Aduan</h1>
        <div class="panel">
            <h2>{{ $complaint->report->title }}</h2>
            <p class="description">{{ $complaint->comment?->body ?? $complaint->report->description }}</p>
            @if ($complaint->comment)
                <p class="text-muted">Komentar oleh {{ $complaint->comment->author->name }}</p>
            @endif
            <p>Pelapor aduan: {{ $complaint->reporter->name }}</p>
            <p class="description">{{ $complaint->reason }}</p>
            @if ($complaint->hidden_at)
                <p><strong>Disembunyikan</strong> · {{ $complaint->moderatorWhoHid?->name ?? 'Moderator' }} · <x-wib-time :date="$complaint->hidden_at" /><br>{{ $complaint->hide_reason }}</p>
            @endif
            @if ($complaint->restored_at)
                <p><strong>Dipulihkan</strong> · {{ $complaint->moderatorWhoRestored?->name ?? 'Moderator' }} · <x-wib-time :date="$complaint->restored_at" /><br>{{ $complaint->restore_reason }}</p>
            @elseif ($complaint->hidden_at || ! ($complaint->comment ?? $complaint->report)->hidden_at)
                <form method="post" action="{{ route('admin.moderation.update', $complaint) }}">
                    @csrf
                    @method('PATCH')
                    <label class="form-label" for="decision-reason">Alasan keputusan</label>
                    <textarea class="form-control" id="decision-reason" name="reason" rows="3" minlength="10" maxlength="300" required>{{ old('reason') }}</textarea>
                    <x-field-error name="reason" />
                    <button class="btn btn-primary mt-2" name="action" value="{{ $complaint->hidden_at ? 'restore' : 'hide' }}">{{ $complaint->hidden_at ? 'Pulihkan' : 'Sembunyikan' }}</button>
                </form>
            @else
                <p>Konten sedang disembunyikan melalui aduan lain.</p>
            @endif
        </div>
    </section>
@endsection
