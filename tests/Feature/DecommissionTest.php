<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetTransfer;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Decommissioning: HQ only, with a reason, never while the asset is on loan or mid-transfer. */
class DecommissionTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    private function asset(string $tag): Asset
    {
        return Asset::where('asset_tag', $tag)->firstOrFail();
    }

    public function test_hq_decommissions_an_available_asset_with_a_reason(): void
    {
        $asset = $this->asset('DHK-0001');

        $this->actingAs($this->user('hq@inventory.test'))
            ->post("/assets/{$asset->id}/decommission", ['decommission_reason' => 'Motherboard failure'])
            ->assertRedirect("/assets/{$asset->id}");

        $asset->refresh();
        $this->assertSame(Asset::STATUS_DECOMMISSIONED, $asset->status);
        $this->assertSame('Motherboard failure', $asset->decommission_reason);
        $this->assertNotNull($asset->decommissioned_at);
        $this->assertTrue(AuditLog::where('action_type', 'asset.decommissioned')->where('asset_id', $asset->id)->exists());
    }

    public function test_a_reason_is_required(): void
    {
        $asset = $this->asset('DHK-0001');

        $this->actingAs($this->user('hq@inventory.test'))
            ->post("/assets/{$asset->id}/decommission", ['decommission_reason' => ''])
            ->assertSessionHasErrors('decommission_reason');

        $this->assertSame(Asset::STATUS_AVAILABLE, $asset->fresh()->status);
    }

    public function test_managers_and_staff_get_403(): void
    {
        $asset = $this->asset('DHK-0001');

        foreach (['manager.dhk@inventory.test', 'staff.dhk@inventory.test'] as $email) {
            $this->actingAs($this->user($email))
                ->post("/assets/{$asset->id}/decommission", ['decommission_reason' => 'Broken'])
                ->assertForbidden();
        }

        $this->assertSame(Asset::STATUS_AVAILABLE, $asset->fresh()->status);
    }

    public function test_an_asset_on_loan_cannot_be_decommissioned(): void
    {
        $asset = $this->asset('DHK-0002'); // on loan to staff.dhk

        $this->actingAs($this->user('hq@inventory.test'))
            ->post("/assets/{$asset->id}/decommission", ['decommission_reason' => 'Broken'])
            ->assertSessionHas('error');

        $this->assertSame(Asset::STATUS_ON_LOAN, $asset->fresh()->status);
        $this->assertNull($asset->fresh()->decommissioned_at);
    }

    public function test_an_asset_with_a_pending_transfer_cannot_be_decommissioned(): void
    {
        $asset = $this->asset('DHK-0001');
        AssetTransfer::create([
            'asset_id' => $asset->id, 'from_store_id' => $asset->store_id,
            'to_store_id' => $this->user('manager.ctg@inventory.test')->store_id,
            'initiated_by' => $this->user('manager.dhk@inventory.test')->id,
            'status' => AssetTransfer::STATUS_PENDING, 'initiated_at' => now(),
        ]);

        $this->actingAs($this->user('hq@inventory.test'))
            ->post("/assets/{$asset->id}/decommission", ['decommission_reason' => 'Broken'])
            ->assertSessionHas('error');

        $this->assertSame(Asset::STATUS_AVAILABLE, $asset->fresh()->status);
    }
}
