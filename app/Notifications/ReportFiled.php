<?php

namespace App\Notifications;

use App\Models\Report;
use Illuminate\Notifications\Notification;

class ReportFiled extends Notification
{
    public function __construct(public Report $report) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'New report filed',
            'message' => $this->report->reference_code.' · '.$this->report->subject
                .' · '.$this->report->priority->label().' priority',
            'url' => route('reports.show', $this->report),
            'report_id' => $this->report->id,
            'kind' => 'new-report',
        ];
    }
}
