<?php

namespace App\Http\Requests\Auth;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class UpdatePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', Password::min(8), 'confirmed', 'different:current_password'],
        ];

        if ($this->user()->security_question) {
            $rules['security_answer'] = [
                'required', 'string',
                function (string $attribute, mixed $value, Closure $fail) {
                    if (! $this->user()->hasSecurityAnswer((string) $value)) {
                        $fail('The security answer does not match our records.');
                    }
                },
            ];
        }

        return $rules;
    }
}
