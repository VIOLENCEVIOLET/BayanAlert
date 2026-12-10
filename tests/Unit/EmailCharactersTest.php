<?php

namespace Tests\Unit;

use App\Rules\EmailCharacters;
use PHPUnit\Framework\TestCase;

class EmailCharactersTest extends TestCase
{
    private function passes(string $value): bool
    {
        $failed = false;

        (new EmailCharacters)->validate('email', $value, function () use (&$failed) {
            $failed = true;
        });

        return ! $failed;
    }

    public function test_allowed_characters_pass(): void
    {
        $this->assertTrue($this->passes('user.name_tag-1@example.com'));
        $this->assertTrue($this->passes('JUAN@EXAMPLE.PH'));
    }

    public function test_disallowed_characters_fail(): void
    {
        foreach ([
            "o'brien@example.com",      // apostrophe
            'user%tag@example.com',     // percent
            'user+tag@example.com',     // plus
            'user,tag@example.com',     // comma
            'user<tag@example.com',     // angle bracket
            'user>tag@example.com',
            'user:tag@example.com',     // colon
            'user"tag@example.com',     // double quote
            'user name@example.com',    // space
            'user!#$@example.com',
        ] as $value) {
            $this->assertFalse($this->passes($value), "Expected [$value] to be rejected");
        }
    }
}
