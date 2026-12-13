<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Event;
use App\Models\Registration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RegistrationController extends Controller
{
    public function store(Request $request, Event $event)
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:120', 'regex:/^[\pL\pM\s.\'-]+$/u'],
            'phone' => ['nullable', 'string', 'regex:/^[0-9+\s()-]{7,20}$/'],
            'address' => ['nullable', 'string', 'max:500'],
        ]);
        $validated['email'] = $request->user()->email;

        if (! $event->is_active) {
            abort(422, 'This event is not accepting registrations.');
        }
        if ($event->registrations()->count() >= $event->capacity) {
            return back()->withErrors(['event' => 'This event is already full.']);
        }
        if ($event->registrations()->where('email', $validated['email'])->exists()) {
            return back()->withErrors(['email' => 'This email is already registered for the event.']);
        }

        $registration = Registration::create([
            ...$validated,
            'event_id' => $event->id,
            'reference' => 'EVT-'.strtoupper(Str::random(8)),
        ]);
        AuditLog::create([
            'user_id' => null,
            'action' => 'registration_create',
            'subject' => 'registration',
            'details' => 'Event registration created',
            'ip_address' => $request->ip(),
        ]);

        return back()
            ->with('success', 'Registration confirmed. Reference: '.$registration->reference)
            ->with('reference', $registration->reference);
    }

    public function index(Request $request, Event $event)
    {
        $registrations = $event->registrations()->latest()->paginate(20);

        return view('registrations.index', compact('event', 'registrations'));
    }

    public function checkIn(Request $request, Event $event): RedirectResponse
    {
        $validated = $request->validate([
            'reference' => ['required', 'string', 'max:32'],
        ], [], ['reference' => 'ticket code']);

        $reference = strtoupper(trim($validated['reference']));
        $registration = $event->registrations()
            ->where('reference', $reference)
            ->first();

        if (! $registration) {
            return back()
                ->withErrors(['reference' => 'That code is not registered for this event.'])
                ->withInput();
        }

        $checkedInAt = now();
        $wasCheckedIn = DB::transaction(function () use ($request, $event, $registration, $checkedInAt): bool {
            $updated = Registration::query()
                ->whereKey($registration->id)
                ->where('event_id', $event->id)
                ->whereNull('checked_in_at')
                ->update([
                    'checked_in_at' => $checkedInAt,
                    'updated_at' => $checkedInAt,
                ]);

            if ($updated !== 1) {
                return false;
            }

            AuditLog::create([
                'user_id' => $request->user()->id,
                'action' => 'registration_check_in',
                'subject' => 'registration',
                'details' => 'Checked in attendee for event: '.$event->title,
                'ip_address' => $request->ip(),
            ]);

            return true;
        });

        if (! $wasCheckedIn) {
            return back()
                ->withErrors(['reference' => 'This attendee has already been checked in.'])
                ->withInput();
        }

        return back()->with('success', $registration->full_name.' checked in successfully.');
    }
}
