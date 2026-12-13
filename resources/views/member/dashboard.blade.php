@extends('layout')
@section('title','My tickets')
@section('content')
<div class="container">
<div class="page-header">
    <div>
        <h1>Hi, {{ auth()->user()->name }}</h1>
        <p class="muted">Your registrations and confirmation codes are here.</p>
    </div>
    <a class="button" href="{{ route('events.public') }}">Browse events</a>
</div>

<h2 style="margin-bottom:14px">My tickets</h2>
<div class="ticket-list">
@forelse($registrations as $registration)
    <article class="ticket">
        <div class="ticket-stub">
            <span class="stub-month">{{ $registration->event->starts_at->format('M') }}</span>
            <span class="stub-day">{{ $registration->event->starts_at->format('j') }}</span>
            <span class="stub-weekday">{{ $registration->event->starts_at->format('D') }}</span>
        </div>
        <div class="ticket-body">
            <h2>{{ $registration->event->title }}</h2>
            <ul class="meta">
                <li><svg class="icon"><use href="#i-clock"/></svg>{{ $registration->event->starts_at->format('g:i A') }}</li>
                <li><svg class="icon"><use href="#i-pin"/></svg>{{ $registration->event->location }}</li>
            </ul>
            <div class="ticket-foot">
                <span class="ref-code" style="font-size:15px">{{ $registration->reference }}</span>
                <span class="pill pill-ok">{{ $registration->checked_in_at ? 'Checked in' : ucfirst($registration->status) }}</span>
            </div>
        </div>
    </article>
@empty
    <div class="card empty" style="grid-column:1/-1">
        <strong>No tickets yet.</strong>
        <p style="margin:6px 0 14px">Register for an event and your ticket will show up here.</p>
        <a class="button" href="{{ route('events.public') }}">Find an event</a>
    </div>
@endforelse
</div>

</div>
@endsection
