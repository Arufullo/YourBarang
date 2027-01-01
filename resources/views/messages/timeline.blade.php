<div class="chat-timeline" data-chat-latest="{{ $messages->first()?->id }}" data-chat-revision="{{ $messages->getCollection()->map(fn ($message) => $message->id.':'.(int) ($message->read_at !== null))->implode(',') }}">
    @if ($messages->hasMorePages())
        <a class="chat-history-link" href="{{ $messages->nextPageUrl() }}">Lihat pesan sebelumnya</a>
    @endif
    <div class="chat-messages">
        @php($previousDate = null)
        @forelse ($messages->getCollection()->reverse() as $message)
            @php($sentAt = $message->created_at->copy()->timezone('Asia/Jakarta')->locale('id'))
            @if ($previousDate !== $sentAt->toDateString())
                <p class="chat-date"><time datetime="{{ $sentAt->toDateString() }}">{{ $sentAt->translatedFormat('j F Y') }}</time></p>
                @php($previousDate = $sentAt->toDateString())
            @endif
            @php($mine = $message->sender_id === auth()->id())
            <article @class(['chat-bubble', 'chat-bubble--mine' => $mine])>
                <span class="visually-hidden">{{ $mine ? 'Anda' : $message->sender->name }}</span>
                <p class="chat-body">{{ $message->body }}</p>
                <small class="chat-meta">
                    <time datetime="{{ $sentAt->toIso8601String() }}">{{ $sentAt->format('H:i') }} WIB</time>
                    @if ($mine)
                        <span @class(['chat-receipt', 'chat-receipt--read' => $message->read_at])>
                            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="m3 12 4 4L17 6"/>
                                @if ($message->read_at)<path d="m12 15 1 1L23 6"/>@endif
                            </svg>
                            {{ $message->read_at ? 'Dibaca' : 'Terkirim' }}
                        </span>
                    @endif
                </small>
                @if ($message->recipient_id === auth()->id() && $message->read_at === null)
                    <form method="post" action="{{ route('messages.read', $message) }}" data-chat-read>
                        @csrf
                        @method('PATCH')
                        <button class="chat-mark-read" type="submit">Tandai dibaca</button>
                    </form>
                @endif
            </article>
        @empty
            <div class="chat-empty">
                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 15a2 2 0 0 1-2 2H9l-5 4v-5a2 2 0 0 1-1-2V6a2 2 0 0 1 2-2h13a2 2 0 0 1 2 2zM8 9h8m-8 4h5"/></svg>
                <strong>Belum ada pesan</strong>
                <p>Mulai percakapan dengan mengirim pesan.</p>
            </div>
        @endforelse
    </div>
</div>
