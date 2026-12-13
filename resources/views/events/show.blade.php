@extends('layout')
@section('title',$event->title)
@section('content')
@php
    $taken  = $event->registrations_count ?? $event->registrations()->count();
    $isFull = $taken >= $event->capacity;
    $isOpen = $event->is_active && ! $isFull;
@endphp
<div class="container">
<div class="grid details-grid">
    <div class="card">
        <span class="badge">{{ $event->starts_at->format('l, M j') }}</span>
        <h1 class="event-title" style="margin-top:14px">{{ $event->title }}</h1>
        <ul class="meta" style="font-size:15px">
            <li><svg class="icon"><use href="#i-clock"/></svg>{{ $event->starts_at->format('M j, Y g:i A') }} to {{ $event->ends_at->format('g:i A') }}</li>
            <li><svg class="icon"><use href="#i-pin"/></svg>{{ $event->location }}</li>
            <li><span><strong>Hosted by:</strong> {{ $event->hosted_by }}</span></li>
        </ul>
        <p style="margin-top:18px;white-space:pre-line">{{ $event->description }}</p>
        <div style="margin-top:20px;max-width:340px">@include('events._seats', ['event' => $event])</div>
    </div>

    <div class="side-panel">
        @if(session('reference'))
            <div class="ticket ticket-confirm" role="status">
                <div class="ticket-stub"><svg><use href="#i-check"/></svg></div>
                <div class="ticket-body">
                    <h2>You are registered</h2>
                    <span class="ref-code">{{ session('reference') }}</span>
                    <p class="muted" style="font-size:14px">Keep this code and show it to the host when you arrive for check-in.</p>
                </div>
            </div>
        @endif

        <div class="card">
            <h2>Reserve your seat</h2>
            @if($isOpen)
                <form method="POST" action="{{ route('registrations.store', $event) }}">
                    @csrf
                    <label for="full_name">Full name</label>
                    <input id="full_name" name="full_name" autocomplete="name" value="{{ old('full_name', auth()->user()->name) }}" required maxlength="120">
                    <label for="email">Email</label>
                    <input id="email" type="email" name="email" autocomplete="email" value="{{ auth()->user()->email }}" readonly maxlength="255">
                    <label for="phone">Phone (optional)</label>
                    <input id="phone" name="phone" autocomplete="tel" value="{{ old('phone') }}" maxlength="20">
                    <label for="address">Address (optional)</label>
                    <textarea id="address" name="address" maxlength="500">{{ old('address') }}</textarea>
                    <button type="submit" style="margin-top:18px;width:100%">Confirm registration</button>
                </form>
            @else
                <p class="muted">{{ $isFull ? 'This event is full, so registration is closed.' : 'Registration for this event is closed.' }}</p>
                <a class="button button-secondary" href="{{ route('events.public') }}">See other events</a>
            @endif
        </div>
    </div>
</div>
</div>
@endsection
