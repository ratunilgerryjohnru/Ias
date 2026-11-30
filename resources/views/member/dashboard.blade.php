@extends('layout')
@section('title','Member Dashboard')
@section('content')
<div style="display:flex;justify-content:space-between;align-items:center">
    <div>
        <span class="badge">Member Dashboard</span>
        <h1>Welcome, {{ auth()->user()->name }}</h1>
    </div>
    <a class="button" href="{{ route('events.public') }}">Browse Events</a>
</div>

<div class="grid" style="margin-top:20px">
    <div class="card">
        <h2>My Registrations</h2>
        <p class="muted">Register for an upcoming event and keep the confirmation reference.</p>
        <a class="button" href="{{ route('events.public') }}">View Events</a>
    </div>
    <div class="card">
        <h2>My Account</h2>
        <p><strong>Name:</strong> {{ auth()->user()->name }}</p>
        <p><strong>Email:</strong> {{ auth()->user()->email }}</p>
        <p><span class="badge">Member</span></p>
    </div>
    <div class="card">
        <h2>Privacy and Security</h2>
        <p class="muted">Personal registration details are validated and protected. Never share your password or account.</p>
    </div>
</div>
@endsection
