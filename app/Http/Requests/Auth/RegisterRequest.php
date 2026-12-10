<?php

namespace App\Http\Requests\Auth;

use App\Rules\EmailCharacters;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['required', 'string', 'max:500'],
            'valid_id_photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'email' => ['required', 'string', 'email', 'max:255', new EmailCharacters, 'unique:users,email'],
            'security_question' => ['required', Rule::in(array_keys(config('bayanalert.security_questions')))],
            'security_answer' => ['required', 'string', 'min:2', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => strtolower(trim((string) $this->input('email')))]);
    }
}
