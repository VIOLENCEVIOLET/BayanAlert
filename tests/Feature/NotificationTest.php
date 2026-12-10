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
}
