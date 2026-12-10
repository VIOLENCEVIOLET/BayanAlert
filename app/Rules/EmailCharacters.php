<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class EmailCharacters implements ValidationRule
{
    public const PATTERN = '/^[A-Za-z0-9@._\-]+$/';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $value === '') {
            return;
        }

        if (! preg_match(self::PATTERN, $value)) {
            $fail('The :attribute may only contain letters, numbers, and the characters @ . _ -');
        }
    }
}
