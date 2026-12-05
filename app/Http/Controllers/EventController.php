<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\AuditLog;
use App\Models\Event;

class EventController extends Controller
{
    public function publicIndex(Request $request)
    {
        $events = Event::withCount('registrations')
            ->where('is_active', true)
            ->where('starts_at', '>=', now())
            ->when($request->query('q'), fn ($query, $term) => $query->where('title', 'like', '%' . $term . '%'))
            ->orderBy('starts_at')
            ->paginate(9)
            ->withQueryString();

        return view('events.public', compact('events'));
    }

    public function publicShow(Event $event)
    {
        $event->loadCount('registrations');
        return view('events.show', compact('event'));
    }

    public function index()
    {
        $events = Event::withCount('registrations')->latest()->paginate(12);
        $stats = [
            'events'        => Event::count(),
            'active'        => Event::where('is_active', true)->count(),
            'registrations' => \App\Models\Registration::count(),
        ];

        return view('dashboard', compact('events', 'stats'));
    }

    public function create()
    {
        return view('events.create');
    }

    public function store(Request $request)
    {
        $validated = $this->validateEvent($request);
        $validated['created_by'] = $request->user()->id;
        $event = Event::create($validated);
        $this->audit($request, 'event_create', 'event', 'Created event: ' . $event->title);
        return redirect()->route('dashboard')->with('success', 'Event created.');
    }

    public function edit(Event $event)
    {
        return view('events.edit', compact('event'));
    }

    public function update(Request $request, Event $event)
    {
        $event->update($this->validateEvent($request));
        $this->audit($request, 'event_update', 'event', 'Updated event: ' . $event->title);
        return redirect()->route('dashboard')->with('success', 'Event updated.');
    }

    public function destroy(Request $request, Event $event)
    {
        $title = $event->title;
        $event->delete();
        $this->audit($request, 'event_delete', 'event', 'Deleted event: ' . $title);
        return redirect()->route('dashboard')->with('success', 'Event deleted.');
    }

    private function validateEvent(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:3000'],
            'location' => ['required', 'string', 'max:255'],
            'hosted_by' => ['required', 'string', 'max:120'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'capacity' => ['required', 'integer', 'min:1', 'max:10000'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
    }

    private function audit(Request $request, string $action, string $subject, string $details): void
    {
        AuditLog::create([
            'user_id' => $request->user()?->id,
            'action' => $action,
            'subject' => $subject,
            'details' => $details,
            'ip_address' => $request->ip(),
        ]);
    }
}
