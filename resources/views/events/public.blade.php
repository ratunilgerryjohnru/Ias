@extends('layout')
@section('title','Upcoming Events')
@section('content')
<h1>Upcoming Events</h1>
<div class="grid">
@forelse($events as $event)
    <article class="card">
        <h2>{{ $event->title }}</h2>
        <p class="muted">{{ $event->starts_at->format('M j, Y g:i A') }} · {{ $event->location }}</p>
        <p>{{ Str::limit($event->description, 150) }}</p>
        <a class="button" href="{{ route('events.show', $event) }}">View & Register</a>
    </article>
@empty
    <div class="card"><p>No upcoming events are available.</p></div>
@endforelse
</div>
{{ $events->links() }}
@endsection
