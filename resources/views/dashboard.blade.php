@extends('layout')
@section('title','Staff Dashboard')
@section('content')
<div style="display:flex;justify-content:space-between;align-items:center"><h1>Event Dashboard</h1><a class="button" href="{{ route('events.create') }}">Create Event</a></div>
<div class="card">
<table>
    <thead><tr><th>Event</th><th>Date</th><th>Registrations</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
    @foreach($events as $event)
    <tr>
        <td>{{ $event->title }}</td>
        <td>{{ $event->starts_at->format('M j, Y') }}</td>
        <td>{{ $event->registrations_count }} / {{ $event->capacity }}</td>
        <td>{{ $event->is_active ? 'Active' : 'Inactive' }}</td>
        <td>
            <a href="{{ route('registrations.index', $event) }}">List</a> |
            <a href="{{ route('events.edit', $event) }}">Edit</a>
            <form method="POST" action="{{ route('events.destroy', $event) }}" style="display:inline" onsubmit="return confirm('Delete this event?')">@csrf @method('DELETE')<button class="danger" style="padding:5px 8px">Delete</button></form>
        </td>
    </tr>
    @endforeach
    </tbody>
</table>
{{ $events->links() }}
</div>
@endsection
