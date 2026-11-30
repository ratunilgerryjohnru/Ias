<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\SecurityAlert;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class SecurityController extends Controller
{
    public function index()
    {
        $alerts = SecurityAlert::latest()->paginate(15);
        $logs = AuditLog::latest()->limit(30)->get();
        $backupDirectory = storage_path('app/backups');
        $backupFiles = is_dir($backupDirectory) ? File::files($backupDirectory) : [];
        $backups = collect($backupFiles)
            ->sortByDesc(fn ($file) => $file->getMTime())
            ->take(10)
            ->values();

        return view('security.index', compact('alerts', 'logs', 'backups'));
    }

    public function backup(Request $request)
    {
        $directory = storage_path('app/backups');
        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }
        $destination = $directory.'/event-registration-'.now()->format('Y-m-d-His').'.sqlite';
        copy(database_path('database.sqlite'), $destination);
        $this->audit($request, 'backup_create', 'database', 'Created database backup');

        return back()->with('success', 'Database backup created securely.');
    }

    public function restore(Request $request)
    {
        $backupDirectory = storage_path('app/backups');
        $backupFiles = is_dir($backupDirectory) ? File::files($backupDirectory) : [];
        $files = collect($backupFiles)
            ->sortByDesc(fn ($file) => $file->getMTime());
        if ($files->isEmpty()) {
            return back()->withErrors(['backup' => 'No backup file is available.']);
        }

        copy($files->first()->getRealPath(), database_path('database.sqlite'));
        $this->audit($request, 'backup_restore', 'database', 'Restored latest database backup');

        return back()->with('success', 'The latest backup was restored.');
    }

    public function resolveAlert(Request $request, SecurityAlert $alert)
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
}
