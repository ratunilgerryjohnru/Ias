<?php

namespace Tests\Feature;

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
}
