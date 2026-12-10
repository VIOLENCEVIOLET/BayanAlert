<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\User;
use App\Notifications\ReportReplied;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class MessageTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_and_staff_can_exchange_messages(): void
    {
        Notification::fake();
        $resident = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $report = Report::factory()->for($resident)->create();

        $this->actingAs($resident)
            ->post("/reports/{$report->id}/messages", ['body' => 'Any update on this?'])
            ->assertRedirect();

        $this->assertDatabaseHas('report_messages', ['report_id' => $report->id, 'body' => 'Any update on this?']);

        $this->actingAs($admin)
            ->post("/reports/{$report->id}/messages", ['body' => 'We are checking it now.'])
            ->assertRedirect();

        Notification::assertSentTo($resident, ReportReplied::class);
    }

    public function test_another_resident_cannot_message_a_report(): void
    {
        $report = Report::factory()->create();

        $this->actingAs(User::factory()->create())
            ->post("/reports/{$report->id}/messages", ['body' => 'Not mine'])
            ->assertForbidden();
    }

    public function test_message_body_is_required(): void
    {
        $resident = User::factory()->create();
        $report = Report::factory()->for($resident)->create();

        $this->actingAs($resident)
            ->post("/reports/{$report->id}/messages", ['body' => ''])
            ->assertSessionHasErrors('body');
    }
}
