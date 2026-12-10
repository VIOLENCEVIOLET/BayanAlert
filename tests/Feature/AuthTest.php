<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function fakeIdPhoto(): UploadedFile
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');

        return UploadedFile::fake()->createWithContent('id.png', $png);
    }

    /** @return array<string, mixed> */
    private function registrationPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Test User',
            'address' => 'Purok 1, Talon',
            'email' => 'test.user@example.com',
            'security_question' => 'favorite_cartoon',
            'security_answer' => 'Regular Show',
            'password' => 'secret-pass',
            'password_confirmation' => 'secret-pass',
            'valid_id_photo' => $this->fakeIdPhoto(),
        ], $overrides);
    }

    public function test_login_screen_renders(): void
    {
        $this->get('/login')->assertOk()->assertSee('Sign in');
    }

    public function test_resident_can_login(): void
    {
        $user = User::factory()->create(['password' => 'secret-pass']);

        $this->post('/login', ['email' => $user->email, 'password' => 'secret-pass'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_is_redirected_to_admin_console(): void
    {
        $admin = User::factory()->admin()->create(['password' => 'secret-pass']);

        $this->post('/login', ['email' => $admin->email, 'password' => 'secret-pass'])
            ->assertRedirect(route('admin.index'));
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        $user = User::factory()->create();

        $this->from('/login')
            ->post('/login', ['email' => $user->email, 'password' => 'wrong-password'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_is_throttled_after_repeated_failures(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->from('/login')->post('/login', ['email' => 'nobody@example.com', 'password' => 'wrong']);
        }

        $this->from('/login')->post('/login', ['email' => 'nobody@example.com', 'password' => 'wrong']);

        $this->assertStringContainsString('Too many login attempts', session('errors')->first('email'));
    }

    public function test_registration_rejects_disallowed_email_characters(): void
    {
        Storage::fake('local');

        $this->post('/register', $this->registrationPayload(['email' => "o'brien@example.com"]))
            ->assertSessionHasErrors('email');

        $this->assertDatabaseMissing('users', ['name' => 'Test User']);
    }

    public function test_registration_normalizes_email_to_lowercase(): void
    {
        Storage::fake('local');

        $this->post('/register', $this->registrationPayload(['email' => 'Test.User@Example.COM']))
            ->assertRedirect(route('login'));

        $this->assertDatabaseHas('users', ['email' => 'test.user@example.com']);
        $this->assertGuest();
    }

    public function test_registration_is_pending_until_an_admin_approves_it(): void
    {
        Storage::fake('local');

        $this->post('/register', $this->registrationPayload())
            ->assertRedirect(route('login'))
            ->assertSessionHas('account_pending', true);

        $user = User::where('email', 'test.user@example.com')->first();
        $this->assertSame('pending', $user->account_status);
        $this->assertGuest();

        $this->post('/login', ['email' => 'test.user@example.com', 'password' => 'secret-pass'])
            ->assertSessionHasErrors(['email' => 'Your account is still under review. An administrator must approve it before you can sign in.']);

        $user->update(['account_status' => 'approved']);
        $this->post('/login', ['email' => 'test.user@example.com', 'password' => 'secret-pass'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_rejected_accounts_cannot_sign_in(): void
    {
        $user = User::factory()->create(['password' => 'secret-pass', 'account_status' => 'rejected']);

        $this->post('/login', ['email' => $user->email, 'password' => 'secret-pass'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_registration_requires_a_security_question(): void
    {
        Storage::fake('local');

        $payload = $this->registrationPayload();
        unset($payload['security_question'], $payload['security_answer']);

        $this->post('/register', $payload)
            ->assertSessionHasErrors(['security_question', 'security_answer']);
    }

    public function test_registration_stores_a_normalized_hashed_security_answer(): void
    {
        Storage::fake('local');

        $this->post('/register', $this->registrationPayload(['security_answer' => 'Regular Show!']));

        $user = User::where('email', 'test.user@example.com')->first();
        $this->assertSame('favorite_cartoon', $user->security_question);
        $this->assertTrue($user->hasSecurityAnswer('  regular   show '));
        $this->assertFalse($user->hasSecurityAnswer('Adventure Time'));
    }

    public function test_profile_update_rejects_disallowed_email_characters(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put('/profile', [
                'name' => $user->name,
                'address' => 'Purok 2, Talon',
                'email' => 'bad%chars@example.com',
            ])
            ->assertSessionHasErrors('email');
    }

    public function test_resident_can_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_login_page_is_not_cached(): void
    {
        $this->get('/login')->assertOk()->assertHeader('Pragma', 'no-cache');
    }

    public function test_signed_in_user_is_redirected_away_from_login(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/login')
            ->assertRedirect(route('dashboard'));
    }

    public function test_forgot_password_reports_unknown_accounts(): void
    {
        $this->post('/forgot-password', ['email' => 'nobody@example.com'])
            ->assertSessionHasErrors(['email' => 'Account not found. Check the email address and try again.']);
    }

    public function test_forgot_password_shows_the_security_question_for_known_accounts(): void
    {
        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email])
            ->assertRedirect(route('password.reset'));

        $this->get('/reset-password')
            ->assertOk()
            ->assertSee('What is your favorite cartoon growing up?');
    }

    public function test_password_can_be_reset_with_the_security_answer(): void
    {
        $user = User::factory()->create();

        $this->withSession(['password_reset_email' => $user->email])
            ->post('/reset-password', [
                'security_answer' => 'regular show',
                'password' => 'brand-new-pass',
                'password_confirmation' => 'brand-new-pass',
            ])
            ->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('brand-new-pass', $user->fresh()->password));
    }

    public function test_password_reset_rejects_a_wrong_security_answer(): void
    {
        $user = User::factory()->create();

        $this->withSession(['password_reset_email' => $user->email])
            ->post('/reset-password', [
                'security_answer' => 'wrong answer',
                'password' => 'brand-new-pass',
                'password_confirmation' => 'brand-new-pass',
            ])
            ->assertSessionHasErrors('security_answer');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }
}
