<section class="chat-panel" id="percakapan" aria-labelledby="chat-peer" @if ($messages->onFirstPage()) data-live-chat @endif>
    <header class="chat-header">
        @isset($chatBack)
            <a class="icon-button chat-back" href="{{ $chatBack }}" aria-label="Kembali ke daftar pesan" title="Kembali ke daftar pesan">
                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m12 6-6 6 6 6M6 12h13"/></svg>
            </a>
        @endisset
        <span class="chat-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($peer->name, 0, 1)) }}</span>
        <div class="chat-contact">
            <h2 id="chat-peer">{{ $peer->name }}</h2>
            <p>{{ isset($claimId) ? 'Percakapan klaim' : 'Percakapan privat' }}</p>
        </div>
    </header>
    @if (isset($chatReport))
        <div class="chat-context">
            <span @class(['kind-label', 'lost' => $chatReport->kind === App\Models\Report::LOST])>{{ $chatReport->kind }}</span>
            @if ($chatReport->isVisible())
                <a href="{{ route('reports.show', $chatReport) }}">
                    <span>{{ $chatReport->title }}</span>
                    <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                </a>
            @else
                <span>{{ $chatReport->title }}</span>
            @endif
        </div>
    @endif
    <p class="chat-connection" role="status" data-chat-connection></p>
    <div class="chat-history">
        <div class="chat-log" data-chat-log role="log" aria-label="Riwayat percakapan" tabindex="0">
            @include('messages.timeline')
        </div>
        @if ($messages->onFirstPage())
            <button class="btn btn-outline-secondary chat-jump" type="button" data-chat-jump hidden>
                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14m-6-6 6 6 6-6"/></svg>
                Pesan baru
            </button>
        @endif
    </div>
    @if ($messages->onFirstPage())
    <form method="post" action="{{ route('messages.store') }}" class="chat-composer" data-chat-form>
        @csrf
        <input type="hidden" name="recipient_id" value="{{ $peer->id }}">
        @isset($reportId)
            <input type="hidden" name="report_id" value="{{ $reportId }}">
        @endisset
        @isset($claimId)
            <input type="hidden" name="claim_id" value="{{ $claimId }}">
        @endisset
        <label class="visually-hidden" for="private-message">Pesan</label>
        <div class="chat-compose-row">
            <textarea class="form-control" name="body" id="private-message" rows="1" maxlength="1000" required placeholder="Tulis pesan…" aria-describedby="chat-compose-status">{{ old('body') }}</textarea>
            <button class="btn btn-primary chat-send" type="submit" aria-label="Kirim Pesan" title="Kirim Pesan">
                <svg class="icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true"><path d="m22 2-7 20-4-9-9-4 20-7Z"/><path d="m11 13 11-11"/></svg>
            </button>
        </div>
        <p id="chat-compose-status" class="chat-status" role="status" data-chat-status>{{ $errors->first('body') }}</p>
    </form>
    @else
        <div class="chat-composer">
            <a class="btn btn-outline-secondary" href="{{ $messages->url(1) }}">Kembali ke pesan terbaru</a>
        </div>
    @endif
</section>
