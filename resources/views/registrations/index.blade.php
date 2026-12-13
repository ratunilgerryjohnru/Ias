@extends('layout')
@section('title','Registrations')
@section('content')
<div class="container">
<div class="page-header">
    <div>
        <h1>{{ $event->title }}</h1>
        <p class="muted">{{ $registrations->total() }} {{ Str::plural('attendee', $registrations->total()) }} registered</p>
    </div>
    <a class="button button-secondary" href="{{ route('dashboard') }}">Back to dashboard</a>
</div>
<div class="card">
    <h2>Check in attendee</h2>
    <p class="muted">Enter the ticket code the attendee presents to record their attendance.</p>
    <form method="POST" action="{{ route('registrations.check-in', $event) }}">
        @csrf
        <label for="reference">Ticket code</label>
        <div class="search">
            <input id="reference" name="reference" value="{{ old('reference') }}" placeholder="EVT-XXXXXXXX" autocomplete="off" required maxlength="32">
            <button type="submit">Check in</button>
        </div>
    </form>
</div>
<div class="card table-wrap">
<table>
<thead><tr><th>Code</th><th>Name</th><th>Email</th><th>Registration</th><th>Attendance</th><th>Registered</th></tr></thead>
<tbody>
@forelse($registrations as $registration)
<tr>
    <td><span class="ref-code" style="font-size:13px;padding:4px 8px">{{ $registration->reference }}</span></td>
    <td>{{ $registration->full_name }}</td>
    <td>{{ $registration->email }}</td>
    <td><span class="pill pill-ok">{{ ucfirst($registration->status) }}</span></td>
    <td>
        @if($registration->checked_in_at)
            <span class="pill pill-ok">Checked in</span>
            <div class="muted" style="margin-top:5px;font-size:12px">{{ $registration->checked_in_at->copy()->setTimezone('Asia/Manila')->format('M j, Y g:i A') }}</div>
        @else
            <span class="pill pill-off">Not checked in</span>
        @endif
    </td>
    <td>{{ $registration->created_at->copy()->setTimezone('Asia/Manila')->format('M j, Y g:i A') }}</td>
</tr>
@empty
<tr><td colspan="6" class="empty">No registrations yet.</td></tr>
@endforelse
</tbody>
</table>{{ $registrations->links() }}
</div>
</div>
@endsection
