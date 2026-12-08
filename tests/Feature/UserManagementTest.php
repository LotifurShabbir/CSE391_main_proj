<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Step 6 (RBAC middleware, active-account guard, 403 page) and
 * Step 7 (role-based user management). Uses the seeded demo data.
 */
class UserManagementTest extends TestCase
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

    /** Valid form data for a new user; override what each test needs. */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Test Person',
            'email' => 'test.person@inventory.test',
            'employee_code' => 'T-001',
            'role_id' => Role::idFor(Role::STORE_STAFF),
            'store_id' => $this->store('DHK')->id,
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'is_active' => '1',
        ], $overrides);
    }

    // ---------------------------------------------------------------- Staff

    public function test_staff_gets_a_styled_403_on_user_management(): void
    {
        $staff = $this->user('staff.dhk@inventory.test');

        $this->actingAs($staff)->get('/users')->assertForbidden()->assertSee('Access denied')->assertSee('Back to Dashboard');
        $this->actingAs($staff)->get('/users/create')->assertForbidden();
        $this->actingAs($staff)->post('/users', $this->payload())->assertForbidden();
        $this->actingAs($staff)->patch('/users/'.$this->user('pending.staff@inventory.test')->id.'/toggle-active')->assertForbidden();
    }

    public function test_staff_sidebar_hides_the_users_link(): void
    {
        $this->actingAs($this->user('staff.dhk@inventory.test'))
            ->get('/dashboard')->assertOk()->assertDontSee(route('users.index'));

        $this->actingAs($this->user('manager.dhk@inventory.test'))
            ->get('/dashboard')->assertOk()->assertSee(route('users.index'));
    }

    // -------------------------------------------------------------- Manager

    public function test_manager_only_sees_users_in_their_own_store(): void
    {
        $this->actingAs($this->user('manager.dhk@inventory.test'))
            ->get('/users')
            ->assertOk()
            ->assertSee('staff.dhk@inventory.test')
            ->assertSee('pending.staff@inventory.test')
            ->assertDontSee('staff.ctg@inventory.test')
            ->assertDontSee('hq@inventory.test');
    }

    public function test_manager_can_create_staff_in_own_store(): void
    {
        $this->actingAs($this->user('manager.dhk@inventory.test'))
            ->post('/users', $this->payload())
            ->assertRedirect('/users')
            ->assertSessionHas('success');

        $created = $this->user('test.person@inventory.test');
        $this->assertTrue($created->isStaff());
        $this->assertSame($this->store('DHK')->id, $created->store_id);
        $this->assertTrue(AuditLog::where('action_type', 'user.created')->exists());
    }

    public function test_manager_cannot_create_managers_or_hq_or_staff_in_another_store(): void
    {
        $manager = $this->user('manager.dhk@inventory.test');

        // [tampered form data, field expected to fail]
        $attempts = [
            [['role_id' => Role::idFor(Role::STORE_MANAGER)], 'role_id'],
            [['role_id' => Role::idFor(Role::HQ_ADMIN)], 'role_id'],
            [['store_id' => $this->store('CTG')->id], 'store_id'],
        ];

        foreach ($attempts as [$override, $field]) {
            $this->actingAs($manager)
                ->from('/users/create')
                ->post('/users', $this->payload($override))
                ->assertRedirect('/users/create')
                ->assertSessionHasErrors($field);
        }

        $this->assertDatabaseMissing('users', ['email' => 'test.person@inventory.test']);
    }

    public function test_manager_can_edit_own_store_staff_but_not_other_stores_or_managers(): void
    {
        $manager = $this->user('manager.dhk@inventory.test');
        $ownStaff = $this->user('staff.dhk@inventory.test');
        $otherStaff = $this->user('staff.ctg@inventory.test');
        $otherManager = $this->user('manager.ctg@inventory.test');

        $this->actingAs($manager)->get("/users/{$ownStaff->id}/edit")->assertOk();
        $this->actingAs($manager)
            ->put("/users/{$ownStaff->id}", $this->payload(['email' => $ownStaff->email, 'name' => 'Nusrat J.', 'password' => '', 'password_confirmation' => '']))
            ->assertRedirect('/users');
        $this->assertSame('Nusrat J.', $ownStaff->fresh()->name);
        $this->assertTrue(Hash::check('password123', $ownStaff->fresh()->password), 'blank password keeps the old one');

        // another store's staff, and another manager: forbidden (even with otherwise valid data)
        $this->actingAs($manager)->get("/users/{$otherStaff->id}/edit")->assertForbidden();
        $this->actingAs($manager)->put("/users/{$otherStaff->id}", $this->payload(['email' => $otherStaff->email]))->assertForbidden();
        $this->actingAs($manager)->get("/users/{$otherManager->id}/edit")->assertForbidden();
        $this->actingAs($manager)->patch("/users/{$otherStaff->id}/toggle-active")->assertForbidden();
    }

    public function test_manager_cannot_promote_own_staff_to_manager(): void
    {
        $staff = $this->user('staff.dhk@inventory.test');

        $this->actingAs($this->user('manager.dhk@inventory.test'))
            ->put("/users/{$staff->id}", $this->payload(['email' => $staff->email, 'role_id' => Role::idFor(Role::STORE_MANAGER)]))
            ->assertSessionHasErrors('role_id');

        $this->assertTrue($staff->fresh()->isStaff());
    }

    public function test_manager_can_approve_pending_staff_in_own_store_only(): void
    {
        $pending = $this->user('pending.staff@inventory.test'); // DHK

        $this->actingAs($this->user('manager.ctg@inventory.test'))
            ->patch("/users/{$pending->id}/toggle-active")->assertForbidden();
        $this->assertFalse($pending->fresh()->is_active);

        $this->actingAs($this->user('manager.dhk@inventory.test'))
            ->from('/users')
            ->patch("/users/{$pending->id}/toggle-active")
            ->assertRedirect('/users')
            ->assertSessionHas('success');

        $this->assertTrue($pending->fresh()->is_active);
        $this->assertDatabaseHas('audit_logs', ['action_type' => 'user.activated', 'store_id' => $pending->store_id]);
    }

    // ------------------------------------------------------------------- HQ

    public function test_hq_sees_all_users_and_can_filter_pending(): void
    {
        $hq = $this->user('hq@inventory.test');

        $this->actingAs($hq)->get('/users')->assertOk()
            ->assertSee('staff.dhk@inventory.test')
            ->assertSee('staff.ctg@inventory.test')
            ->assertSee('manager.ctg@inventory.test');

        $this->actingAs($hq)->get('/users?status=pending')->assertOk()
            ->assertSee('pending.staff@inventory.test')
            ->assertDontSee('staff.ctg@inventory.test');

        $this->actingAs($hq)->get('/users?search=Tanvir')->assertOk()
            ->assertSee('staff.ctg@inventory.test')
            ->assertDontSee('staff.dhk@inventory.test');
    }

    public function test_hq_can_create_users_of_any_role_with_correct_store_rules(): void
    {
        $hq = $this->user('hq@inventory.test');
        $syl = $this->store('SYL');

        // Store manager for Sylhet
        $this->actingAs($hq)->post('/users', $this->payload([
            'email' => 'manager.syl@inventory.test', 'role_id' => Role::idFor(Role::STORE_MANAGER), 'store_id' => $syl->id,
        ]))->assertRedirect('/users');
        $this->assertTrue($this->user('manager.syl@inventory.test')->isManager());

        // HQ admin: any submitted store is ignored (HQ has no store)
        $this->actingAs($hq)->post('/users', $this->payload([
            'email' => 'hq2@inventory.test', 'role_id' => Role::idFor(Role::HQ_ADMIN), 'store_id' => $syl->id,
        ]))->assertRedirect('/users');
        $this->assertNull($this->user('hq2@inventory.test')->store_id);

        // Manager without a store: validation error
        $this->actingAs($hq)->post('/users', $this->payload([
            'email' => 'nostore@inventory.test', 'role_id' => Role::idFor(Role::STORE_MANAGER), 'store_id' => '',
        ]))->assertSessionHasErrors('store_id');
    }

    public function test_hq_can_edit_users_in_any_store_and_activate_pending(): void
    {
        $hq = $this->user('hq@inventory.test');
        $ctgStaff = $this->user('staff.ctg@inventory.test');
        $pending = $this->user('pending.staff@inventory.test');

        $this->actingAs($hq)->put("/users/{$ctgStaff->id}", $this->payload([
            'email' => $ctgStaff->email, 'role_id' => Role::idFor(Role::STORE_MANAGER), 'store_id' => $this->store('SYL')->id,
        ]))->assertRedirect('/users');
        $this->assertTrue($ctgStaff->fresh()->isManager());
        $this->assertDatabaseHas('audit_logs', ['action_type' => 'user.updated']);

        $this->actingAs($hq)->patch("/users/{$pending->id}/toggle-active")->assertRedirect();
        $this->assertTrue($pending->fresh()->is_active);
    }

    public function test_hq_cannot_deactivate_or_demote_themselves(): void
    {
        $hq = $this->user('hq@inventory.test');

        $this->actingAs($hq)->patch("/users/{$hq->id}/toggle-active")
            ->assertForbidden()->assertSee('You cannot deactivate your own account.');

        // Through the edit form: role and active flag are kept as they are.
        $this->actingAs($hq)->put("/users/{$hq->id}", $this->payload([
            'email' => $hq->email, 'role_id' => Role::idFor(Role::STORE_STAFF), 'is_active' => '0',
        ]))->assertRedirect('/users');

        $hq->refresh();
        $this->assertTrue($hq->isHq());
        $this->assertTrue($hq->is_active);
        $this->assertNull($hq->store_id);
    }

    // ---------------------------------------------------- Active-user guard

    public function test_deactivated_user_is_signed_out_on_their_next_request(): void
    {
        $this->post('/login', ['email' => 'staff.dhk@inventory.test', 'password' => 'password123']);
        $this->get('/dashboard')->assertOk();

        // HQ deactivates the account while the staff member is still logged in...
        User::where('email', 'staff.dhk@inventory.test')->update(['is_active' => false]);
        $this->app['auth']->forgetGuards(); // next request re-reads the user from the database, like a real browser request

        // ...so their very next request signs them out.
        $this->get('/dashboard')
            ->assertRedirect('/login')
            ->assertSessionHas('error', fn ($message) => str_contains($message, 'deactivated'));
        $this->assertGuest();
    }

    public function test_full_registration_to_approval_flow(): void
    {
        $this->post('/register', [
            'name' => 'Brand New', 'email' => 'brand.new@inventory.test', 'store_id' => $this->store('DHK')->id,
            'password' => 'secret123', 'password_confirmation' => 'secret123',
        ]);
        $newUser = $this->user('brand.new@inventory.test');

        $this->actingAs($this->user('manager.dhk@inventory.test'))
            ->patch("/users/{$newUser->id}/toggle-active")->assertRedirect();
        $this->post('/logout');

        $this->post('/login', ['email' => 'brand.new@inventory.test', 'password' => 'secret123'])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($newUser->fresh());
    }
}
