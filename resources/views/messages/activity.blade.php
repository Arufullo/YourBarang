<div class="panel chat-inbox mt-4" data-live-inbox data-inbox-total="{{ $messages->total() }}" data-inbox-unread="{{ $unreadMessagesCount }}">
    <div class="section-heading mb-3">
        <h2 id="pesan" tabindex="-1">Pesan</h2>
        <span class="small text-muted">
            {{ $messages->total() }} percakapan
            @if ($unreadMessagesCount > 0)
                · {{ $unreadMessagesCount }} belum dibaca
            @endif
        </span>
    </div>
    @forelse ($messages as $message)
        @php
            $isIncoming = $message->recipient_id === auth()->id();
            $peer = $isIncoming ? $message->sender : $message->recipient;
            $available = $message->claim || ! $message->report || $message->report->isVisible();
            $sentAt = $message->created_at->copy()->timezone('Asia/Jakarta')->locale('id');
        @endphp
        <article @class(['chat-thread', 'chat-thread--unread' => $message->unread_count > 0])>
            <span class="chat-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($peer->name, 0, 1)) }}</span>
            <div class="chat-thread-main">
                <h3 class="mb-0">
                    @if ($available)
                        <a class="stretched-link" href="{{ route('messages.open', $message) }}">
                            {{ $peer->name }}<span class="visually-hidden"> · Buka Chat</span>
                        </a>
                    @else
                        {{ $peer->name }}
                    @endif
                </h3>
                @if ($message->claim)
                    <p>Klaim · {{ $message->claim->foundReport->title }}</p>
                @elseif ($message->report)
                    <p>{{ $available ? $message->report->title : 'Laporan tidak tersedia' }}</p>
                @endif
                <p class="chat-thread-preview">{{ $isIncoming ? '' : 'Anda: ' }}{{ Illuminate\Support\Str::limit($message->body, 160) }}</p>
            </div>
            <div class="chat-thread-meta">
                <time datetime="{{ $sentAt->toIso8601String() }}" title="{{ $sentAt->format('d/m/Y H:i') }} WIB">
                    {{ $sentAt->isToday() ? $sentAt->format('H:i') : $sentAt->translatedFormat('j M') }}
                </time>
                @if ($message->unread_count > 0)
                    <span class="chat-thread-count">{{ $message->unread_count }}<span class="visually-hidden"> pesan baru</span></span>
                @endif
            </div>
        </article>
    @empty
        <p class="text-muted mb-0">Belum ada pesan privat.</p>
    @endforelse
    {{ $messages->withQueryString()->links() }}
</div>
