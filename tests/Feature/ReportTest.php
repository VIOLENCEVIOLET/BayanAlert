<?php

namespace Tests\Feature;

use App\Enums\ReportPriority;
use App\Enums\ReportStatus;
use App\Models\Report;
use App\Models\User;
use App\Notifications\ReportStatusChanged;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_resident_can_file_report_with_auto_assigned_priority(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/reports', [
            'category' => 'Fire & Natural Hazards',
            'subject' => 'Fire or visible smoke',
            'description' => 'Smoke near the covered court.',
            'barangay' => 'Talon',
            'municipality' => 'Amadeo, Cavite',
        ])->assertRedirect();

        $report = Report::sole();
        $this->assertSame($user->id, $report->user_id);
        $this->assertSame(ReportPriority::Urgent, $report->priority);
        $this->assertSame(ReportStatus::AwaitingReview, $report->status);
        $this->assertDatabaseHas('report_updates', ['report_id' => $report->id, 'status' => 'awaiting_review']);
    }

    public function test_other_category_defaults_to_medium_priority(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/reports', [
            'category' => 'Other',
            'other_subject' => 'Stray animals near school',
            'description' => 'Several dogs roaming near the gate.',
            'barangay' => 'Talon',
            'municipality' => 'Amadeo, Cavite',
        ])->assertRedirect();

        $this->assertSame(ReportPriority::Medium, Report::sole()->priority);
    }

    public function test_report_submission_validates_required_fields(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/reports', [])
            ->assertSessionHasErrors(['category', 'subject', 'description', 'barangay', 'municipality']);
    }

    public function test_resident_only_sees_own_reports_in_history(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        Report::factory()->for($user)->create(['subject' => 'My own complaint']);
        Report::factory()->for($other)->create(['subject' => 'Someone elses complaint']);

        $this->actingAs($user)->get('/reports')
            ->assertOk()
            ->assertSee('My own complaint')
            ->assertDontSee('Someone elses complaint');
    }

    public function test_resident_cannot_view_another_users_report(): void
    {
        $report = Report::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get("/reports/{$report->id}")
            ->assertForbidden();
    }

    public function test_resident_can_cancel_own_open_report(): void
    {
        $user = User::factory()->create();
        $report = Report::factory()->for($user)->create();

        $this->actingAs($user)->patch("/reports/{$report->id}/cancel")->assertRedirect();

        $fresh = $report->fresh();
        $this->assertSame(ReportStatus::Cancelled, $fresh->status);
        $this->assertTrue($fresh->cancelled_by_resident);
    }

    public function test_resident_cannot_cancel_resolved_report(): void
    {
        $user = User::factory()->create();
        $report = Report::factory()->for($user)->resolved()->create();

        $this->actingAs($user)->patch("/reports/{$report->id}/cancel")->assertForbidden();
    }

    public function test_admin_status_update_records_history_and_notifies_resident(): void
    {
        Notification::fake();
        $resident = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $report = Report::factory()->for($resident)->create();

        $this->actingAs($admin)->patch("/admin/reports/{$report->id}/status", [
            'status' => 'in_progress',
            'priority' => 'urgent',
            'note' => 'Staff are responding.',
        ])->assertRedirect();

        $fresh = $report->fresh();
        $this->assertSame(ReportStatus::InProgress, $fresh->status);
        $this->assertSame(ReportPriority::Urgent, $fresh->priority);
        $this->assertDatabaseHas('report_updates', ['report_id' => $report->id, 'note' => 'Staff are responding.']);
        Notification::assertSentTo($resident, ReportStatusChanged::class);
    }

    public function test_status_notification_respects_the_resident_preference(): void
    {
        Notification::fake();
        $resident = User::factory()->create(['notify_status_changes' => false]);
        $admin = User::factory()->admin()->create();
        $report = Report::factory()->for($resident)->create();

        $this->actingAs($admin)->patch("/admin/reports/{$report->id}/status", [
            'status' => 'resolved',
            'priority' => 'medium',
        ])->assertRedirect();

        Notification::assertNotSentTo($resident, ReportStatusChanged::class);
    }

    public function test_photo_access_is_limited_to_owner_and_admin(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $report = Report::factory()->for($owner)->create();

        Storage::disk('local')->put('reports/evidence.png', 'fake-image-bytes');
        $photo = $report->photos()->create([
            'path' => 'reports/evidence.png',
            'original_name' => 'evidence.png',
            'mime_type' => 'image/png',
            'size' => 16,
        ]);

        $this->actingAs($owner)->get("/reports/photos/{$photo->id}")->assertOk();
        $this->actingAs($admin)->get("/reports/photos/{$photo->id}")->assertOk();
        $this->actingAs($other)->get("/reports/photos/{$photo->id}")->assertForbidden();
    }
}
