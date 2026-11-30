<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UserRoleManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_users_and_role_controls(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $member = User::factory()->create([
            'name' => 'Example Member',
            'email' => 'example.member@example.com',
            'role' => 'member',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Manage Users')
            ->assertSee($member->email)
            ->assertSee('You cannot change your own role.');
    }

    #[DataProvider('supportedRoles')]
    public function test_admin_can_assign_any_supported_role_to_another_user(string $role): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $previousRole = $role === 'member' ? 'admin' : 'member';
        $user = User::factory()->create(['role' => $previousRole]);

        $this->actingAs($admin)
            ->patch(route('admin.users.update-role', $user), ['role' => $role])
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'role' => $role,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'user_role_updated',
            'details' => "Changed role for user #{$user->id} from {$previousRole} to {$role}",
        ]);
    }

    public static function supportedRoles(): array
    {
        return [
            'member' => ['member'],
            'staff' => ['staff'],
            'admin' => ['admin'],
        ];
    }

    #[DataProvider('nonAdminRoles')]
    public function test_non_admin_roles_cannot_assign_roles(string $role): void
    {
        $actor = User::factory()->create(['role' => $role]);
        $user = User::factory()->create(['role' => 'member']);

        $this->actingAs($actor)
            ->patch(route('admin.users.update-role', $user), ['role' => 'admin'])
            ->assertForbidden();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'role' => 'member',
        ]);
    }

    public static function nonAdminRoles(): array
    {
        return [
            'member' => ['member'],
            'staff' => ['staff'],
        ];
    }

    public function test_admin_cannot_change_their_own_role(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->from(route('admin.users.index'))
            ->patch(route('admin.users.update-role', $admin), ['role' => 'member'])
            ->assertRedirectBackWithErrors(['role' => 'You cannot change your own role.']);

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'role' => 'admin',
        ]);
    }

    public function test_admin_cannot_assign_an_unsupported_role(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'member']);

        $this->actingAs($admin)
            ->patch(route('admin.users.update-role', $user), ['role' => 'superuser'])
            ->assertInvalid(['role']);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'role' => 'member',
        ]);
    }

    public function test_guest_is_redirected_to_login_from_user_management(): void
    {
        $this->get(route('admin.users.index'))
            ->assertRedirect(route('login'));
    }
}
