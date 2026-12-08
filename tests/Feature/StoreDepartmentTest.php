<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Department;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Feature 1: stores (HQ CRUD + manager "My Store") and the HQ-controlled department list. */
class StoreDepartmentTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    public function test_hq_creates_a_store_with_uppercase_code_and_tag_counter(): void
    {
        $this->actingAs($this->user('hq@inventory.test'))
            ->post('/stores', ['store_code' => ' khl ', 'name' => 'Khulna Branch', 'location' => 'Khulna', 'is_active' => '1'])
            ->assertRedirect('/stores');

        $store = Store::where('store_code', 'KHL')->firstOrFail();
        $this->assertSame(0, $store->tagSequence->last_number);
        $this->assertDatabaseHas('audit_logs', ['action_type' => 'store.created', 'store_id' => $store->id]);
    }

    public function test_store_code_must_be_unique_and_letters_only(): void
    {
        $hq = $this->user('hq@inventory.test');

        $this->actingAs($hq)->post('/stores', ['store_code' => 'dhk', 'name' => 'Duplicate'])
            ->assertSessionHasErrors('store_code');
        $this->actingAs($hq)->post('/stores', ['store_code' => 'K1L', 'name' => 'Bad code'])
            ->assertSessionHasErrors('store_code');
    }

    public function test_store_code_is_locked_once_the_store_has_assets(): void
    {
        $dhk = Store::where('store_code', 'DHK')->first();

        $this->actingAs($this->user('hq@inventory.test'))
            ->put("/stores/{$dhk->id}", ['store_code' => 'DAC', 'name' => 'Dhaka Main Branch'])
            ->assertSessionHasErrors('store_code');

        $this->assertSame('DHK', $dhk->fresh()->store_code);
    }

    public function test_stores_with_users_or_assets_cannot_be_deleted_but_empty_ones_can(): void
    {
        $hq = $this->user('hq@inventory.test');
        $dhk = Store::where('store_code', 'DHK')->first();

        $this->actingAs($hq)->delete("/stores/{$dhk->id}")->assertSessionHas('error');
        $this->assertModelExists($dhk);

        $empty = Store::create(['store_code' => 'RAJ', 'name' => 'Rajshahi Branch']);
        $this->actingAs($hq)->delete("/stores/{$empty->id}")->assertRedirect('/stores');
        $this->assertModelMissing($empty);
    }

    public function test_hq_can_deactivate_a_store_and_it_leaves_the_registration_list(): void
    {
        $syl = Store::where('store_code', 'SYL')->first();

        $this->actingAs($this->user('hq@inventory.test'))->patch("/stores/{$syl->id}/toggle-active")->assertRedirect();
        $this->assertFalse($syl->fresh()->is_active);

        $this->post('/logout');
        $this->get('/register')->assertDontSee('Sylhet Branch');
    }

    public function test_only_hq_can_manage_stores_and_departments(): void
    {
        foreach (['manager.dhk@inventory.test', 'staff.dhk@inventory.test'] as $email) {
            $this->actingAs($this->user($email))->get('/stores')->assertForbidden();
            $this->actingAs($this->user($email))->get('/departments')->assertForbidden();
            $this->actingAs($this->user($email))->post('/departments', ['name' => 'Hack'])->assertForbidden();
        }
    }

    public function test_manager_sees_my_store_and_staff_cannot(): void
    {
        $this->actingAs($this->user('manager.dhk@inventory.test'))
            ->get('/my-store')->assertOk()->assertSee('Dhaka Main Branch')->assertSee('Nusrat Jahan')->assertSee('DHK-0013');

        $this->actingAs($this->user('staff.dhk@inventory.test'))->get('/my-store')->assertForbidden();
        $this->actingAs($this->user('hq@inventory.test'))->get('/my-store')->assertForbidden();
    }

    public function test_hq_adds_renames_and_deactivates_departments(): void
    {
        $hq = $this->user('hq@inventory.test');

        $this->actingAs($hq)->post('/departments', ['name' => 'Customer Service'])->assertRedirect('/departments');
        $department = Department::where('name', 'Customer Service')->firstOrFail();
        $this->assertSame($hq->id, $department->created_by);

        // duplicate name -> error, and the page knows which modal to reopen
        $this->actingAs($hq)->from('/departments')
            ->post('/departments', ['name' => 'Operations', '_modal' => 'create'])
            ->assertSessionHasErrors('name')
            ->assertSessionHasInput('_modal', 'create');

        $this->actingAs($hq)->put("/departments/{$department->id}", ['name' => 'Customer Care'])->assertRedirect('/departments');
        $this->assertSame('Customer Care', $department->fresh()->name);

        $this->actingAs($hq)->patch("/departments/{$department->id}/toggle-active")->assertRedirect();
        $this->assertFalse($department->fresh()->is_active);
    }

    public function test_inactive_departments_are_hidden_from_new_assets_but_kept_on_existing_ones(): void
    {
        $hq = $this->user('hq@inventory.test');
        $asset = Asset::where('store_id', Store::where('store_code', 'DHK')->value('id'))->first();
        $department = $asset->department;
        $department->update(['is_active' => false]);

        // not offered (and not accepted) for a new asset
        $this->actingAs($hq)->get('/assets/create')->assertDontSee('>'.e($department->name).'<', false);
        $this->actingAs($hq)->post('/assets', [
            'equipment_name' => 'Router', 'store_id' => $asset->store_id, 'department_id' => $department->id,
        ])->assertSessionHasErrors('department_id');

        // still offered and accepted for the asset that already uses it
        $this->actingAs($hq)->get("/assets/{$asset->id}/edit")->assertSee($department->name.' (inactive)');
        $this->actingAs($hq)->put("/assets/{$asset->id}", [
            'equipment_name' => 'Renamed', 'department_id' => $department->id,
        ])->assertSessionHasNoErrors();
    }
}
