<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => strtolower(fake()->unique()->safeEmail()),
            'phone' => null,
            'address' => fake()->streetAddress().', Talon, Amadeo, Cavite',
            'valid_id_photo_path' => null,
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => 'resident',
            'account_status' => 'approved',
            'security_question' => 'favorite_cartoon',
            'security_answer' => 'Regular Show',
            'default_is_anonymous' => false,
            'default_wants_sms_updates' => false,
            'notify_status_changes' => true,
            'notify_replies' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function admin(): static
    {
        return $this->state(['role' => 'admin']);
    }

    public function pending(): static
    {
        return $this->state(['account_status' => 'pending']);
    }

    public function unverified(): static
    {
        return $this->state(['email_verified_at' => null]);
    }
}
