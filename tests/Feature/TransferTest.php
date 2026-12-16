<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetTransfer;
use App\Models\AuditLog;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** 2-step transfers: the asset only moves when HQ or the receiving manager accepts; the tag never changes. */
class TransferTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    private function store(string $code): Store
    {
        return Store::where('store_code', $code)->firstOrFail();
    }

    /** manager.dhk sends DHK-0001 to CTG and returns the pending transfer. */
    private function initiateDhkToCtg(): AssetTransfer
    {
        $asset = Asset::where('asset_tag', 'DHK-0001')->firstOrFail();

        $this->actingAs($this->user('manager.dhk@inventory.test'))
            ->post('/transfers', ['asset_id' => $asset->id, 'to_store_id' => $this->store('CTG')->id, 'remarks' => 'CTG needs a spare'])
            ->assertRedirect()->assertSessionHasNoErrors();

        return AssetTransfer::where('asset_id', $asset->id)->latest('id')->firstOrFail();
    }

    public function test_asset_stays_in_the_sending_store_while_pending(): void
    {
        $transfer = $this->initiateDhkToCtg();
        $asset = $transfer->asset->fresh();

        $this->assertSame(AssetTransfer::STATUS_PENDING, $transfer->status);
        $this->assertSame($this->store('DHK')->id, $transfer->from_store_id);
        $this->assertSame($this->store('DHK')->id, $asset->store_id);
        $this->assertSame('DHK-0001', $asset->asset_tag);
        $this->assertTrue(AuditLog::where('action_type', 'transfer.initiated')->where('asset_id', $asset->id)->exists());
    }

    public function test_sending_manager_cannot_accept_or_reject_their_own_transfer(): void
    {
        $transfer = $this->initiateDhkToCtg();
        $dhkManager = $this->user('manager.dhk@inventory.test');

        $this->actingAs($dhkManager)->post("/transfers/{$transfer->id}/accept")->assertForbidden();
        $this->actingAs($dhkManager)->post("/transfers/{$transfer->id}/reject")->assertForbidden();

        $this->assertSame(AssetTransfer::STATUS_PENDING, $transfer->fresh()->status);
        $this->assertSame($this->store('DHK')->id, $transfer->asset->fresh()->store_id);
    }

    public function test_receiving_manager_accepts_and_the_asset_moves_with_the_same_tag(): void
    {
        $transfer = $this->initiateDhkToCtg();
        $ctgManager = $this->user('manager.ctg@inventory.test');

        $this->actingAs($ctgManager)->post("/transfers/{$transfer->id}/accept")->assertRedirect();

        $transfer->refresh();
        $asset = $transfer->asset->fresh();
        $this->assertSame(AssetTransfer::STATUS_ACCEPTED, $transfer->status);
        $this->assertSame($ctgManager->id, $transfer->reviewed_by);
        $this->assertNotNull($transfer->reviewed_at);
        $this->assertSame($this->store('CTG')->id, $asset->store_id);
        $this->assertSame('DHK-0001', $asset->asset_tag);
        $this->assertTrue(AuditLog::where('action_type', 'transfer.accepted')->where('asset_id', $asset->id)->exists());
    }

    public function test_hq_can_accept_any_pending_transfer(): void
    {
        $transfer = $this->initiateDhkToCtg();

        $this->actingAs($this->user('hq@inventory.test'))->post("/transfers/{$transfer->id}/accept")->assertRedirect();

        $this->assertSame($this->store('CTG')->id, $transfer->asset->fresh()->store_id);
        $this->assertSame('DHK-0001', $transfer->asset->fresh()->asset_tag);
    }

    public function test_reject_keeps_the_asset_in_the_sending_store(): void
    {
        $transfer = $this->initiateDhkToCtg();

        $this->actingAs($this->user('manager.ctg@inventory.test'))->post("/transfers/{$transfer->id}/reject")->assertRedirect();

        $this->assertSame(AssetTransfer::STATUS_REJECTED, $transfer->fresh()->status);
        $this->assertSame($this->store('DHK')->id, $transfer->asset->fresh()->store_id);
        $this->assertTrue(AuditLog::where('action_type', 'transfer.rejected')->exists());

        // Already decided: a second decision is refused.
        $this->actingAs($this->user('hq@inventory.test'))->post("/transfers/{$transfer->id}/accept")->assertSessionHas('error');
        $this->assertSame($this->store('DHK')->id, $transfer->asset->fresh()->store_id);
    }

    public function test_initiate_rules(): void
    {
        $manager = $this->user('manager.dhk@inventory.test');
        $available = Asset::where('asset_tag', 'DHK-0001')->firstOrFail();
        $onLoan = Asset::where('asset_tag', 'DHK-0002')->firstOrFail();

        // Not to its own store, not while on loan
        $this->actingAs($manager)->post('/transfers', ['asset_id' => $available->id, 'to_store_id' => $this->store('DHK')->id])
            ->assertSessionHasErrors('to_store_id');
        $this->actingAs($manager)->post('/transfers', ['asset_id' => $onLoan->id, 'to_store_id' => $this->store('CTG')->id])
            ->assertSessionHasErrors('asset_id');

        // Only one pending transfer at a time
        $this->initiateDhkToCtg();
        $this->actingAs($manager)->post('/transfers', ['asset_id' => $available->id, 'to_store_id' => $this->store('SYL')->id])
            ->assertSessionHasErrors('asset_id');

        // A manager can't send another store's asset
        $ctgAsset = Asset::where('asset_tag', 'CTG-0001')->firstOrFail();
        $this->actingAs($manager)->post('/transfers', ['asset_id' => $ctgAsset->id, 'to_store_id' => $this->store('SYL')->id])
            ->assertForbidden();

        $this->assertSame(1, AssetTransfer::count());
    }

    public function test_staff_cannot_use_transfers(): void
    {
        $staff = $this->user('staff.dhk@inventory.test');

        $this->actingAs($staff)->get('/transfers')->assertForbidden();
        $this->actingAs($staff)->post('/transfers', [
            'asset_id' => Asset::where('asset_tag', 'DHK-0001')->value('id'),
            'to_store_id' => $this->store('CTG')->id,
        ])->assertForbidden();
    }

    public function test_receiving_manager_sees_the_pending_incoming_transfer(): void
    {
        $this->initiateDhkToCtg();

        $this->actingAs($this->user('manager.ctg@inventory.test'))->get('/transfers')
            ->assertOk()->assertSee('Waiting for your decision')->assertSee('DHK-0001');

        $this->actingAs($this->user('manager.ctg@inventory.test'))->get('/dashboard')
            ->assertOk()->assertSee('1 incoming transfer');

        // The sender sees it as outgoing, without the decision queue.
        $this->actingAs($this->user('manager.dhk@inventory.test'))->get('/transfers')
            ->assertOk()->assertSee('DHK-0001')->assertDontSee('Waiting for your decision');
    }
}
