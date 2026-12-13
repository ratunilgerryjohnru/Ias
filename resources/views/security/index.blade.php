@extends('layout')
@section('title','Security Center')
@section('content')
<div class="container">
<div class="page-header">
    <div><h1>Security center</h1><p class="muted">Backups, intrusion alerts and the audit trail.</p></div>
</div>
<div class="grid">
<div class="card">
    <h2>Backup and restore</h2>
    <p class="muted">Backups are encrypted with Laravel AES-256 encryption.</p>
    <div class="stack">
        <form method="POST" action="{{ route('security.backup') }}">@csrf<button>Back up database</button></form>
        <form method="POST" action="{{ route('security.restore') }}" onsubmit="return confirm('Restore the latest backup?')">@csrf<button class="danger">Restore latest backup</button></form>
    </div>
    <h3>Recent backups</h3>
    <ul style="margin:0;padding-left:20px">@forelse($backups as $backup)<li>{{ $backup->getFilename() }}</li>@empty<li class="muted">No backups yet.</li>@endforelse</ul>
</div>
<div class="card">
    <h2>Encryption</h2>
    <p class="muted">Sensitive registration fields use Laravel AES-256 encryption. Database backups are also encrypted before storage.</p>
    <div><span class="pill pill-ok">AES-256 Enabled</span></div>
</div>
<div class="card">
    <h2>Intrusion alerts</h2>
    @forelse($alerts as $alert)
    <div class="alert-row">
        <div><span class="pill {{ $alert->resolved ? 'pill-ok' : 'pill-warn' }}">{{ $alert->resolved ? 'Resolved' : 'Needs attention' }}</span> <strong>{{ $alert->type }}</strong></div>
        <div>{{ $alert->message }}</div>
        <span class="muted" style="font-size:13px">{{ $alert->ip_address }} · {{ $alert->created_at->copy()->setTimezone('Asia/Manila')->format('M j, Y g:i A') }}</span>
        @if(!$alert->resolved)
            <form method="POST" action="{{ route('security.alerts.resolve', $alert) }}">@csrf<button class="button-small button-secondary" style="margin-top:6px;color:var(--ink)">Mark resolved</button></form>
        @endif
    </div>
    @empty<p class="muted">No intrusion alerts.</p>@endforelse
</div>
</div>
<div class="card">
    <h2>Restore demo record</h2>
    <p class="muted">Use this isolated record to demonstrate that restoring a backup reverts a changed value. Restore replaces the entire database and discards all changes made after the selected backup.</p>
    <p>Current demo value: <strong>{{ $restoreDemo?->value ?? 'Demo record not created' }}</strong></p>
    <div class="stack">
        <form method="POST" action="{{ route('security.restore-demo.reset') }}">@csrf<button class="button-secondary">Create/reset demo record</button></form>
        <form method="POST" action="{{ route('security.restore-demo.change') }}">@csrf<button class="button-secondary">Change demo record</button></form>
    </div>
    <ol style="margin:16px 0 0;padding-left:20px">
        <li>Create/reset the demo record.</li>
        <li>Click <strong>Back up database</strong> above.</li>
        <li>Click <strong>Change demo record</strong>; its value changes to “Changed after backup”.</li>
        <li>Click <strong>Restore latest backup</strong>; verify the value returns to “Original value before backup”.</li>
    </ol>
</div>
<div class="card table-wrap">
<h2 style="padding:20px 16px 0">Audit log</h2>
<p class="muted" style="margin:0;padding:0 16px 12px">Entries older than 30 days are purged daily; IP addresses are masked before storage.</p>
<table><thead><tr><th>Time</th><th>User</th><th>Action</th><th>Details</th><th>Masked IP</th></tr></thead><tbody>
@forelse($logs as $log)<tr><td>{{ $log->created_at->copy()->setTimezone('Asia/Manila')->format('M j, Y g:i A') }}</td><td>{{ $log->user_id ?? 'Public' }}</td><td>{{ $log->action }}</td><td>{{ $log->details }}</td><td>{{ $log->ip_address }}</td></tr>@empty<tr><td colspan="5" class="empty">No audit entries.</td></tr>@endforelse
</tbody></table></div>
</div>
@endsection
