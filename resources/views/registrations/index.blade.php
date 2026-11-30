@extends('layout')
@section('title','Registrations')
@section('content')
<h1>Registrations: {{ $event->title }}</h1>
<div class="card">
<table>
<thead><tr><th>Reference</th><th>Name</th><th>Email</th><th>Status</th><th>Registered</th></tr></thead>
<tbody>
@forelse($registrations as $registration)
<tr><td>{{ $registration->reference }}</td><td>{{ $registration->full_name }}</td><td>{{ $registration->email }}</td><td>{{ $registration->status }}</td><td>{{ $registration->created_at->format('M j, Y g:i A') }}</td></tr>
@empty
<tr><td colspan="5">No registrations yet.</td></tr>
@endforelse
</tbody>
</table>{{ $registrations->links() }}
</div>
@endsection
