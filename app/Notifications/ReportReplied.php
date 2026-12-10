<?php

namespace App\Notifications;

use App\Models\Report;
use App\Models\ReportMessage;
use Illuminate\Notifications\Notification;

class ReportReplied extends Notification
{
    public function __construct(public Report $report, public ReportMessage $message) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'New reply on '.$this->report->reference_code,
            'message' => str($this->message->body)->limit(110)->toString(),
            'url' => route('reports.show', $this->report).'#messages',
            'report_id' => $this->report->id,
            'kind' => 'reply',
        ];
    }
}
