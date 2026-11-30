@extends('layout')
@section('title','Register')
@section('content')
<div class="auth-page">
    <section class="auth-hero">
        <span class="badge" style="align-self:flex-start;background:#ffffff20;color:white">SECURE EVENT REGISTRATION</span>
        <h1>Join.<br>Explore. Register.</h1>
        <p>Create a member account to browse events and submit event registrations.</p>
    </section>
    <div class="card auth-card">
        <span class="badge">JOIN THE EVENT SYSTEM</span>
        <h1>Create an account</h1>
        <p class="muted">Use your details to register for upcoming events.</p>
        <form method="POST" action="{{ route('register.attempt') }}">
            @csrf
            <label>Full name</label>
            <input type="text" name="name" value="{{ old('name') }}" required maxlength="120">
            <label>Email address</label>
            <input type="email" name="email" value="{{ old('email') }}" required maxlength="255">
            <label>Password</label>
            <input type="password" name="password" required minlength="12">
            <small class="muted">12+ characters with uppercase, lowercase, number, and symbol.</small>
            <label>Confirm password</label>
            <input type="password" name="password_confirmation" required minlength="12">
            <button type="submit" style="margin-top:18px;width:100%">Create account →</button>
        </form>
        <div class="auth-support">
            <strong>Need help?</strong>
            <p class="muted" style="margin:6px 0 0">Contact the system administrator.</p>
        </div>
        <p class="muted" style="text-align:center;margin-top:16px">Already have an account? <a href="{{ route('login') }}">Log in</a></p>
    </div>
</div>
@endsection
