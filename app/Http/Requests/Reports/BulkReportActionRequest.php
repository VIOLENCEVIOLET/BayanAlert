<?php

namespace App\Http\Requests\Reports;

use App\Enums\ReportStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BulkReportActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'action' => ['required', Rule::in([
                ReportStatus::InProgress->value,
                ReportStatus::Resolved->value,
                ReportStatus::Cancelled->value,
                'delete',
            ])],
            'report_ids' => ['required', 'array', 'min:1'],
            'report_ids.*' => ['integer', 'exists:reports,id'],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function actionStatus(): ?ReportStatus
    {
        return $this->validated('action') === 'delete'
            ? null
            : ReportStatus::from($this->validated('action'));
    }

    public function isDelete(): bool
    {
        return $this->validated('action') === 'delete';
    }
}
