<?php

namespace App\Http\Requests\Reports;

class AdminReportFilterRequest extends ReportFilterRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'search' => ['nullable', 'string', 'max:120'],
            'trashed' => ['nullable', 'boolean'],
        ];
    }
}
