<?php

namespace Tests\Feature\Http\Controllers;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_failed_login_audit_omits_email_and_stores_a_masked_ip(): void
    {
        $email = 'unknown@example.test';

        $this->from(route('login'))
            ->post(route('login.attempt'), [
                'email' => $email,
                'password' => 'incorrect-password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email']);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'login_failed',
            'details' => 'Failed login attempt',
            'ip_address' => '127.0.0.0',
        ]);
        $this->assertDatabaseMissing('audit_logs', [
            'details' => 'Failed login attempt for '.$email,
        ]);
    }

    public function test_login_and_registration_pages_disclose_audit_log_retention(): void
    {
        $notice = 'For security, account, registration, and administrative activity is recorded in an admin-only audit log. Entries older than 30 days are purged daily; stored IP addresses are masked.';

        $this->get(route('login'))
            ->assertOk()
            ->assertSee($notice);

        $this->get(route('register'))
            ->assertOk()
            ->assertSee($notice);
    }
}
