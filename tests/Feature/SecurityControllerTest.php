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
            ->assertSee('No backups yet.');
    }

    public function test_restore_reports_no_backup_when_backup_directory_does_not_exist(): void
    {
        $this->app->useStoragePath(sys_get_temp_dir().DIRECTORY_SEPARATOR.'ias-security-test-'.getmypid());
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post('/security/restore')
            ->assertRedirectBackWithErrors(['backup' => 'No backup file is available.']);
    }
}
