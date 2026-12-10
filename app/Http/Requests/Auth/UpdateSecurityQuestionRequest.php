<?php

namespace App\Http\Requests\Auth;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSecurityQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $hasQuestion = (bool) $this->user()->security_question;

        return [
            'old_answer' => [
                $hasQuestion ? 'required' : 'nullable', 'string',
                function (string $attribute, mixed $value, Closure $fail) {
                    if ($this->user()->security_question && ! $this->user()->hasSecurityAnswer((string) $value)) {
                        $fail('The answer to your current security question is incorrect.');
                    }
                },
            ],
            'security_question' => ['required', Rule::in(array_keys(config('bayanalert.security_questions')))],
            'security_answer' => ['required', 'string', 'min:2', 'max:255'],
        ];
    }
}
