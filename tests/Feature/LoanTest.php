<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetLoan;
use App\Models\AssetTransfer;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Loans & returns: available → on_loan → available, scoped to the manager's own store. */
class LoanTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true; // DHK-0001 available; DHK-0002 on loan to staff.dhk

    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    private function asset(string $tag): Asset
    {
        return Asset::where('asset_tag', $tag)->firstOrFail();
    }

    private function lend(Asset $asset, User $staff, array $overrides = []): array
    {
        return array_merge([
            'asset_id' => $asset->id,
            'staff_user_id' => $staff->id,
            'expected_return_date' => now()->addWeek()->toDateString(),
            'notes' => 'With charger',
        ], $overrides);
    }

    public function test_manager_loans_an_available_asset_to_their_staff(): void
    {
        $asset = $this->asset('DHK-0001');
        $staff = $this->user('staff.dhk@inventory.test');
        $manager = $this->user('manager.dhk@inventory.test');

        $this->actingAs($manager)->post('/loans', $this->lend($asset, $staff))
            ->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(Asset::STATUS_ON_LOAN, $asset->fresh()->status);
        $this->assertDatabaseHas('asset_loans', [
            'asset_id' => $asset->id,
            'store_id' => $asset->store_id,
            'staff_user_id' => $staff->id,
            'assigned_by' => $manager->id,
            'status' => AssetLoan::STATUS_ACTIVE,
            'notes' => 'With charger',
        ]);
        $this->assertTrue(AuditLog::where('action_type', 'asset.loaned')->where('asset_id', $asset->id)->exists());
    }

    public function test_returning_a_loan_makes_the_asset_available_again(): void
    {
        $asset = $this->asset('DHK-0002');
        $loan = $asset->activeLoan;

        $this->actingAs($this->user('manager.dhk@inventory.test'))
            ->post("/loans/{$loan->id}/return", ['return_condition' => 'Fair', 'notes' => 'Scratched lid'])
            ->assertRedirect()->assertSessionHasNoErrors();

        $loan->refresh();
        $this->assertSame(AssetLoan::STATUS_RETURNED, $loan->status);
        $this->assertNotNull($loan->returned_at);
        $this->assertSame('Fair', $loan->return_condition);
        $this->assertStringContainsString('Scratched lid', $loan->notes);
        $this->assertSame(Asset::STATUS_AVAILABLE, $asset->fresh()->status);
        $this->assertTrue(AuditLog::where('action_type', 'asset.returned')->where('asset_id', $asset->id)->exists());
    }

    public function test_a_returned_loan_cannot_be_returned_twice(): void
    {
        $loan = $this->asset('DHK-0002')->activeLoan;
        $manager = $this->user('manager.dhk@inventory.test');

        $this->actingAs($manager)->post("/loans/{$loan->id}/return", ['return_condition' => 'Good']);
        $this->actingAs($manager)->post("/loans/{$loan->id}/return", ['return_condition' => 'Good'])
            ->assertSessionHas('error');

        $this->assertSame(1, AuditLog::where('action_type', 'asset.returned')->count());
    }

    public function test_manager_of_another_store_gets_403(): void
    {
        $ctgManager = $this->user('manager.ctg@inventory.test');
        $asset = $this->asset('DHK-0001');

        $this->actingAs($ctgManager)->post('/loans', $this->lend($asset, $this->user('staff.dhk@inventory.test')))->assertForbidden();
        $this->assertSame(Asset::STATUS_AVAILABLE, $asset->fresh()->status);

        $dhkLoan = $this->asset('DHK-0002')->activeLoan;
        $this->actingAs($ctgManager)->post("/loans/{$dhkLoan->id}/return", ['return_condition' => 'Good'])->assertForbidden();
        $this->assertSame(AssetLoan::STATUS_ACTIVE, $dhkLoan->fresh()->status);
    }

    public function test_staff_cannot_create_or_return_loans(): void
    {
        $staff = $this->user('staff.dhk@inventory.test');
        $loan = $this->asset('DHK-0002')->activeLoan;

        $this->actingAs($staff)->post('/loans', $this->lend($this->asset('DHK-0001'), $staff))->assertForbidden();
        $this->actingAs($staff)->post("/loans/{$loan->id}/return", ['return_condition' => 'Good'])->assertForbidden();

        $this->assertSame(AssetLoan::STATUS_ACTIVE, $loan->fresh()->status);
    }

    public function test_borrower_must_be_active_staff_of_the_assets_store(): void
    {
        $hq = $this->user('hq@inventory.test');
        $asset = $this->asset('DHK-0001');

        // Inactive (pending approval) account
        $this->actingAs($hq)->post('/loans', $this->lend($asset, $this->user('pending.staff@inventory.test')))
            ->assertSessionHasErrors('staff_user_id');
        // Staff of a different store
        $this->actingAs($hq)->post('/loans', $this->lend($asset, $this->user('staff.ctg@inventory.test')))
            ->assertSessionHasErrors('staff_user_id');
        // Not a staff account at all
        $this->actingAs($hq)->post('/loans', $this->lend($asset, $this->user('manager.dhk@inventory.test')))
            ->assertSessionHasErrors('staff_user_id');

        $this->assertSame(Asset::STATUS_AVAILABLE, $asset->fresh()->status);
    }

    public function test_only_available_assets_without_a_pending_transfer_can_be_loaned(): void
    {
        $manager = $this->user('manager.dhk@inventory.test');
        $staff = $this->user('staff.dhk@inventory.test');

        $this->actingAs($manager)->post('/loans', $this->lend($this->asset('DHK-0002'), $staff))
            ->assertSessionHasErrors('asset_id');

        $asset = $this->asset('DHK-0001');
        AssetTransfer::create([
            'asset_id' => $asset->id, 'from_store_id' => $asset->store_id, 'to_store_id' => $this->user('manager.ctg@inventory.test')->store_id,
            'initiated_by' => $manager->id, 'status' => AssetTransfer::STATUS_PENDING, 'initiated_at' => now(),
        ]);

        $this->actingAs($manager)->post('/loans', $this->lend($asset, $staff))->assertSessionHasErrors('asset_id');
        $this->assertSame(Asset::STATUS_AVAILABLE, $asset->fresh()->status);
    }

    public function test_loan_list_is_scoped_by_role(): void
    {
        $this->actingAs($this->user('staff.dhk@inventory.test'))->get('/loans')
            ->assertOk()->assertSee('DHK-0002')->assertDontSee('CTG-0002');

        $this->actingAs($this->user('manager.ctg@inventory.test'))->get('/loans')
            ->assertOk()->assertSee('CTG-0002')->assertDontSee('DHK-0002');

        $this->actingAs($this->user('hq@inventory.test'))->get('/loans?search=Tanvir')
            ->assertOk()->assertSee('CTG-0002')->assertDontSee('DHK-0002');

        $this->actingAs($this->user('hq@inventory.test'))->get('/loans?status=returned')
            ->assertOk()->assertSee('DHK-0008')->assertDontSee('DHK-0005');
    }
}
