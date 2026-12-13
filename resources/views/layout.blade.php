<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Event Registration')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    {{-- Display font for headings. If offline, the CSS falls back to Instrument Sans. --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,700;12..96,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
{{-- Icon sprite: reuse anywhere with <svg class="icon"><use href="#i-pin"/></svg> --}}
<svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false">
    <symbol id="i-pin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="9" r="2.5"/></symbol>
    <symbol id="i-clock" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></symbol>
    <symbol id="i-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></symbol>
    <symbol id="i-shield" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l8 3v6c0 4.5-3.2 7.8-8 9-4.8-1.2-8-4.5-8-9V6l8-3z"/></symbol>
</svg>
<header class="site-header">
    <nav class="nav-inner" aria-label="Primary navigation">
        <a class="brand" href="{{ route('home') }}">
            <span class="brand-mark" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="5" width="18" height="16" rx="3"></rect>
                    <path d="M8 3v4M16 3v4M3 10h18M8 14h3M8 18h7"></path>
                </svg>
            </span>
            <span>Event Registration</span>
        </a>
        <div class="nav-auth">
            @auth
                <a class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">Home</a>
                <a class="nav-link {{ request()->routeIs('events.public', 'events.show') ? 'active' : '' }}" href="{{ route('events.public') }}">Events</a>
                @if(auth()->user()->role === 'member')
                    <a class="nav-link {{ request()->routeIs('member.dashboard') ? 'active' : '' }}" href="{{ route('member.dashboard') }}">My tickets</a>
                @endif
                @if(in_array(auth()->user()->role, ['staff', 'admin'], true))
                    <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">Dashboard</a>
                @endif
                @if(auth()->user()->role === 'admin')
                    <a class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}">Users</a>
                    <a class="nav-link {{ request()->routeIs('security.*') ? 'active' : '' }}" href="{{ route('security.index') }}">
                        Security
                        @if($unresolvedSecurityAlertCount > 0)
                            <span aria-label="Unresolved security alerts: {{ $unresolvedSecurityAlertCount }}">({{ $unresolvedSecurityAlertCount }})</span>
                        @endif
                    </a>
                @endif
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="nav-logout" type="submit">Log out</button>
                </form>
            @else
                <a class="nav-link nav-button {{ request()->routeIs('login') ? 'active' : '' }}" href="{{ route('login') }}">Log in</a>
                <a class="nav-link nav-button primary {{ request()->routeIs('register') ? 'active' : '' }}" href="{{ route('register') }}">Create account</a>
            @endauth
        </div>
    </nav>
</header>
<main class="app-main">
    @if(session('success'))<div class="container" style="padding-bottom:0"><div class="success" role="status">{{ session('success') }}</div></div>@endif
    @if($errors->any())<div class="container" style="padding-bottom:0"><div class="error" role="alert"><strong>Please correct the following:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div></div>@endif
    @yield('content')
</main>
@stack('scripts')
</body>
</html>
