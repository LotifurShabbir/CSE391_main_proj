<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

/** Audit log page: HQ sees everything, a manager only their own store, staff nothing. */
class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    public function test_hq_sees_every_entry(): void
    {
        $this->actingAs($this->user('hq@inventory.test'))
            ->get('/audit-logs')
            ->assertOk()
            ->assertViewHas('logs', fn (LengthAwarePaginator $logs) => $logs->total() === AuditLog::count());
    }

    public function test_manager_sees_only_their_own_stores_entries(): void
    {
        $dhk = Store::where('store_code', 'DHK')->firstOrFail();
        $this->assertTrue(AuditLog::where('store_id', '!=', $dhk->id)->exists(), 'Seed data should include other stores.');

        $this->actingAs($this->user('manager.dhk@inventory.test'))
            ->get('/audit-logs?search=&action=')
            ->assertOk()
            ->assertViewHas('logs', function (LengthAwarePaginator $logs) use ($dhk) {
                $expected = AuditLog::where('store_id', $dhk->id)
                    ->orWhereHas('asset', fn ($asset) => $asset->where('store_id', $dhk->id))
                    ->count();

                return $logs->total() === $expected
                    && $logs->getCollection()->every(fn (AuditLog $log) => $log->store_id === $dhk->id || $log->asset?->store_id === $dhk->id);
            });
    }

    public function test_manager_cannot_widen_the_scope_with_the_store_filter(): void
    {
        $ctg = Store::where('store_code', 'CTG')->firstOrFail();

        $this->actingAs($this->user('manager.dhk@inventory.test'))
            ->get('/audit-logs?store='.$ctg->id)
            ->assertOk()
            ->assertViewHas('logs', fn (LengthAwarePaginator $logs) => $logs->getCollection()->every(fn (AuditLog $log) => $log->store_id !== $ctg->id));
    }

    public function test_filters_by_action_type(): void
    {
        $this->actingAs($this->user('hq@inventory.test'))
            ->get('/audit-logs?action=asset.created')
            ->assertOk()
            ->assertViewHas('logs', fn (LengthAwarePaginator $logs) => $logs->total() === AuditLog::where('action_type', 'asset.created')->count()
                && $logs->getCollection()->every(fn (AuditLog $log) => $log->action_type === 'asset.created'));
    }

    public function test_actions_show_readable_labels_but_filter_on_the_raw_type(): void
    {
        $this->assertSame(['label' => 'Asset loaned', 'tone' => 'warn'], AuditLog::describeAction('loan.created'));
        $this->assertSame(['label' => 'Stock count done', 'tone' => 'muted'], AuditLog::describeAction('stock.count_done'));

        $this->actingAs($this->user('hq@inventory.test'))
            ->get('/audit-logs')
            ->assertOk()
            ->assertSee('Asset loaned')
            ->assertSee('<option value="loan.created"', false)
            ->assertDontSee('<code class="action-code">loan.created</code>', false);
    }

    public function test_staff_get_403(): void
    {
        $staff = $this->user('staff.dhk@inventory.test');

        $this->actingAs($staff)->get('/audit-logs')->assertForbidden();
        $this->actingAs($staff)->get('/audit-logs/export')->assertForbidden();
    }

    public function test_export_downloads_the_scoped_list_as_csv(): void
    {
        $response = $this->actingAs($this->user('manager.ctg@inventory.test'))->get('/audit-logs/export');

        $response->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->assertDownload('audit_logs_'.now()->format('Y-m-d').'.csv');

        $csv = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBFDate,Action,Store", $csv);
        $this->assertStringContainsString('CTG', $csv);
        $this->assertStringNotContainsString(',DHK,', $csv);
    }
}
