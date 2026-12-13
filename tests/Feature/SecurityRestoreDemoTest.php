<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class SecurityRestoreDemoTest extends TestCase
{
    private string $testDirectory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->testDirectory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'ias-restore-demo-'.bin2hex(random_bytes(6));
        File::ensureDirectoryExists($this->testDirectory);
        $databasePath = $this->testDirectory.DIRECTORY_SEPARATOR.'database.sqlite';
        config()->set('database.connections.sqlite.database', $databasePath);
        DB::purge('sqlite');

        $this->artisan('migrate:fresh', [
            '--database' => 'sqlite',
            '--force' => true,
        ])->assertExitCode(0);

        $this->app->useStoragePath($this->testDirectory.DIRECTORY_SEPARATOR.'storage');
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);
    }

    protected function tearDown(): void
    {
        DB::disconnect('sqlite');
        File::deleteDirectory($this->testDirectory);

        parent::tearDown();
    }

    public function test_admin_can_create_change_and_restore_the_isolated_demo_record(): void
    {
        $this->from(route('security.index'))
            ->post(route('security.restore-demo.reset'))
            ->assertRedirect(route('security.index'));

        $this->assertDatabaseHas('backup_restore_demos', [
            'demo_key' => 'restore-demo',
            'value' => 'Original value before backup',
        ]);

        $this->from(route('security.index'))
            ->post(route('security.backup'))
            ->assertRedirect(route('security.index'));

        $this->from(route('security.index'))
            ->post(route('security.restore-demo.change'))
            ->assertRedirect(route('security.index'));

        $this->assertDatabaseHas('backup_restore_demos', [
            'demo_key' => 'restore-demo',
            'value' => 'Changed after backup',
        ]);

        $this->post(route('security.restore'))
            ->assertRedirect(route('security.index'))
            ->assertSessionHas('success', 'The latest backup was restored.');

        $this->assertDatabaseHas('backup_restore_demos', [
            'demo_key' => 'restore-demo',
            'value' => 'Original value before backup',
        ]);

        $this->get(route('security.index'))
            ->assertOk()
            ->assertSee('Current demo value:')
            ->assertSee('Original value before backup');
    }
}
