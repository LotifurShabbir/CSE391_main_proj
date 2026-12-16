<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Login, logout and registration rules (runs on an in-memory SQLite database,
 * so the real MySQL data is never touched).
 */
class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true; // run DatabaseSeeder before each test

    public function test_login_and_register_pages_load(): void
    {
        $this->get('/login')->assertOk()->assertSee('Sign in');
        $this->get('/register')->assertOk()->assertSee('Dhaka Main Branch');
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_each_seeded_role_can_log_in_and_see_the_dashboard(): void
    {
        $expected = [
            'hq@inventory.test' => 'All stores · HQ',
            'manager.dhk@inventory.test' => 'Dhaka Main Branch',
            'staff.dhk@inventory.test' => 'Dhaka Main Branch',
        ];

        foreach ($expected as $email => $storeLabel) {
            $this->post('/login', ['email' => $email, 'password' => 'password123'])
                ->assertRedirect('/dashboard');

            $this->assertAuthenticatedAs(User::where('email', $email)->first());

            $this->get('/dashboard')->assertOk()->assertSee($storeLabel)->assertSee('Log out');

            $this->post('/logout')->assertRedirect('/login');
            $this->assertGuest();
        }
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->from('/login')
            ->post('/login', ['email' => 'hq@inventory.test', 'password' => 'wrong-password'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_pending_account_is_blocked_with_a_clear_message(): void
    {
        $this->from('/login')
            ->post('/login', ['email' => 'pending.staff@inventory.test', 'password' => 'password123'])
            ->assertRedirect('/login')
            ->assertSessionHas('warning', fn ($message) => str_contains($message, 'not active yet'));

        $this->assertGuest();
    }

    public function test_registration_creates_an_inactive_store_staff_account(): void
    {
        $store = Store::where('store_code', 'CTG')->first();

        $this->post('/register', [
            'name' => 'New Staff',
            'email' => 'new.staff@inventory.test',
            'employee_code' => 'CTG-S09',
            'store_id' => $store->id,
            'role_id' => Role::idFor(Role::HQ_ADMIN), // a sneaky extra field must be ignored
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect('/login')->assertSessionHas('success');

        $user = User::where('email', 'new.staff@inventory.test')->first();

        $this->assertNotNull($user);
        $this->assertTrue($user->isStaff());
        $this->assertFalse($user->is_active);
        $this->assertSame($store->id, $user->store_id);
        $this->assertGuest(); // not logged in automatically

        // ...and cannot log in until activated
        $this->post('/login', ['email' => 'new.staff@inventory.test', 'password' => 'secret123'])
            ->assertSessionHas('warning');
        $this->assertGuest();
    }

    public function test_registration_validation_errors(): void
    {
        $this->from('/register')->post('/register', [
            'name' => '',
            'email' => 'hq@inventory.test', // already taken
            'store_id' => '',
            'password' => 'short',
            'password_confirmation' => 'different',
        ])->assertRedirect('/register')
            ->assertSessionHasErrors(['name', 'email', 'store_id', 'password']);
    }

    public function test_logged_in_users_cannot_open_login_page(): void
    {
        $this->actingAs(User::where('email', 'hq@inventory.test')->first())
            ->get('/login')
            ->assertRedirect('/dashboard');
    }
}
