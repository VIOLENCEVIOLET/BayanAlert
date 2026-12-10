<?php

namespace App\Policies;

use App\Models\Report;
use App\Models\User;

class ReportPolicy
{
    public function view(User $user, Report $report): bool
    {
        if ($report->trashed()) {
            return $user->isAdmin();
        }

        return $user->isAdmin() || $report->user_id === $user->id;
    }

    public function reply(User $user, Report $report): bool
    {
        return $this->view($user, $report);
    }

    public function cancel(User $user, Report $report): bool
    {
        return ! $report->trashed()
            && ! $user->isAdmin()
            && $report->user_id === $user->id
            && $report->type === 'complaint'
            && $report->status->isOpen();
    }

    public function updateStatus(User $user, Report $report): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Report $report): bool
    {
        return $user->isAdmin();
    }

    public function restore(User $user, Report $report): bool
    {
        return $user->isAdmin();
    }
}
