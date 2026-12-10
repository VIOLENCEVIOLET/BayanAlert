<?php

namespace Tests\Feature;

use App\Enums\ReportStatus;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_resident_cannot_access_admin_console(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
    }

    public function test_admin_console_renders_sections(): void
    {
        Report::factory()->urgent()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin')
            ->assertOk()
            ->assertSee('Monthly intake')
            ->assertSee('NEEDS ATTENTION')
            ->assertSee('Filed report records');
    }

    public function test_admin_bulk_action_updates_reports(): void
    {
        $admin = User::factory()->admin()->create();
        $reports = Report::factory()->count(2)->create();

        $this->actingAs($admin)->patch('/admin/reports/bulk', [
            'action' => 'resolved',
            'report_ids' => $reports->pluck('id')->all(),
            'note' => 'Cleared in bulk.',
        ])->assertRedirect();

        $reports->each(function (Report $report) {
            $this->assertSame(ReportStatus::Resolved, $report->fresh()->status);
            $this->assertDatabaseHas('report_updates', ['report_id' => $report->id, 'note' => 'Cleared in bulk.']);
        });
    }

    public function test_admin_can_soft_delete_and_restore_report(): void
    {
        $admin = User::factory()->admin()->create();
        $report = Report::factory()->create();

        $this->actingAs($admin)->delete("/admin/reports/{$report->id}")->assertRedirect();
        $this->assertSoftDeleted($report);

        $this->actingAs($admin)->get('/admin?trashed=1')->assertOk()->assertSee($report->reference_code);

        $this->actingAs($admin)->patch("/admin/reports/{$report->id}/restore")->assertRedirect();
        $this->assertNotSoftDeleted($report);
    }

    public function test_deleted_report_is_hidden_from_its_resident(): void
    {
        $resident = User::factory()->create();
        $report = Report::factory()->for($resident)->create();
        $report->delete();

        $this->actingAs($resident)->get("/reports/{$report->id}")->assertNotFound();
    }

    public function test_csv_export_streams_the_archive(): void
    {
        $admin = User::factory()->admin()->create();
        Report::factory()->create(['subject' => 'CSV Test Entry']);

        $response = $this->actingAs($admin)->get('/admin/reports/export?status=awaiting_review');

        $response->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $content = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString('Reference,"Report type"', $content);
        $this->assertStringContainsString('CSV Test Entry', $content);
    }

    public function test_invalid_date_range_is_rejected(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin?date_from=2026-12-09&date_to=2026-01-01')
            ->assertSessionHasErrors('date_to');
    }

    public function test_needs_attention_scope_includes_urgent_and_stale_reports(): void
    {
        $urgentOpen = Report::factory()->urgent()->create();
        $staleAwaiting = Report::factory()->create(['created_at' => now()->subDays(5)]);
        $urgentResolved = Report::factory()->urgent()->resolved()->create();
        $freshLow = Report::factory()->create(['priority' => 'low']);

        $ids = Report::needsAttention()->pluck('id');

        $this->assertTrue($ids->contains($urgentOpen->id));
        $this->assertTrue($ids->contains($staleAwaiting->id));
        $this->assertFalse($ids->contains($urgentResolved->id));
        $this->assertFalse($ids->contains($freshLow->id));
    }

    public function test_priority_sort_puts_urgent_first(): void
    {
        Report::factory()->create(['priority' => 'low', 'subject' => 'Low one']);
        Report::factory()->urgent()->create(['subject' => 'Urgent one']);
        Report::factory()->create(['priority' => 'medium', 'subject' => 'Medium one']);

        $subjects = Report::sorted('priority')->pluck('subject')->all();

        $this->assertSame(['Urgent one', 'Medium one', 'Low one'], $subjects);
    }

    public function test_default_order_puts_urgent_then_stale_reports_first(): void
    {
        Report::factory()->create(['subject' => 'Fresh', 'created_at' => now()->subDay()]);
        Report::factory()->create(['subject' => 'Stale', 'created_at' => now()->subDays(20)]);
        Report::factory()->urgent()->create(['subject' => 'Urgent', 'created_at' => now()->subDays(30)]);

        $this->assertSame(['Urgent', 'Stale', 'Fresh'], Report::sorted(null)->pluck('subject')->all());
    }

    public function test_age_tiers_follow_filing_date(): void
    {
        $fresh = Report::factory()->create(['created_at' => now()->subDays(2)]);
        $warning = Report::factory()->create(['created_at' => now()->subDays(10)]);
        $stale = Report::factory()->create(['created_at' => now()->subDays(20)]);
        $resolved = Report::factory()->resolved()->create(['created_at' => now()->subDays(20)]);

        $this->assertSame('fresh', $fresh->ageTier());
        $this->assertSame('warning', $warning->ageTier());
        $this->assertSame('stale', $stale->ageTier());
        $this->assertNull($resolved->ageTier());
    }

    public function test_admin_can_approve_a_pending_account(): void
    {
        $admin = User::factory()->admin()->create();
        $pending = User::factory()->pending()->create(['name' => 'Pending Person']);

        $this->actingAs($admin)->get('/admin')
            ->assertOk()
            ->assertSee('ACCOUNT APPROVALS')
            ->assertSee('Pending Person');

        $this->actingAs($admin)->patch("/admin/users/{$pending->id}/approve")->assertRedirect();

        $this->assertSame('approved', $pending->fresh()->account_status);
    }

    public function test_admin_can_reject_a_pending_account(): void
    {
        $admin = User::factory()->admin()->create();
        $pending = User::factory()->pending()->create();

        $this->actingAs($admin)->patch("/admin/users/{$pending->id}/reject")->assertRedirect();

        $this->assertSame('rejected', $pending->fresh()->account_status);
    }

    public function test_admin_bulk_delete_moves_reports_to_the_deleted_archive(): void
    {
        $admin = User::factory()->admin()->create();
        $reports = Report::factory()->count(2)->create();

        $this->actingAs($admin)->patch('/admin/reports/bulk', [
            'action' => 'delete',
            'report_ids' => $reports->pluck('id')->all(),
        ])->assertRedirect();

        $reports->each(fn (Report $report) => $this->assertSoftDeleted($report));
    }

    public function test_page_selector_appears_when_there_are_multiple_pages(): void
    {
        $admin = User::factory()->admin()->create();
        Report::factory()->count(12)->create();

        $this->actingAs($admin)->get('/admin')
            ->assertOk()
            ->assertSee('id="pageSelect-admin"', false)
            ->assertSee('1 of 2');

        $this->actingAs($admin)->get('/admin?page=2')->assertOk();
    }
}
