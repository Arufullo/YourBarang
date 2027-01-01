<div class="notification-panel-preview" data-notification-preview="{{ $unreadNotificationsCount }}">
    <div class="notification-panel-list">
        @include('messages.notification-items', ['compact' => true])
    </div>
</div>
