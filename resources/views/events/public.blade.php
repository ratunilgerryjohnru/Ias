@extends('layout')
@section('title','Upcoming Events')
@section('content')
<div class="container">
<div class="page-header">
    <div>
        <h1>Upcoming events</h1>
        <p class="muted">Pick an event and reserve your seat.</p>
    </div>
    <form class="search" method="GET" action="{{ route('events.public') }}" role="search">
        <input type="search" name="q" value="{{ request('q') }}" maxlength="100" placeholder="Search by event name" aria-label="Search events">
        <button type="submit">Search</button>
    </form>
</div>

<div class="ticket-list">
@forelse($events as $event)
    <article class="ticket">
        <div class="ticket-stub">
            <span class="stub-month">{{ $event->starts_at->format('M') }}</span>
            <span class="stub-day">{{ $event->starts_at->format('j') }}</span>
            <span class="stub-weekday">{{ $event->starts_at->format('D') }}</span>
        </div>
        <div class="ticket-body">
            <h2>{{ $event->title }}</h2>
            <ul class="meta">
                <li><svg class="icon"><use href="#i-clock"/></svg>{{ $event->starts_at->format('g:i A') }} to {{ $event->ends_at->format('g:i A') }}</li>
                <li><svg class="icon"><use href="#i-pin"/></svg>{{ $event->location }}</li>
                <li><span><strong>Hosted by:</strong> {{ $event->hosted_by }}</span></li>
            </ul>
            <p class="muted">{{ Str::limit($event->description, 110) }}</p>
            <div class="ticket-foot">
                @include('events._seats', ['event' => $event])
                <a class="button button-small" href="{{ route('events.show', $event) }}">Register</a>
            </div>
        </div>
    </article>
@empty
    <div class="card empty" style="grid-column:1/-1">
        <strong>{{ request('q') ? 'No events match your search.' : 'No upcoming events yet.' }}</strong>
        <p style="margin:6px 0 0">{{ request('q') ? 'Try a shorter name, or clear the search.' : 'Check back soon.' }}</p>
    </div>
@endforelse
</div>
<div style="margin-top:24px">{{ $events->links() }}</div>
</div>
@endsection
