<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePreferencesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'default_is_anonymous' => ['sometimes', 'boolean'],
            'default_wants_sms_updates' => ['sometimes', 'boolean'],
            'notify_status_changes' => ['sometimes', 'boolean'],
            'notify_replies' => ['sometimes', 'boolean'],
        ];
    }
}
