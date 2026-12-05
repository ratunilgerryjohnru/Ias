@extends('layout')
@section('title','Staff Dashboard')
@section('content')
<div class="container">
<div class="page-header">
    <div><h1>Event dashboard</h1><p class="muted">Create events and watch registrations come in.</p></div>
    <a class="button" href="{{ route('events.create') }}">Create event</a>
</div>

<div class="stat-grid">
    <div class="stat"><span class="stat-num">{{ $stats['events'] ?? $events->total() }}</span><span class="stat-label">Events</span></div>
    <div class="stat"><span class="stat-num">{{ $stats['active'] ?? $events->where('is_active', true)->count() }}</span><span class="stat-label">Open for registration</span></div>
    <div class="stat"><span class="stat-num">{{ $stats['registrations'] ?? $events->sum('registrations_count') }}</span><span class="stat-label">Total registrations</span></div>
</div>

<div class="card table-wrap">
<table>
    <thead><tr><th>Event</th><th>Date</th><th style="min-width:180px">Seats</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
    @forelse($events as $event)
    <tr>
        <td><strong>{{ $event->title }}</strong><br><span class="muted" style="font-size:13px">{{ $event->location }}</span></td>
        <td>{{ $event->starts_at->format('M j, Y') }}</td>
        <td>@include('events._seats', ['event' => $event])</td>
        <td><span class="pill {{ $event->is_active ? 'pill-ok' : 'pill-off' }}">{{ $event->is_active ? 'Open' : 'Closed' }}</span></td>
        <td>
            <div class="table-actions">
            <a href="{{ route('registrations.index', $event) }}">Attendees</a>
            <a href="{{ route('events.edit', $event) }}">Edit</a>
            <form method="POST" action="{{ route('events.destroy', $event) }}" onsubmit="return confirm('Delete this event?')">@csrf @method('DELETE')<button class="danger button-small">Delete</button></form>
            </div>
        </td>
    </tr>
    @empty
    <tr><td colspan="5" class="empty">No events yet. Create your first event to get started.</td></tr>
    @endforelse
    </tbody>
</table>
{{ $events->links() }}
</div>
</div>
@endsection
