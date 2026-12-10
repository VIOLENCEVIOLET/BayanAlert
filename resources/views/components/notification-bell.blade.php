<details class="bell" data-bell data-unread-url="{{ route('notifications.unread-count') }}">
    <summary class="bell-button" aria-label="Notifications ({{ $unreadCount }} unread)">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/></svg>
        <span class="bell-badge" data-bell-badge @if ($unreadCount === 0) hidden @endif>{{ $unreadCount > 9 ? '9+' : $unreadCount }}</span>
    </summary>
    <div class="bell-panel">
        <div class="bell-head">
            <strong>Notifications</strong>
            <div class="bell-head-actions">
                @if ($unreadCount > 0)
                    <form action="{{ route('notifications.read-all') }}" method="POST">@csrf<button class="text-link" type="submit">Mark all read</button></form>
                @endif
                @if ($notifications->isNotEmpty())
                    <form action="{{ route('notifications.clear') }}" method="POST" data-confirm="Clear all your notifications? This cannot be undone.">
                        @csrf
                        @method('DELETE')
                        <button class="icon-button" type="submit" aria-label="Clear all notifications" title="Clear all notifications">@include('partials.trash-icon')</button>
                    </form>
                @endif
            </div>
        </div>
        @if ($notifications->isEmpty())
            <div class="bell-empty">You're all caught up.</div>
        @else
            <ul class="bell-list">
                @foreach ($notifications as $notification)
                    <li class="bell-item-row">
                        <a class="bell-item {{ $notification->read_at ? '' : 'unread' }}" href="{{ route('notifications.open', $notification->id) }}">
                            <span class="bell-item-title">{{ $notification->data['title'] ?? 'Notification' }}</span>
                            <span class="bell-item-text">{{ $notification->data['message'] ?? '' }}</span>
                            <span class="bell-item-time">{{ $notification->created_at->diffForHumans() }}</span>
                        </a>
                        <form class="bell-item-delete" action="{{ route('notifications.destroy', $notification->id) }}" method="POST" data-confirm="Delete this notification?">
                            @csrf
                            @method('DELETE')
                            <button class="icon-button icon-button-small" type="submit" aria-label="Delete notification">@include('partials.trash-icon')</button>
                        </form>
                    </li>
                @endforeach
            </ul>
        @endif
        <a class="bell-footer" href="{{ route('notifications.index') }}">View all notifications</a>
    </div>
</details>
