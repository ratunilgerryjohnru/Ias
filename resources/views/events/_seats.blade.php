{{-- Seats meter. Usage: @include('events._seats', ['event' => $event]) --}}
@php
    $taken = $event->registrations_count ?? $event->registrations()->count();
    $left  = max($event->capacity - $taken, 0);
    $pct   = $event->capacity > 0 ? min(100, (int) round($taken / $event->capacity * 100)) : 0;
    $state = $left === 0 ? 'full' : ($pct >= 80 ? 'low' : 'open');
@endphp
<div class="seats seats-{{ $state }}">
    <div class="meter" role="progressbar" aria-label="Seats taken" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $pct }}">
        <span style="width: {{ $pct }}%"></span>
    </div>
    <p class="seats-label">
        @if($state === 'full')
            Event is full
        @elseif($state === 'low')
            Only {{ $left }} {{ Str::plural('seat', $left) }} left
        @else
            {{ $left }} of {{ $event->capacity }} seats open
        @endif
    </p>
</div>
