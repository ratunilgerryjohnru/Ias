@extends('layout')
@section('title','Security Center')
@section('content')
<h1>Security Center</h1>
<div class="grid">
<div class="card">
    <h2>Backup and Restore</h2>
    <form method="POST" action="{{ route('security.backup') }}">@csrf<button>Back Up Database</button></form>
    <form method="POST" action="{{ route('security.restore') }}" onsubmit="return confirm('Restore the latest backup?')" style="margin-top:10px">@csrf<button class="danger">Restore Latest Backup</button></form>
    <h3>Recent backups</h3>
    <ul>@forelse($backups as $backup)<li>{{ $backup->getFilename() }}</li>@empty<li>No backups yet.</li>@endforelse</ul>
</div>
<div class="card">
    <h2>Intrusion Alerts</h2>
    @forelse($alerts as $alert)
    <div style="border-bottom:1px solid var(--border);padding:8px 0">
        <strong>{{ $alert->type }}</strong> — {{ $alert->message }}<br>
        <span class="muted">{{ $alert->ip_address }} · {{ $alert->created_at->format('M j, Y g:i A') }}</span>
        @if(!$alert->resolved)<form method="POST" action="{{ route('security.resolve', $alert) }}" style="display:inline">@csrf<button style="margin-top:6px">Resolve</button></form>@else <span class="badge">Resolved</span>@endif
    </div>
    @empty<p>No intrusion alerts.</p>@endforelse
</div>
</div>
<div class="card">
<h2>Audit Log</h2>
<table><thead><tr><th>Time</th><th>User</th><th>Action</th><th>Details</th><th>IP</th></tr></thead><tbody>
@forelse($logs as $log)<tr><td>{{ $log->created_at->format('M j, Y g:i A') }}</td><td>{{ $log->user_id ?? 'Public' }}</td><td>{{ $log->action }}</td><td>{{ $log->details }}</td><td>{{ $log->ip_address }}</td></tr>@empty<tr><td colspan="5">No audit entries.</td></tr>@endforelse
</tbody></table>
</div>
@endsection
