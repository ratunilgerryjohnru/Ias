<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\AuditLog;
use App\Models\Event;
use App\Models\Registration;
use Illuminate\Support\Str;

class RegistrationController extends Controller
{
    public function store(Request $request, Event $event)
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:120', 'regex:/^[\pL\pM\s.\'-]+$/u'],
            'email' => ['required', 'email:rfc,dns', 'max:255'],
            'phone' => ['nullable', 'string', 'regex:/^[0-9+\s()-]{7,20}$/'],
            'address' => ['nullable', 'string', 'max:500'],
        ]);

        if (! $event->is_active) abort(422, 'This event is not accepting registrations.');
        if ($event->registrations()->count() >= $event->capacity) {
            return back()->withErrors(['event' => 'This event is already full.']);
        }
        if ($event->registrations()->where('email', $validated['email'])->exists()) {
            return back()->withErrors(['email' => 'This email is already registered for the event.']);
        }

        $registration = Registration::create([
            ...$validated,
            'event_id' => $event->id,
            'reference' => 'EVT-' . strtoupper(Str::random(8)),
        ]);
        AuditLog::create([
            'user_id' => null,
            'action' => 'registration_create',
            'subject' => 'registration',
            'details' => 'Registration ' . $registration->reference . ' for event ' . $event->title,
            'ip_address' => $request->ip(),
        ]);

        return back()
            ->with('success', 'Registration confirmed. Reference: ' . $registration->reference)
            ->with('reference', $registration->reference);
    }

    public function index(Request $request, Event $event)
    {
        $registrations = $event->registrations()->latest()->paginate(20);
        return view('registrations.index', compact('event', 'registrations'));
    }
}
