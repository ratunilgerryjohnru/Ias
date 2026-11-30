@extends('layout')
@section('title','Secure Event Registration')
@section('content')
<section style="text-align:center;padding:55px 12px 45px">
    <span class="badge">IT311 Information Assurance and Security</span>
    <h1 style="font-size:46px;line-height:1.12;margin:18px auto 14px;max-width:760px">Organize events. Protect every registration.</h1>
    <p class="muted" style="font-size:18px;max-width:680px;margin:0 auto 28px">
        Create events, manage attendee records, and maintain accountability with a secure role-based registration system.
    </p>
    <a class="button" href="{{ route('events.public') }}" style="padding:13px 22px">Browse Events</a>
    @guest
        <a class="button" href="{{ route('login') }}" style="padding:13px 22px;margin-left:8px">Login</a>
        <a class="button" href="{{ route('register') }}" style="padding:13px 22px;margin-left:8px;background:#9ECAE1;color:#20364b">Register</a>
    @else
        @if(auth()->user()->role === 'member')
            <a class="button" href="{{ route('member.dashboard') }}" style="padding:13px 22px;margin-left:8px;background:#9ECAE1;color:#20364b">Member Dashboard</a>
        @else
            <a class="button" href="{{ route('dashboard') }}" style="padding:13px 22px;margin-left:8px;background:#9ECAE1;color:#20364b">Management Dashboard</a>
        @endif
    @endauth
</section>

<section class="grid" style="margin-top:12px">
    <div class="card">
        <h2>Simple Registration</h2>
        <p class="muted">Attendees can discover upcoming events and submit validated registrations in one place.</p>
    </div>
    <div class="card">
        <h2>Protected Operations</h2>
        <p class="muted">Admin and Staff roles restrict event management and security functions to authorized users.</p>
    </div>
    <div class="card">
        <h2>Accountability</h2>
        <p class="muted">Logins, event changes, registrations, alerts, backups, and restores are recorded for review.</p>
    </div>
</section>

<section class="card" style="margin-top:28px;text-align:center">
    <h2>Ready to register for an event?</h2>
    <p class="muted">View upcoming schedules and submit an attendee registration.</p>
    <a class="button" href="{{ route('events.public') }}">View Upcoming Events</a>
</section>
@endsection
