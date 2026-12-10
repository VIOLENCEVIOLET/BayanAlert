<?php

namespace App\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;
use Illuminate\View\Component;

class NotificationBell extends Component
{
    public int $unreadCount;

    /** @var Collection<int, DatabaseNotification> */
    public Collection $notifications;

    public function __construct()
    {
        $user = auth()->user();
        $this->unreadCount = $user ? $user->unreadNotifications()->count() : 0;
        $this->notifications = $user ? $user->notifications()->limit(8)->get() : collect();
    }

    public function render(): View
    {
        return view('components.notification-bell');
    }
}
