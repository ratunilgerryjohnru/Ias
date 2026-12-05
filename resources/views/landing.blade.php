@extends('layout')
@section('title','Secure Event Registration')
@section('content')
<div class="container">
    <section class="hero-section">
        <div>
            <span class="badge">Registration is open</span>
            <h1>Find an event. Get your ticket.</h1>
            <p>Browse upcoming events, reserve a seat in a minute, and keep your confirmation code for check-in.</p>
            <div class="hero-actions">
                <a class="button" href="{{ route('events.public') }}">Browse events</a>
                @if(auth()->user()->role === 'member')
                    <a class="button button-secondary" href="{{ route('member.dashboard') }}">My tickets</a>
                @else
                    <a class="button button-secondary" href="{{ route('dashboard') }}">Manage events</a>
                @endif
            </div>
        </div>

        <div class="hero-ticket">
            @if($next)
                <article class="ticket">
                    <div class="ticket-stub">
                        <span class="stub-month">{{ $next->starts_at->format('M') }}</span>
                        <span class="stub-day">{{ $next->starts_at->format('j') }}</span>
                        <span class="stub-weekday">{{ $next->starts_at->format('D') }}</span>
                    </div>
                    <div class="ticket-body">
                        <p class="muted" style="font-size:13px;font-weight:650">Next event</p>
                        <h2>{{ $next->title }}</h2>
                        <ul class="meta">
                            <li><svg class="icon"><use href="#i-clock"/></svg>{{ $next->starts_at->format('g:i A') }}</li>
                            <li><svg class="icon"><use href="#i-pin"/></svg>{{ $next->location }}</li>
                        </ul>
                        <div class="ticket-foot">
                            @include('events._seats', ['event' => $next])
                            <a class="button button-small" href="{{ route('events.show', $next) }}">Register</a>
                        </div>
                    </div>
                </article>
            @else
                <div class="hero-empty">
                    <strong>No upcoming events yet.</strong>
                    <p style="margin:6px 0 0">Check back soon. New events appear here as soon as they are published.</p>
                </div>
            @endif
        </div>
    </section>

    <ol class="steps">
        <li><h2>Pick an event</h2><p>See the date, place and how many seats are left.</p></li>
        <li><h2>Fill in your details</h2><p>Your name and email are enough. Phone and address are optional.</p></li>
        <li><h2>Keep your code</h2><p>You get a confirmation code to show at the door.</p></li>
    </ol>

    <div class="trust">
        <span><svg class="icon"><use href="#i-shield"/></svg> Personal details are encrypted</span>
        <span>Role-based access for staff</span>
        <span>Every change is recorded in an audit log</span>
    </div>
</div>
@endsection
