<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Event Registration')</title>
    <style>
        :root{--navy:#3182BD;--blue:#3182BD;--light:#DEEBF7;--border:#9ECAE1;--soft:#9ECAE1}
        *{box-sizing:border-box} body{margin:0;font-family:Segoe UI,Arial,sans-serif;background:linear-gradient(135deg,#f7fbff 0%,var(--light) 100%);color:#20364b}
        nav{background:var(--navy);color:white;padding:14px 3%;margin:18px 28px 0;border-radius:12px;display:flex;align-items:center;justify-content:space-between;box-shadow:0 8px 24px #3182BD24}
        nav a{color:white;text-decoration:none;font-weight:700;margin-left:18px} nav form{display:inline}
                .nav-auth{display:flex;align-items:center}.nav-button{border:1.5px solid #9ecae1;background:transparent;padding:9px 16px;border-radius:8px}.nav-button.active,.nav-button.primary{background:#f4f9fe;color:#3182BD;border-color:white}
        .brand{font-size:20px}.container{max-width:1100px;margin:auto;padding:28px 20px}
        .card{background:white;border:1px solid var(--border);border-radius:14px;padding:22px;margin-bottom:18px;box-shadow:0 8px 24px #3182BD12}
        .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:18px}
        label{display:block;font-weight:700;margin:12px 0 6px} input,textarea,select{width:100%;padding:11px;border:1px solid var(--border);border-radius:8px;background:#fbfdff}
        button,.button{border:0;border-radius:8px;background:var(--blue);color:white;padding:10px 15px;text-decoration:none;font-weight:700;cursor:pointer;box-shadow:0 3px 8px #3182BD22}
        .danger{background:#dc2626}.muted{color:#64748b}.success,.error{padding:12px;border-radius:7px;margin-bottom:15px}.success{background:#dcfce7}.error{background:#fee2e2}
        table{width:100%;border-collapse:collapse} th,td{text-align:left;padding:10px;border-bottom:1px solid var(--border)} th{background:#DEEBF7;color:#2d668f}
        .badge{display:inline-block;background:#DEEBF7;color:#3182BD;padding:5px 9px;border-radius:999px;font-size:12px;font-weight:700}
        .auth-page{min-height:calc(100vh - 82px);display:grid;grid-template-columns:minmax(280px,1.45fr) minmax(380px,.75fr);gap:0;align-items:center;margin:14px 28px 28px;border-radius:14px;overflow:hidden;background:linear-gradient(135deg,#20364b 0%,#3182BD 100%)}
        .auth-hero{min-height:600px;height:calc(100vh - 96px);border-radius:0;padding:54px 48px;display:flex;flex-direction:column;justify-content:flex-end;color:white;background:linear-gradient(90deg,#20364bea 0%,#3182BD88 100%),linear-gradient(135deg,#3182BD 0%,#9ECAE1 100%);box-shadow:none}
        .auth-hero h1{font-size:52px;line-height:1.02;margin:15px 0 18px}.auth-hero p{max-width:520px;font-size:17px}
        .auth-card{max-width:430px;width:calc(100% - 56px);justify-self:center;margin:0}.auth-card h1{margin-top:10px}.auth-card input{background:#fafdff}
        .auth-support{border:1px solid var(--border);border-radius:9px;padding:12px;margin-top:14px;background:#fafdff}
        .auth-check{display:flex;align-items:center;gap:8px;margin-top:12px}.auth-check input{width:auto}.auth-actions{text-align:center;margin-top:14px}.auth-actions a{font-weight:700}
        @media(max-width:850px){nav{margin:10px}.auth-page{grid-template-columns:1fr;margin:10px}.auth-hero{min-height:300px;height:auto;padding:36px 28px}.auth-hero h1{font-size:38px}.auth-card{max-width:none;width:calc(100% - 28px);margin:18px}}
    </style>
</head>
<body>
<nav>
    <a class="brand" href="{{ route('home') }}">Event Registration</a>
    <div class="nav-auth">
        @auth
            <a href="{{ route('home') }}">Home</a>
            <a href="{{ route('events.public') }}">Events</a>
            @if(auth()->user()->role === 'member')
                <a href="{{ route('member.dashboard') }}">Dashboard</a>
            @endif
            @if(in_array(auth()->user()->role, ['staff', 'admin'], true))
                <a href="{{ route('dashboard') }}">Dashboard</a>
            @endif
            @if(auth()->user()->role === 'admin')
                <a href="{{ route('admin.users.index') }}">Manage Users</a>
                <a href="{{ route('security.index') }}">Security</a>
            @endif
            <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" style="margin-left:18px">Logout</button></form>
        @else
            <a class="nav-button {{ request()->routeIs('login') ? 'active' : '' }}" href="{{ route('login') }}">Login</a>
            <a class="nav-button primary {{ request()->routeIs('register') ? 'active' : '' }}" href="{{ route('register') }}">Join the system →</a>
        @endauth
    </div>
</nav>
<main class="container">
    @if(session('success'))<div class="success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="error"><strong>Please correct:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    @yield('content')
</main>
</body>
</html>
