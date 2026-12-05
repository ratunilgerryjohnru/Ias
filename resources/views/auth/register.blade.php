@extends('layout')
@section('title','Register')
@section('content')
<div class="auth-page">
    <section class="auth-hero">
        <span class="badge" style="align-self:flex-start">Free to join</span>
        <h1>Join in. Show up.</h1>
        <p>Create an account to register for events and keep every confirmation code.</p>
    </section>
    <div class="card auth-card">
        <h1>Create an account</h1>
        <p class="muted">It takes under a minute.</p>
        <form method="POST" action="{{ route('register.attempt') }}">
            @csrf
            <label for="name">Full name</label>
            <input id="name" type="text" name="name" autocomplete="name" value="{{ old('name') }}" required maxlength="120">
            <label for="email">Email address</label>
            <input id="email" type="email" name="email" autocomplete="email" value="{{ old('email') }}" required maxlength="255">
            <label for="password">Password</label>
            <input id="password" type="password" name="password" autocomplete="new-password" required minlength="12" aria-describedby="strength-text">
            <div class="strength" aria-live="polite">
                <div class="meter"><span id="strength-bar" data-level="0"></span></div>
                <p class="strength-text" id="strength-text">Use 12+ characters with upper and lower case, a number and a symbol.</p>
            </div>
            <label for="password_confirmation">Confirm password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required minlength="12">
            <button type="submit" style="margin-top:18px;width:100%">Create account</button>
        </form>
        <p class="muted" style="text-align:center;margin-top:16px">Already have an account? <a href="{{ route('login') }}">Log in</a></p>
        <p class="muted privacy-note" role="note">For security, account, registration, and administrative activity is recorded in an admin-only audit log. Entries older than 30 days are purged daily; stored IP addresses are masked.</p>
    </div>
</div>
@endsection

@push('scripts')
<script>
// Password strength meter. This is only a hint for the user.
// The real password rules are still enforced by the server.
(function () {
    const input = document.getElementById('password');
    const bar = document.getElementById('strength-bar');
    const text = document.getElementById('strength-text');
    const hint = text.textContent;
    const rules = [
        v => v.length >= 12,
        v => /[A-Z]/.test(v),
        v => /[a-z]/.test(v),
        v => /[0-9]/.test(v),
        v => /[^A-Za-z0-9]/.test(v),
    ];
    const labels = ['Too weak', 'Too weak', 'Weak', 'Fair', 'Almost there', 'Strong'];

    input.addEventListener('input', function () {
        const score = rules.filter(rule => rule(input.value)).length;
        bar.style.width = (score / rules.length * 100) + '%';
        bar.dataset.level = score;
        text.textContent = input.value ? labels[score] : hint;
    });
})();
</script>
@endpush
