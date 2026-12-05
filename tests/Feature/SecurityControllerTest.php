<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_security_page_renders_when_backup_directory_does_not_exist(): void
    {
        $this->app->useStoragePath(sys_get_temp_dir().DIRECTORY_SEPARATOR.'ias-security-test-'.getmypid());
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get('/security')
            ->assertOk()
            ->assertSee('No backups yet.')
            ->assertSee('Entries older than 30 days are purged daily; IP addresses are masked before storage.')
            ->assertSee('Masked IP');
    }

    public function test_restore_reports_no_backup_when_backup_directory_does_not_exist(): void
    {
        $this->app->useStoragePath(sys_get_temp_dir().DIRECTORY_SEPARATOR.'ias-security-test-'.getmypid());
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post('/security/restore')
            ->assertRedirectBackWithErrors(['backup' => 'No backup file is available.']);
    }

    public function test_member_cannot_view_the_audit_log(): void
    {
        $member = User::factory()->create(['role' => 'member']);

        $this->actingAs($member)
            ->get('/security')
            ->assertForbidden();
    }

    public function test_guest_is_redirected_before_viewing_the_audit_log(): void
    {
        $this->get('/security')
            ->assertRedirect(route('login'));
    }
}
