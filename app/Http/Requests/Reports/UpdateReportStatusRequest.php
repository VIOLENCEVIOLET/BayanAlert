<?php

namespace App\Http\Requests\Reports;

use App\Enums\ReportPriority;
use App\Enums\ReportStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateReportStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('updateStatus', $this->route('report'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(ReportStatus::class)],
            'priority' => ['required', Rule::enum(ReportPriority::class)],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
