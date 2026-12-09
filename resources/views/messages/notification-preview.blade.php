<div class="notification-panel-preview" data-notification-preview="{{ $unreadNotificationsCount }}">
    @if ($unreadNotificationsCount > 0)
        <form class="notification-panel-read-all" method="post" action="{{ route('notifications.readAll') }}">
            @csrf
            <button class="btn btn-sm btn-outline-secondary" type="submit">Tandai semua dibaca</button>
        </form>
    @endif
    <div class="notification-panel-list">
        @include('messages.notification-items', ['compact' => true])
    </div>
</div>
