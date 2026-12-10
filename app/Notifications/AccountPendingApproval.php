<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Notification;

class AccountPendingApproval extends Notification
{
    public function __construct(public User $account) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'New account awaiting approval',
            'message' => $this->account->name.' ('.$this->account->email.') registered and needs review.',
            'url' => route('admin.index').'#approvals',
            'kind' => 'approval',
        ];
    }
}
