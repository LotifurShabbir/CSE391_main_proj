<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Signed-in pages are never cached, so Back after logging out can't show them again. */
class PreventBackHistoryTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_authenticated_pages_are_sent_with_no_store_headers(): void
    {
        $response = $this->actingAs(User::where('email', 'hq@inventory.test')->firstOrFail())->get('/dashboard');

        $response->assertOk();
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-cache', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('max-age=0', $response->headers->get('Cache-Control'));
        $response->assertHeader('Pragma', 'no-cache');
        $response->assertHeader('Expires', 'Fri, 01 Jan 1990 00:00:00 GMT');
    }

    public function test_after_logout_the_dashboard_is_requested_again_and_redirects_to_login(): void
    {
        $this->actingAs(User::where('email', 'manager.dhk@inventory.test')->firstOrFail());

        $logout = $this->post('/logout');
        $logout->assertRedirect();
        $this->assertStringContainsString('no-store', $logout->headers->get('Cache-Control'));

        $this->get('/dashboard')->assertRedirect('/login');
    }
}
