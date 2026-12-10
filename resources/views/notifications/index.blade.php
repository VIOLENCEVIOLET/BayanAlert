@extends('layouts.app')
@section('title', 'Notifications')
@section('pageTitle', 'Notifications')
@section('content')
<div class="page-intro">
    <div><span class="eyebrow">YOUR UPDATES</span><h2>Notifications</h2><p>Status changes, replies, and new reports appear here.</p></div>
    <div class="page-intro-actions">
        @if (auth()->user()->unreadNotifications()->count())
            <form action="{{ route('notifications.read-all') }}" method="POST">@csrf<button class="button button-outline" type="submit">Mark all as read</button></form>
        @endif
        @if ($notifications->total() > 0)
            <form action="{{ route('notifications.clear') }}" method="POST" data-confirm="Clear all your notifications? This cannot be undone.">
                @csrf
                @method('DELETE')
                <button class="button button-danger" type="submit">@include('partials.trash-icon') Clear all</button>
            </form>
        @endif
    </div>
</div>
<section class="panel">
    @if ($notifications->isEmpty())
        <div class="empty-state"><span class="empty-icon">◍</span><h3>No notifications yet</h3><p>When a report changes status or someone replies, you will see it here.</p></div>
    @else
        <ul class="notification-list">
            @foreach ($notifications as $notification)
                <li class="notification-row {{ $notification->read_at ? '' : 'unread' }}">
                    <a class="notification-link" href="{{ route('notifications.open', $notification->id) }}">
                        <span class="notification-title">{{ $notification->data['title'] ?? 'Notification' }}</span>
                        <span class="notification-text">{{ $notification->data['message'] ?? '' }}</span>
                        <span class="notification-time">{{ $notification->created_at->format('M j, Y · g:i A') }}</span>
                    </a>
                    <form class="notification-delete" action="{{ route('notifications.destroy', $notification->id) }}" method="POST" data-confirm="Delete this notification?">
                        @csrf
                        @method('DELETE')
                        <button class="icon-button" type="submit" aria-label="Delete notification">@include('partials.trash-icon')</button>
                    </form>
                </li>
            @endforeach
        </ul>
        <div class="pagination-wrap">{{ $notifications->links() }}</div>
    @endif
</section>
@endsection
