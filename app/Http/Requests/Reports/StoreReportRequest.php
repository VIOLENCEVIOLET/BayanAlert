<?php

namespace App\Http\Requests\Reports;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $categoryInput = (string) $this->input('category', '');
        $isOther = $categoryInput === 'Other';
        $specificComplaints = config('bayanalert.specific_complaints', [])[$categoryInput] ?? [];

        return [
            'category' => ['required', Rule::in(config('bayanalert.categories'))],
            'subject' => [
                Rule::requiredIf(! $isOther), 'nullable', 'string', 'max:140',
                ...(! $isOther ? [Rule::in($specificComplaints)] : []),
            ],
            'other_subject' => [Rule::requiredIf($isOther), 'nullable', 'string', 'max:140'],
            'description' => ['required', 'string', 'max:4000'],
            'barangay' => ['required', Rule::in([...config('bayanalert.barangays'), 'Other'])],
            'other_barangay' => [Rule::requiredIf(fn () => $this->input('barangay') === 'Other'), 'nullable', 'string', 'max:100'],
            'municipality' => ['required', Rule::in([...config('bayanalert.municipalities'), 'Other'])],
            'other_municipality' => [Rule::requiredIf(fn () => $this->input('municipality') === 'Other'), 'nullable', 'string', 'max:100'],
            'purok' => ['nullable', 'string', 'max:100'],
            'landmark' => ['nullable', Rule::in([...config('bayanalert.landmarks'), 'Other'])],
            'other_landmark' => [Rule::requiredIf(fn () => $this->input('landmark') === 'Other'), 'nullable', 'string', 'max:180'],
            'photos' => ['nullable', 'array', 'max:4'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'is_anonymous' => ['nullable', 'boolean'],
            'wants_sms_updates' => ['nullable', 'boolean'],
        ];
    }

    public function isOtherCategory(): bool
    {
        return $this->input('category') === 'Other';
    }

    public function resolvedSubject(): string
    {
        return $this->isOtherCategory()
            ? trim((string) $this->validated('other_subject'))
            : (string) $this->validated('subject');
    }

    public function resolvedPriority(): string
    {
        if ($this->isOtherCategory()) {
            return 'medium';
        }

        return config('bayanalert.specific_complaint_priorities.'.$this->validated('category').'.'.$this->resolvedSubject())
            ?? 'medium';
    }
}
