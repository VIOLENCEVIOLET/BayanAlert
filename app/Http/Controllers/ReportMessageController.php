<?php

namespace App\Http\Controllers;

use App\Http\Requests\Reports\StoreReportMessageRequest;
use App\Models\Report;
use App\Models\User;
use App\Notifications\ReportReplied;
use Illuminate\Http\RedirectResponse;

class ReportMessageController extends Controller
{
    public function store(StoreReportMessageRequest $request, Report $report): RedirectResponse
    {
        $message = $report->messages()->create([
            'user_id' => $request->user()->id,
            'body' => $request->validated('body'),
        ]);

        $message->load('user');

        if ($request->user()->isAdmin()) {
            if ($report->user_id !== $request->user()->id && $report->user->notify_replies) {
                $report->user->notify(new ReportReplied($report, $message));
            }
        } else {
            User::admins()->get()
                ->filter(fn (User $admin) => $admin->notify_replies)
                ->each(fn (User $admin) => $admin->notify(new ReportReplied($report, $message)));
        }

        return back()->with('success', 'Reply sent.');
    }
}
