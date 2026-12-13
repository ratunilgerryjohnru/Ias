<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\File;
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

    public function test_admin_creates_an_encrypted_database_backup(): void
    {
        $storagePath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'ias-security-test-'.getmypid();
        $this->app->useStoragePath($storagePath);
        $databaseFile = $storagePath.DIRECTORY_SEPARATOR.'database.sqlite';
        File::ensureDirectoryExists($storagePath);
        File::put($databaseFile, 'plain test database contents');
        config()->set('database.connections.sqlite.database', $databaseFile);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post('/security/backup')
            ->assertRedirect();

        $backups = File::files($storagePath.DIRECTORY_SEPARATOR.'app'.DIRECTORY_SEPARATOR.'backups');
        $this->assertCount(1, $backups);
        $this->assertStringEndsWith('.sqlite.enc', $backups[0]->getFilename());
        $encrypted = File::get($backups[0]->getRealPath());
        $decrypted = Crypt::decryptString($encrypted);

        $this->assertNotSame('plain test database contents', $encrypted);
        $this->assertSame('plain test database contents', $decrypted);
    }

    public function test_admin_restores_a_valid_encrypted_database_backup(): void
    {
        $storagePath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'ias-security-restore-test-'.getmypid();
        $this->app->useStoragePath($storagePath);
        File::ensureDirectoryExists($storagePath);
        $databasePath = $storagePath.DIRECTORY_SEPARATOR.'database.sqlite';
        $database = new \PDO('sqlite:'.$databasePath);
        $database->exec('CREATE TABLE users (id INTEGER PRIMARY KEY)');
        $database->exec('CREATE TABLE migrations (id INTEGER PRIMARY KEY)');
        $database->exec('CREATE TABLE registrations (id INTEGER PRIMARY KEY)');
        $database->exec('CREATE TABLE audit_logs (id INTEGER PRIMARY KEY, user_id INTEGER NULL, action TEXT, subject TEXT, details TEXT, ip_address TEXT, created_at TEXT, updated_at TEXT)');
        $database->exec('CREATE TABLE records (id INTEGER PRIMARY KEY, value TEXT NOT NULL)');
        $database->exec("INSERT INTO records (id, value) VALUES (1, 'before backup')");
        $backupContents = File::get($databasePath);
        $database->exec("UPDATE records SET value = 'after backup' WHERE id = 1");
        unset($database);

        $backupDirectory = $storagePath.DIRECTORY_SEPARATOR.'app'.DIRECTORY_SEPARATOR.'backups';
        File::ensureDirectoryExists($backupDirectory);
        File::put(
            $backupDirectory.DIRECTORY_SEPARATOR.'event-registration-test.sqlite.enc',
            Crypt::encryptString($backupContents)
        );
        config()->set('database.connections.sqlite.database', $databasePath);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post('/security/restore')
            ->assertRedirect()
            ->assertSessionHas('success', 'The latest backup was restored.');

        $restoredDatabase = new \PDO('sqlite:'.$databasePath);
        $restoredValue = $restoredDatabase->query('SELECT value FROM records WHERE id = 1')->fetchColumn();

        $this->assertSame('before backup', $restoredValue);
    }

    public function test_invalid_encrypted_backup_does_not_replace_the_database(): void
    {
        $storagePath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'ias-security-invalid-restore-test-'.getmypid();
        $this->app->useStoragePath($storagePath);
        File::ensureDirectoryExists($storagePath);
        $databasePath = $storagePath.DIRECTORY_SEPARATOR.'database.sqlite';
        File::put($databasePath, 'current database file');

        $backupDirectory = $storagePath.DIRECTORY_SEPARATOR.'app'.DIRECTORY_SEPARATOR.'backups';
        File::ensureDirectoryExists($backupDirectory);
        File::put(
            $backupDirectory.DIRECTORY_SEPARATOR.'event-registration-invalid.sqlite.enc',
            Crypt::encryptString('not a SQLite database')
        );
        config()->set('database.connections.sqlite.database', $databasePath);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->from('/security')
            ->post('/security/restore')
            ->assertRedirect('/security')
            ->assertSessionHasErrors([
                'backup' => 'The selected backup is not a valid application database.',
            ]);

        $this->assertSame('current database file', File::get($databasePath));
    }
}
