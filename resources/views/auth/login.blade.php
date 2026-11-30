@extends('layout')
@section('title','Login')
@section('content')
<div class="auth-page">
    <section class="auth-hero">
        <span class="badge" style="align-self:flex-start;background:#ffffff20;color:white">SECURE EVENT REGISTRATION</span>
        <h1>Register.<br>Attend. Connect.</h1>
        <p>Discover upcoming events and securely manage your registration account.</p>
    </section>
    <div class="card auth-card">
        <span class="badge">WELCOME BACK</span>
        <h1>Log in</h1>
        <p class="muted">Sign in to browse and manage events.</p>
        <form method="POST" action="{{ route('login.attempt') }}">
            @csrf
            <label>Email address</label><input type="email" name="email" value="{{ old('email') }}" required maxlength="255">
            <label>Password</label><input type="password" name="password" required>
            <label class="auth-check"><input type="checkbox" name="remember" value="1"> Keep me signed in</label>
            <button type="submit" style="margin-top:18px;width:100%">Log in →</button>
        </form>
        <div class="auth-support">
            <strong>Need help?</strong>
            <p class="muted" style="margin:6px 0 0">Use an example account or contact the system administrator.</p>
        </div>
        <div class="auth-actions">
            <p class="muted">Forgot your password?</p>
            <p class="muted">New to the system? <a href="{{ route('register') }}">Create an account</a></p>
        </div>
    </div>
</div>
@endsection
