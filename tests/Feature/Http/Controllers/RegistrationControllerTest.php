<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RegistrationControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_reservation_form_shows_the_account_email_as_read_only(): void
    {
        $user = User::factory()->create([
            'email' => 'member@example.com',
            'role' => 'member',
        ]);
        $event = $this->createOpenEvent($user);

        $this->actingAs($user)
            ->get(route('events.show', $event))
            ->assertOk()
            ->assertSeeHtml('id="email" type="email" name="email" autocomplete="email" value="member@example.com" readonly');
    }

    public function test_reservation_uses_the_authenticated_users_email_instead_of_submitted_email(): void
    {
        $user = User::factory()->create([
            'email' => 'member@example.com',
            'role' => 'member',
        ]);
        $event = $this->createOpenEvent($user);

        $this->actingAs($user)
            ->from(route('events.show', $event))
            ->post(route('registrations.store', $event), [
                'full_name' => 'Event Member',
                'email' => 'other@example.com',
            ])
            ->assertRedirect(route('events.show', $event));

        $this->assertDatabaseHas('registrations', [
            'event_id' => $event->id,
            'email' => $user->email,
        ]);
        $this->assertDatabaseMissing('registrations', [
            'event_id' => $event->id,
            'email' => 'other@example.com',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'registration_create',
            'subject' => 'registration',
            'details' => 'Event registration created',
        ]);
    }

    public function test_phone_and_address_are_encrypted_at_rest(): void
    {
        $user = User::factory()->create(['role' => 'member']);
        $event = $this->createOpenEvent($user);
        $registration = Registration::create([
            'event_id' => $event->id,
            'full_name' => 'Event Member',
            'email' => 'member@example.com',
            'phone' => '+63 912 345 6789',
            'address' => '123 Test Street',
            'reference' => 'EVT-TEST123',
        ]);

        $raw = DB::table('registrations')->where('id', $registration->id)->first();

        $this->assertNotSame('+63 912 345 6789', $raw->phone);
        $this->assertNotSame('123 Test Street', $raw->address);
        $this->assertSame('+63 912 345 6789', $registration->fresh()->phone);
        $this->assertSame('123 Test Street', $registration->fresh()->address);
    }

    public function test_staff_can_check_in_an_attendee_once_using_the_ticket_code(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $event = $this->createOpenEvent($staff);
        $registration = Registration::create([
            'event_id' => $event->id,
            'full_name' => 'Event Member',
            'email' => 'member@example.com',
            'reference' => 'EVT-TEST123',
        ]);

        $this->actingAs($staff)
            ->get(route('registrations.index', $event))
            ->assertOk()
            ->assertSee('Check in attendee')
            ->assertSee('EVT-XXXXXXXX');

        $this->actingAs($staff)
            ->from(route('registrations.index', $event))
            ->post(route('registrations.check-in', $event), ['reference' => ' evt-test123 '])
            ->assertRedirect(route('registrations.index', $event))
            ->assertSessionHas('success', 'Event Member checked in successfully.');

        $checkedInAt = $registration->fresh()->checked_in_at;
        $this->assertNotNull($checkedInAt);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $staff->id,
            'action' => 'registration_check_in',
            'subject' => 'registration',
        ]);

        $this->actingAs($staff)
            ->from(route('registrations.index', $event))
            ->post(route('registrations.check-in', $event), ['reference' => $registration->reference])
            ->assertRedirect(route('registrations.index', $event))
            ->assertSessionHasErrors([
                'reference' => 'This attendee has already been checked in.',
            ]);

        $this->assertSame(
            $checkedInAt->toDateTimeString(),
            $registration->fresh()->checked_in_at->toDateTimeString(),
        );
        $this->assertDatabaseCount('audit_logs', 1);
    }

    public function test_check_in_rejects_another_events_ticket_and_members(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $member = User::factory()->create(['role' => 'member']);
        $event = $this->createOpenEvent($staff);
        $otherEvent = $this->createOpenEvent($staff);
        $registration = Registration::create([
            'event_id' => $event->id,
            'full_name' => 'Event Member',
            'email' => 'member@example.com',
            'reference' => 'EVT-TEST123',
        ]);

        $this->actingAs($staff)
            ->from(route('registrations.index', $otherEvent))
            ->post(route('registrations.check-in', $otherEvent), ['reference' => $registration->reference])
            ->assertRedirect(route('registrations.index', $otherEvent))
            ->assertSessionHasErrors([
                'reference' => 'That code is not registered for this event.',
            ]);

        $this->actingAs($member)
            ->post(route('registrations.check-in', $event), ['reference' => $registration->reference])
            ->assertForbidden();

        $this->assertNull($registration->fresh()->checked_in_at);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    private function createOpenEvent(User $user): Event
    {
        $startsAt = now()->addDay();

        return Event::create([
            'created_by' => $user->id,
            'title' => 'Example event',
            'description' => 'An event for testing.',
            'location' => 'Test venue',
            'hosted_by' => 'Test Host',
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHour(),
            'capacity' => 2,
            'is_active' => true,
        ]);
    }
}
