<div class="panel" id="notifikasi" data-inbox-notifications data-inbox-unread="{{ $unreadNotificationsCount }}">
    <div class="section-heading mb-3">
        <h2 id="notifications" tabindex="-1">Notifikasi</h2>
        @if ($unreadNotificationsCount > 0)
            <form method="post" action="{{ route('notifications.readAll') }}">
                @csrf
                <button class="btn btn-sm btn-outline-secondary">Tandai semua dibaca</button>
            </form>
        @endif
    </div>
    @forelse ($notifications as $notification)
        @php
            $data = $notification->data;
            $targetUrl = ($data['kind'] ?? null) === 'message' && isset($data['message_id'])
                ? route('messages.open', $data['message_id'])
                : ($data['url']
                ?? (isset($data['claim_id']) ? route('claims.show', $data['claim_id'])
                : (isset($data['report_id']) ? route('reports.show', $data['report_id']) : '#notifikasi')));
        @endphp
        <article class="border-bottom mb-3 pb-3">
            <div class="section-heading mb-1">
                <h3 class="mb-0">
                    <a href="{{ $targetUrl }}">{{ $data['title'] }}</a>
                    @if ($notification->read_at === null)
                        <span class="badge text-bg-danger ms-1">Baru</span>
                    @endif
                </h3>
            </div>
            <p class="mb-1">{{ $data['message'] }}</p>
            @if ($notification->type === App\Notifications\ReportFound::class)
                <a class="btn btn-sm btn-outline-secondary my-2" href="{{ route('reports.messages', [$data['report_id'], $data['finder_id']]) }}">Hubungi Penemu</a>
            @endif
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <small class="text-muted"><x-wib-time :date="$notification->created_at" /></small>
                @if ($notification->read_at === null)
                    <form method="post" action="{{ route('notifications.read', $notification->id) }}">
                        @csrf
                        @method('PATCH')
                        <button class="btn btn-sm btn-outline-secondary">Tandai dibaca</button>
                    </form>
                @else
                    <small class="text-muted">Dibaca <x-wib-time :date="$notification->read_at" /></small>
                @endif
            </div>
        </article>
    @empty
        <p class="text-muted mb-0">Belum ada notifikasi.</p>
    @endforelse
    {{ $notifications->withQueryString()->links() }}
</div>
