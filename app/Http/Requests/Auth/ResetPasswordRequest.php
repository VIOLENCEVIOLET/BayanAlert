<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class ResetPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'security_answer' => [
                'required', 'string',
                function (string $attribute, mixed $value, Closure $fail) {
                    $user = $this->resetUser();

                    if (! $user || ! $user->hasSecurityAnswer((string) $value)) {
                        $fail('That answer does not match our records.');
                    }
                },
            ],
            'password' => ['required', 'string', Password::min(8), 'confirmed'],
        ];
    }

    public function resetUser(): ?User
    {
        $email = $this->session()->get('password_reset_email');

        return $email ? User::where('email', $email)->first() : null;
    }
}
