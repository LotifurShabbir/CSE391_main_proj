<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Feature 2: asset CRUD, branch-unique tags, role scoping and the audit trail. */
class AssetTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true; // DHK has 12 assets (DHK-0001..0012), CTG 9, SYL 8

    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    private function store(string $code): Store
    {
        return Store::where('store_code', $code)->firstOrFail();
    }

    private function assetData(array $overrides = []): array
    {
        return array_merge([
            'equipment_name' => 'Laptop',
            'serial_number' => 'SN-TEST-001',
            'model_number' => 'Latitude 5440',
            'manufacturer' => 'Dell',
            'purchase_price' => '98500.50',
            'purchase_date' => '2026-01-15',
            'payment_voucher_number' => 'PV-2026-0001',
            'department_id' => Department::where('name', 'IT & Networking')->value('id'),
            'store_id' => $this->store('DHK')->id,
        ], $overrides);
    }

    // ------------------------------------------------------------------- HQ

    public function test_hq_creates_assets_across_stores_with_branch_unique_tags(): void
    {
        $hq = $this->user('hq@inventory.test');

        // a brand-new store starts at 0001
        $this->actingAs($hq)->post('/stores', ['store_code' => 'KHL', 'name' => 'Khulna Branch', 'is_active' => '1']);
        $this->actingAs($hq)->post('/departments', ['name' => 'Customer Service']);
        $khl = $this->store('KHL');

        $this->actingAs($hq)->post('/assets', $this->assetData())->assertSessionHasNoErrors();
        $this->actingAs($hq)->post('/assets', $this->assetData(['store_id' => $khl->id, 'department_id' => Department::where('name', 'Customer Service')->value('id')]));
        $this->actingAs($hq)->post('/assets', $this->assetData(['store_id' => $khl->id]));
        $this->actingAs($hq)->post('/assets', $this->assetData(['store_id' => $this->store('CTG')->id]));

        $this->assertDatabaseHas('assets', ['asset_tag' => 'DHK-0013', 'store_id' => $this->store('DHK')->id]);
        $this->assertDatabaseHas('assets', ['asset_tag' => 'KHL-0001', 'store_id' => $khl->id]);
        $this->assertDatabaseHas('assets', ['asset_tag' => 'KHL-0002', 'store_id' => $khl->id]);
        $this->assertDatabaseHas('assets', ['asset_tag' => 'CTG-0010']);
        $this->assertSame(2, $khl->tagSequence->fresh()->last_number);

        $asset = Asset::where('asset_tag', 'DHK-0013')->first();
        $this->assertSame('98500.50', $asset->purchase_price);
        $this->assertSame('2026-01-15', $asset->purchase_date->toDateString());
        $this->assertSame($hq->id, $asset->created_by);
        $this->assertDatabaseHas('audit_logs', ['action_type' => 'asset.created', 'asset_id' => $asset->id]);
    }

    public function test_a_tag_sent_from_the_browser_is_ignored(): void
    {
        $this->actingAs($this->user('hq@inventory.test'))
            ->post('/assets', $this->assetData(['asset_tag' => 'FAKE-9999']));

        $this->assertDatabaseMissing('assets', ['asset_tag' => 'FAKE-9999']);
        $this->assertDatabaseHas('assets', ['asset_tag' => 'DHK-0013']);
    }

    public function test_only_equipment_name_and_department_are_required(): void
    {
        $hq = $this->user('hq@inventory.test');

        $this->actingAs($hq)->post('/assets', ['store_id' => $this->store('DHK')->id])
            ->assertSessionHasErrors(['equipment_name', 'department_id']);

        $this->actingAs($hq)->post('/assets', [
            'equipment_name' => 'Desk Fan',
            'department_id' => Department::first()->id,
            'store_id' => $this->store('SYL')->id,
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('assets', ['asset_tag' => 'SYL-0009', 'serial_number' => null]);
    }

    public function test_hq_soft_deletes_an_asset_and_the_deletion_is_audited(): void
    {
        $asset = Asset::where('status', Asset::STATUS_AVAILABLE)->first();

        $this->actingAs($this->user('hq@inventory.test'))
            ->delete("/assets/{$asset->id}")
            ->assertRedirect('/assets');

        $this->assertSoftDeleted($asset);
        $this->assertDatabaseHas('audit_logs', ['action_type' => 'asset.deleted', 'asset_id' => $asset->id]);
    }

    public function test_an_asset_on_loan_cannot_be_deleted(): void
    {
        $asset = Asset::where('status', Asset::STATUS_ON_LOAN)->first();

        $this->actingAs($this->user('hq@inventory.test'))->delete("/assets/{$asset->id}")->assertSessionHas('error');
        $this->assertNotSoftDeleted($asset);
    }

    // -------------------------------------------------------------- Manager

    public function test_manager_creates_and_edits_assets_in_own_store(): void
    {
        $manager = $this->user('manager.dhk@inventory.test');

        $this->actingAs($manager)->get('/assets/create')->assertOk()->assertSee('DHK-0013');
        $this->actingAs($manager)->post('/assets', $this->assetData())->assertSessionHasNoErrors();
        $asset = Asset::where('asset_tag', 'DHK-0013')->firstOrFail();

        $this->actingAs($manager)
            ->put("/assets/{$asset->id}", $this->assetData(['equipment_name' => 'Laptop (spare)', 'serial_number' => 'SN-NEW']))
            ->assertRedirect("/assets/{$asset->id}");

        $asset->refresh();
        $this->assertSame('Laptop (spare)', $asset->equipment_name);
        $this->assertSame('DHK-0013', $asset->asset_tag, 'the tag never changes');

        $log = AuditLog::where('action_type', 'asset.updated')->where('asset_id', $asset->id)->firstOrFail();
        $this->assertSame(['equipment_name' => 'Laptop', 'serial_number' => 'SN-TEST-001'], $log->old_values);
        $this->assertSame(['equipment_name' => 'Laptop (spare)', 'serial_number' => 'SN-NEW'], $log->new_values);
    }

    public function test_manager_cannot_create_assets_in_another_store(): void
    {
        $this->actingAs($this->user('manager.dhk@inventory.test'))
            ->post('/assets', $this->assetData(['store_id' => $this->store('CTG')->id]))
            ->assertSessionHasErrors('store_id');

        $this->assertDatabaseMissing('assets', ['asset_tag' => 'CTG-0010']);
    }

    public function test_manager_gets_403_on_another_stores_asset(): void
    {
        $manager = $this->user('manager.dhk@inventory.test');
        $ctgAsset = Asset::where('store_id', $this->store('CTG')->id)->first();

        $this->actingAs($manager)->get("/assets/{$ctgAsset->id}")->assertForbidden();
        $this->actingAs($manager)->get("/assets/{$ctgAsset->id}/edit")->assertForbidden();
        $this->actingAs($manager)->put("/assets/{$ctgAsset->id}", $this->assetData())->assertForbidden();

        // and the list only shows their own store
        $this->actingAs($manager)->get('/assets')->assertOk()->assertSee('DHK-0001')->assertDontSee('CTG-0001');
    }

    public function test_manager_gets_403_when_deleting_even_their_own_assets(): void
    {
        $manager = $this->user('manager.dhk@inventory.test');
        $ownAsset = Asset::where('store_id', $manager->store_id)->where('status', Asset::STATUS_AVAILABLE)->first();

        $this->actingAs($manager)->delete("/assets/{$ownAsset->id}")->assertForbidden();
        $this->assertNotSoftDeleted($ownAsset);
        $this->actingAs($manager)->get('/assets')->assertDontSee('data-bs-target="#deleteModal"', false);
    }

    // ---------------------------------------------------------------- Staff

    public function test_staff_only_sees_assets_loaned_to_them(): void
    {
        $staff = $this->user('staff.dhk@inventory.test');
        $mine = Asset::visibleTo($staff)->get();
        $this->assertCount(2, $mine);

        $response = $this->actingAs($staff)->get('/assets')->assertOk();
        foreach ($mine as $asset) {
            $response->assertSee($asset->asset_tag);
        }
        $this->assertSame(2, $response->viewData('assets')->total());

        $this->actingAs($staff)->get("/assets/{$mine->first()->id}")->assertOk();

        $notMine = Asset::where('store_id', $staff->store_id)->where('status', Asset::STATUS_AVAILABLE)->first();
        $this->actingAs($staff)->get("/assets/{$notMine->id}")->assertForbidden();
    }

    public function test_staff_gets_403_on_create_edit_and_delete(): void
    {
        $staff = $this->user('staff.dhk@inventory.test');
        $loanedToMe = Asset::visibleTo($staff)->first();

        $this->actingAs($staff)->get('/assets/create')->assertForbidden();
        $this->actingAs($staff)->post('/assets', $this->assetData())->assertForbidden();
        $this->actingAs($staff)->get("/assets/{$loanedToMe->id}/edit")->assertForbidden();
        $this->actingAs($staff)->put("/assets/{$loanedToMe->id}", $this->assetData())->assertForbidden();
        $this->actingAs($staff)->delete("/assets/{$loanedToMe->id}")->assertForbidden();
    }

    // ------------------------------------------------------- Search & pages

    public function test_search_and_filters(): void
    {
        $hq = $this->user('hq@inventory.test');
        $target = Asset::where('asset_tag', 'CTG-0003')->first();

        $this->actingAs($hq)->get('/assets?search=CTG-0003')->assertOk()->assertSee('CTG-0003')->assertDontSee('DHK-0001');

        $response = $this->actingAs($hq)->get('/assets?store='.$this->store('SYL')->id.'&status=decommissioned');
        $this->assertSame(1, $response->viewData('assets')->total());

        $response = $this->actingAs($hq)->get('/assets?department='.$target->department_id);
        $this->assertTrue($response->viewData('assets')->getCollection()->every(fn ($a) => $a->department_id === $target->department_id));
    }

    public function test_every_role_can_open_its_pages(): void
    {
        $asset = Asset::where('store_id', $this->store('DHK')->id)->first();

        $this->actingAs($this->user('hq@inventory.test'));
        foreach (['/dashboard', '/assets', '/assets/create', "/assets/{$asset->id}", "/assets/{$asset->id}/edit", '/stores', '/stores/create', '/departments', '/users'] as $url) {
            $this->get($url)->assertOk();
        }

        $this->actingAs($this->user('manager.dhk@inventory.test'));
        foreach (['/dashboard', '/assets', '/assets/create', "/assets/{$asset->id}", "/assets/{$asset->id}/edit", '/my-store', '/users'] as $url) {
            $this->get($url)->assertOk();
        }

        $this->actingAs($this->user('staff.dhk@inventory.test'))->get('/dashboard')->assertOk()->assertSee('Assets with me');
    }

    public function test_dashboard_figures_and_charts_only_count_assets_the_user_may_see(): void
    {
        $hqCharts = $this->actingAs($this->user('hq@inventory.test'))->get('/dashboard')->assertOk()->viewData('charts');
        $this->assertSame(['CTG', 'DHK', 'SYL'], $hqCharts['bar']['labels']->all());
        $this->assertSame(Asset::count(), $hqCharts['doughnut']['total']);

        $manager = $this->user('manager.dhk@inventory.test');
        $response = $this->actingAs($manager)->get('/dashboard')->assertOk();
        $dhkCount = Asset::where('store_id', $manager->store_id)->count();
        $barTotal = collect($response->viewData('charts')['bar']['series'])->sum(fn (array $series) => $series['data']->sum());

        $this->assertSame($dhkCount, $barTotal);
        $this->assertSame($dhkCount, $response->viewData('cards')[0]['value']);

        $staff = $this->user('staff.dhk@inventory.test');
        $response = $this->actingAs($staff)->get('/dashboard')->assertOk();
        $this->assertNull($response->viewData('charts'));
        $this->assertSame($staff->activeLoans()->count(), $response->viewData('cards')[0]['value']);
    }
}
