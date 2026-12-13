<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\BackupRestoreDemo;
use App\Models\SecurityAlert;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

class SecurityController extends Controller
{
    public function index(): View
    {
        $alerts = SecurityAlert::latest()->paginate(15);
        $logs = AuditLog::latest()->limit(30)->get();
        $restoreDemo = BackupRestoreDemo::where('demo_key', 'restore-demo')->first();
        $backupDirectory = storage_path('app/backups');
        $backupFiles = is_dir($backupDirectory) ? File::files($backupDirectory) : [];
        $backups = collect($backupFiles)
            ->filter(fn ($file) => str_ends_with($file->getFilename(), '.sqlite.enc'))
            ->sortByDesc(fn ($file) => $file->getMTime())
            ->take(10)
            ->values();

        return view('security.index', compact('alerts', 'logs', 'backups', 'restoreDemo'));
    }

    public function backup(Request $request): RedirectResponse
    {
        $directory = storage_path('app/backups');
        if (! is_dir($directory)) {
            if (! mkdir($directory, 0755, true) && ! is_dir($directory)) {
                return back()->withErrors(['backup' => 'The backup directory could not be created.']);
            }
        }
        $source = $this->databasePath();
        if (! is_file($source) || ! is_readable($source)) {
            return back()->withErrors(['backup' => 'The database file could not be read.']);
        }

        $destination = $directory.'/event-registration-'.now()->format('Y-m-d-His').'.sqlite.enc';
        $contents = File::get($source);
        if (! File::put($destination, Crypt::encryptString($contents))) {
            return back()->withErrors(['backup' => 'The encrypted backup could not be saved.']);
        }
        $this->audit($request, 'backup_create', 'database', 'Created database backup');

        return back()->with('success', 'Database backup created securely.');
    }

    public function restore(Request $request): RedirectResponse
    {
        $backupDirectory = storage_path('app/backups');
        $backupFiles = is_dir($backupDirectory) ? File::files($backupDirectory) : [];
        $files = collect($backupFiles)
            ->filter(fn ($file) => str_ends_with($file->getFilename(), '.sqlite.enc'))
            ->sortByDesc(fn ($file) => $file->getMTime());
        if ($files->isEmpty()) {
            return back()->withErrors(['backup' => 'No backup file is available.']);
        }

        $backupPath = $files->first()->getRealPath();
        try {
            $contents = Crypt::decryptString(File::get($backupPath));
        } catch (DecryptException) {
            return back()->withErrors(['backup' => 'The selected backup could not be decrypted.']);
        }

        $temporaryDatabase = tempnam(sys_get_temp_dir(), 'ias-db-');
        if ($temporaryDatabase === false || ! File::put($temporaryDatabase, $contents)) {
            if ($temporaryDatabase !== false) {
                File::delete($temporaryDatabase);
            }

            return back()->withErrors(['backup' => 'The backup could not be prepared for restore.']);
        }

        if (! $this->isValidDatabase($temporaryDatabase)) {
            File::delete($temporaryDatabase);

            return back()->withErrors(['backup' => 'The selected backup is not a valid application database.']);
        }

        $sqliteConnectionIsInTransaction = DB::connection('sqlite')->transactionLevel() > 0;
        if (! $sqliteConnectionIsInTransaction) {
            DB::disconnect('sqlite');
        }

        $restored = copy($temporaryDatabase, $this->databasePath());
        if (! $sqliteConnectionIsInTransaction) {
            DB::reconnect('sqlite');
        }

        File::delete($temporaryDatabase);

        if (! $restored) {
            return back()->withErrors(['backup' => 'The database could not be restored.']);
        }

        $this->audit($request, 'backup_restore', 'database', 'Restored latest database backup');

        return back()->with('success', 'The latest backup was restored.');
    }

    public function resetRestoreDemo(Request $request): RedirectResponse
    {
        BackupRestoreDemo::updateOrCreate(
            ['demo_key' => 'restore-demo'],
            ['value' => 'Original value before backup']
        );
        $this->audit($request, 'backup_demo_reset', 'backup_restore_demo', 'Reset the isolated restore demo record');

        return back()->with('success', 'Demo record is ready. Back it up before changing it.');
    }

    public function changeRestoreDemo(Request $request): RedirectResponse
    {
        $demo = BackupRestoreDemo::where('demo_key', 'restore-demo')->first();
        if (! $demo) {
            return back()->withErrors(['demo' => 'Create the demo record before changing it.']);
        }

        $demo->update(['value' => 'Changed after backup']);
        $this->audit($request, 'backup_demo_change', 'backup_restore_demo', 'Changed the isolated restore demo record');

        return back()->with('success', 'Demo record changed. Restore the backup to revert it.');
    }

    public function resolveAlert(Request $request, SecurityAlert $alert): RedirectResponse
    {
        $alert->update(['resolved' => true]);
        $this->audit($request, 'security_alert_resolve', 'security', 'Resolved security alert #'.$alert->id);

        return back()->with('success', 'Security alert resolved.');
    }

    private function audit(Request $request, string $action, string $subject, string $details): void
    {
        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => $action,
            'subject' => $subject,
            'details' => $details,
            'ip_address' => $request->ip(),
        ]);
    }

    private function databasePath(): string
    {
        $database = config('database.connections.sqlite.database');

        return is_string($database) && $database !== ':memory:' ? $database : database_path('database.sqlite');
    }

    private function isValidDatabase(string $path): bool
    {
        try {
            $database = new \PDO('sqlite:'.$path);
            $integrity = $database->query('PRAGMA integrity_check')->fetchColumn();
            $tables = $database->query("SELECT name FROM sqlite_master WHERE type = 'table'")->fetchAll(\PDO::FETCH_COLUMN);

            return $integrity === 'ok'
                && in_array('users', $tables, true)
                && in_array('migrations', $tables, true)
                && in_array('registrations', $tables, true);
        } catch (\PDOException) {
            return false;
        }
    }
}
