@extends('layout')
@section('title',$event->title)
@section('content')
<div class="grid" style="grid-template-columns:1.4fr 1fr">
    <div class="card">
        <span class="badge">Upcoming Event</span>
        <h1>{{ $event->title }}</h1>
        <p><strong>When:</strong> {{ $event->starts_at->format('M j, Y g:i A') }} to {{ $event->ends_at->format('g:i A') }}</p>
        <p><strong>Where:</strong> {{ $event->location }}</p>
        <p>{{ $event->description }}</p>
        <p class="muted">{{ $event->registrations()->count() }} / {{ $event->capacity }} registered</p>
    </div>
    <div class="card">
        <h2>Register</h2>
        <form method="POST" action="{{ route('registrations.store', $event) }}">
            @csrf
            <label>Full name</label><input name="full_name" value="{{ old('full_name') }}" required maxlength="120">
            <label>Email</label><input type="email" name="email" value="{{ old('email') }}" required maxlength="255">
            <label>Phone (optional)</label><input name="phone" value="{{ old('phone') }}" maxlength="20">
            <label>Address (optional)</label><textarea name="address" maxlength="500">{{ old('address') }}</textarea>
            <button type="submit" style="margin-top:16px">Confirm Registration</button>
        </form>
    </div>
</div>
@endsection
