<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function fakeImage(string $name = 'photo.png'): UploadedFile
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');

        return UploadedFile::fake()->createWithContent($name, $png);
    }

    public function test_profile_page_renders(): void
    {
        $this->actingAs(User::factory()->create())->get('/profile')->assertOk()->assertSee('RESIDENT RECORD');
    }

    public function test_settings_page_renders(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/settings')
            ->assertOk()
            ->assertSee('Default report preferences')
            ->assertSee('Change password')
            ->assertSee('Security question');
    }

    public function test_resident_can_change_password_with_security_answer(): void
    {
        $user = User::factory()->create(['password' => 'old-password']);

        $this->actingAs($user)->put('/settings/password', [
            'current_password' => 'old-password',
            'security_answer' => 'Regular Show',
            'password' => 'new-password-1',
            'password_confirmation' => 'new-password-1',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('new-password-1', $user->fresh()->password));
    }

    public function test_password_change_requires_the_current_password(): void
    {
        $user = User::factory()->create(['password' => 'old-password']);

        $this->actingAs($user)->put('/settings/password', [
            'current_password' => 'wrong-password',
            'security_answer' => 'Regular Show',
            'password' => 'new-password-1',
            'password_confirmation' => 'new-password-1',
        ])->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }

    public function test_password_change_requires_the_correct_security_answer(): void
    {
        $user = User::factory()->create(['password' => 'old-password']);

        $this->actingAs($user)->put('/settings/password', [
            'current_password' => 'old-password',
            'security_answer' => 'wrong answer',
            'password' => 'new-password-1',
            'password_confirmation' => 'new-password-1',
        ])->assertSessionHasErrors('security_answer');

        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }

    public function test_security_question_change_requires_the_old_answer(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put('/settings/security-question', [
            'old_answer' => 'wrong answer',
            'security_question' => 'elementary_school',
            'security_answer' => 'Talon Elementary School',
        ])->assertSessionHasErrors('old_answer');

        $this->assertSame('favorite_cartoon', $user->fresh()->security_question);
    }

    public function test_security_question_can_be_changed_with_the_old_answer(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put('/settings/security-question', [
            'old_answer' => 'regular show',
            'security_question' => 'elementary_school',
            'security_answer' => 'Talon Elementary School',
        ])->assertSessionHasNoErrors();

        $fresh = $user->fresh();
        $this->assertSame('elementary_school', $fresh->security_question);
        $this->assertTrue($fresh->hasSecurityAnswer('Talon Elementary School'));
    }

    public function test_preferences_are_saved(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put('/settings/preferences', [
            'default_is_anonymous' => '1',
            'notify_replies' => '1',
        ])->assertSessionHasNoErrors();

        $fresh = $user->fresh();
        $this->assertTrue($fresh->default_is_anonymous);
        $this->assertFalse($fresh->default_wants_sms_updates);
        $this->assertFalse($fresh->notify_status_changes);
        $this->assertTrue($fresh->notify_replies);
    }

    public function test_report_form_uses_saved_defaults(): void
    {
        $user = User::factory()->create(['default_is_anonymous' => true, 'default_wants_sms_updates' => true]);

        $response = $this->actingAs($user)->get('/reports/create');

        $this->assertSame(['is_anonymous' => true, 'wants_sms_updates' => true], $response->viewData('defaults'));
    }

    public function test_avatar_can_be_uploaded_and_viewed(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $this->actingAs($user)->post('/profile/avatar', ['avatar' => $this->fakeImage()])
            ->assertSessionHasNoErrors();

        $this->assertNotNull($user->fresh()->avatar_path);
        $this->actingAs($user)->get('/profile/avatar')->assertOk();
    }

    public function test_identity_document_can_be_replaced_and_viewed_by_owner(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $this->actingAs($user)->post('/profile/identity-document', ['valid_id_photo' => $this->fakeImage('id.png')])
            ->assertSessionHasNoErrors();

        $this->assertNotNull($user->fresh()->valid_id_photo_path);
        $this->actingAs($user)->get('/profile/identity-document')->assertOk();
    }

    public function test_avatar_route_404s_without_an_uploaded_photo(): void
    {
        $this->actingAs(User::factory()->create())->get('/profile/avatar')->assertNotFound();
    }
}
