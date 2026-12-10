<?php

namespace App\Notifications;

use App\Enums\ReportPriority;
use App\Enums\ReportStatus;
use App\Models\Report;
use Illuminate\Notifications\Notification;

class ReportStatusChanged extends Notification
{
    public function __construct(
        public Report $report,
        public ?ReportStatus $oldStatus = null,
        public ?ReportPriority $oldPriority = null,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $changes = [];

        if ($this->oldStatus !== $this->report->status) {
            $changes[] = 'Status: '.$this->report->status->label();
        }

        if ($this->oldPriority !== $this->report->priority) {
            $changes[] = 'Priority: '.$this->report->priority->label();
        }

        return [
            'title' => 'Report updated',
            'message' => $this->report->reference_code.' · '.implode(' · ', $changes),
            'url' => route('reports.show', $this->report),
            'report_id' => $this->report->id,
            'kind' => 'status',
        ];
    }
}
