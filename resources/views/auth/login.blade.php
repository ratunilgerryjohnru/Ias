@extends('layout')
@section('title','Login')
@section('content')
<div class="auth-page">
    <section class="auth-hero">
        <span class="badge" style="align-self:flex-start">Event registration</span>
        <h1>Your seat is waiting.</h1>
        <p>Log in to browse events, register in a minute, and keep your tickets in one place.</p>
    </section>
    <div class="card auth-card">
        <h1>Log in</h1>
        <p class="muted">Welcome back. Enter your account details.</p>
        <form method="POST" action="{{ route('login.attempt') }}">
            @csrf
            <label for="email">Email address</label>
            <input id="email" type="email" name="email" autocomplete="username" value="{{ old('email') }}" required maxlength="255">
            <label for="password">Password</label>
            <input id="password" type="password" name="password" autocomplete="current-password" required>
            <label class="auth-check"><input type="checkbox" name="remember" value="1"> Keep me signed in</label>
            <button type="submit" style="margin-top:18px;width:100%">Log in</button>
        </form>
        <div class="auth-actions">
            <p class="muted">New here? <a href="{{ route('register') }}">Create an account</a></p>
        </div>
        <p class="muted privacy-note" role="note">For security, account, registration, and administrative activity is recorded in an admin-only audit log. Entries older than 30 days are purged daily; stored IP addresses are masked.</p>
    </div>
</div>
@endsection
