<?php

namespace Tests\Feature;

use App\Models\SecurityAlert;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginRedirectTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_members_are_redirected_to_their_dashboard_from_login(): void
    {
        $member = User::factory()->create(['role' => 'member']);

        $this->actingAs($member)
            ->get('/login')
            ->assertRedirect(route('member.dashboard'));
    }

    public function test_authenticated_admins_are_redirected_to_the_management_dashboard_from_login(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get('/login')
            ->assertRedirect(route('dashboard'));
    }

    public function test_three_failed_logins_lock_the_account_and_create_one_intrusion_alert(): void
    {
        $user = User::factory()->create([
            'email' => 'member@example.com',
            'role' => 'member',
        ]);

        foreach (range(1, 3) as $attempt) {
            $this->from('/login')
                ->post('/login', [
                    'email' => 'member@example.com',
                    'password' => 'incorrect-password',
                ])
                ->assertRedirect('/login');
        }

        $this->assertSame(1, SecurityAlert::count());
        $this->assertNotNull($user->fresh()->locked_until);
    }

    public function test_failed_login_attempts_restart_after_the_lockout_expires(): void
    {
        $user = User::factory()->create([
            'email' => 'member@example.com',
            'role' => 'member',
        ]);

        foreach (range(1, 3) as $attempt) {
            $this->from('/login')
                ->post('/login', [
                    'email' => 'member@example.com',
                    'password' => 'incorrect-password',
                ])
                ->assertRedirect('/login');
        }

        $this->travel(16)->minutes();

        $this->from('/login')
            ->post('/login', [
                'email' => 'member@example.com',
                'password' => 'incorrect-password',
            ])
            ->assertRedirect('/login');

        $this->assertSame(1, $user->fresh()->failed_attempts);
        $this->assertNull($user->fresh()->locked_until);

        foreach (range(1, 2) as $attempt) {
            $this->from('/login')
                ->post('/login', [
                    'email' => 'member@example.com',
                    'password' => 'incorrect-password',
                ])
                ->assertRedirect('/login');
        }

        $this->assertNotNull($user->fresh()->locked_until);
        $this->assertSame(2, SecurityAlert::count());
    }

    public function test_repeated_unknown_account_failures_show_an_alert_to_admins(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        foreach (range(1, 3) as $attempt) {
            $this->from('/login')
                ->post('/login', [
                    'email' => 'unknown.account@gmail.com',
                    'password' => 'incorrect-password',
                ])
                ->assertRedirect('/login');
        }

        $this->assertDatabaseHas('security_alerts', [
            'user_id' => null,
            'email' => 'unknown.account@gmail.com',
            'type' => 'Repeated failed logins',
        ]);

        $this->actingAs($admin)
            ->get('/security')
            ->assertOk()
            ->assertSeeHtml('aria-label="Unresolved security alerts: 1"');
    }
}
