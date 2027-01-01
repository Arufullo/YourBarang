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
    @include('messages.notification-items')
    {{ $notifications->withQueryString()->links() }}
</div>
