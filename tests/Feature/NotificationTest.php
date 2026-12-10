<?php

namespace Tests\Feature;

use App\Enums\ReportPriority;
use App\Enums\ReportStatus;
use App\Models\Report;
use App\Models\User;
use App\Notifications\ReportStatusChanged;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    private function notifyUser(User $user, Report $report): void
    {
        $user->notify(new ReportStatusChanged($report, ReportStatus::AwaitingReview, ReportPriority::Medium));
    }

    public function test_unread_count_endpoint(): void
    {
        $user = User::factory()->create();
        $this->notifyUser($user, Report::factory()->for($user)->create());

        $this->actingAs($user)
            ->getJson('/notifications/unread-count')
            ->assertOk()
            ->assertJson(['count' => 1]);
    }

    public function test_mark_all_read(): void
    {
        $user = User::factory()->create();
        $this->notifyUser($user, Report::factory()->for($user)->create());

        $this->actingAs($user)->post('/notifications/read-all')->assertRedirect();
        $this->assertSame(0, $user->unreadNotifications()->count());
    }

    public function test_opening_a_notification_marks_it_read_and_redirects(): void
    {
        $user = User::factory()->create();
        $report = Report::factory()->for($user)->create();
        $this->notifyUser($user, $report);

        $notification = $user->notifications()->first();

        $this->actingAs($user)
            ->get("/notifications/{$notification->id}")
            ->assertRedirect(route('reports.show', $report));

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_notifications_page_renders(): void
    {
        $user = User::factory()->create();
        $this->notifyUser($user, Report::factory()->for($user)->create());

        $this->actingAs($user)
            ->get('/notifications')
            ->assertOk()
            ->assertSee('Report updated');
    }

    public function test_a_notification_can_be_deleted_individually(): void
    {
        $user = User::factory()->create();
        $this->notifyUser($user, Report::factory()->for($user)->create());
        $notification = $user->notifications()->first();

        $this->actingAs($user)->delete("/notifications/{$notification->id}")->assertRedirect();

        $this->assertDatabaseMissing('notifications', ['id' => $notification->id]);
    }

    public function test_all_notifications_can_be_cleared(): void
    {
        $user = User::factory()->create();
        $this->notifyUser($user, Report::factory()->for($user)->create());
        $this->notifyUser($user, Report::factory()->for($user)->create());

        $this->actingAs($user)->delete('/notifications')->assertRedirect();

        $this->assertSame(0, $user->notifications()->count());
    }

    public function test_clearing_without_notifications_reports_an_error(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->delete('/notifications')->assertSessionHasErrors('notifications');
    }

    public function test_a_user_cannot_delete_another_users_notification(): void
    {
        $owner = User::factory()->create();
        $this->notifyUser($owner, Report::factory()->for($owner)->create());
        $notification = $owner->notifications()->first();

        $this->actingAs(User::factory()->create())
            ->delete("/notifications/{$notification->id}")
            ->assertNotFound();

        $this->assertDatabaseHas('notifications', ['id' => $notification->id]);
    }
}
