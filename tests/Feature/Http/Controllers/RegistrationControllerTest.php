<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_registration_gives_the_member_a_ticket_code_for_check_in(): void
    {
        $member = User::factory()->create([
            'email' => 'member@example.com',
            'role' => 'member',
        ]);
        $event = $this->createOpenEvent($member);

        $this->actingAs($member)
            ->from(route('events.show', $event))
            ->post(route('registrations.store', $event), [
                'full_name' => 'Event Member',
            ])
            ->assertRedirect(route('events.show', $event))
            ->assertSessionHas('reference');

        $registration = Registration::where('event_id', $event->id)
            ->where('email', $member->email)
            ->firstOrFail();

        $this->actingAs($member)
            ->get(route('member.dashboard'))
            ->assertOk()
            ->assertSee($registration->reference);
    }

    public function test_staff_can_check_in_an_attendee_using_the_ticket_code(): void
    {
        $member = User::factory()->create([
            'email' => 'member@example.com',
            'role' => 'member',
        ]);
        $staff = User::factory()->create(['role' => 'staff']);
        $event = $this->createOpenEvent($staff);
        $registration = $this->createRegistration($event, 'EVT-ABCD1234');

        $this->actingAs($staff)
            ->get(route('registrations.index', $event))
            ->assertOk()
            ->assertSee('Check in attendee')
            ->assertSee('EVT-XXXXXXXX');

        $this->actingAs($staff)
            ->from(route('registrations.index', $event))
            ->post(route('registrations.check-in', $event), [
                'reference' => strtolower($registration->reference),
            ])
            ->assertRedirect(route('registrations.index', $event))
            ->assertSessionHas('success', 'Event Member checked in successfully.');

        $this->assertNotNull($registration->fresh()->checked_in_at);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $staff->id,
            'action' => 'registration_check_in',
            'subject' => 'registration',
        ]);

        $this->actingAs($member)
            ->get(route('member.dashboard'))
            ->assertOk()
            ->assertSee($registration->reference)
            ->assertSee('Checked in');
    }

    public function test_member_cannot_check_in_an_attendee(): void
    {
        $member = User::factory()->create(['role' => 'member']);
        $event = $this->createOpenEvent($member);
        $registration = $this->createRegistration($event, 'EVT-ABCD1234');

        $this->actingAs($member)
            ->post(route('registrations.check-in', $event), [
                'reference' => $registration->reference,
            ])
            ->assertForbidden();

        $this->assertNull($registration->fresh()->checked_in_at);
    }

    public function test_unauthenticated_guest_is_redirected_from_checking_in(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $event = $this->createOpenEvent($staff);
        $registration = $this->createRegistration($event, 'EVT-ABCD1234');

        $this->from(route('registrations.index', $event))
            ->post(route('registrations.check-in', $event), [
                'reference' => $registration->reference,
            ])
            ->assertRedirect(route('login'));

        $this->assertNull($registration->fresh()->checked_in_at);
    }

    public function test_ticket_code_for_another_event_does_not_check_in_the_attendee(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $event = $this->createOpenEvent($staff);
        $otherEvent = $this->createOpenEvent($staff);
        $registration = $this->createRegistration($event, 'EVT-ABCD1234');

        $this->actingAs($staff)
            ->from(route('registrations.index', $otherEvent))
            ->post(route('registrations.check-in', $otherEvent), [
                'reference' => $registration->reference,
            ])
            ->assertRedirect(route('registrations.index', $otherEvent))
            ->assertSessionHasErrors([
                'reference' => 'That code is not registered for this event.',
            ]);

        $this->assertNull($registration->fresh()->checked_in_at);
    }

    public function test_ticket_code_is_required_for_check_in(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $event = $this->createOpenEvent($staff);

        $this->actingAs($staff)
            ->from(route('registrations.index', $event))
            ->post(route('registrations.check-in', $event), [])
            ->assertRedirect(route('registrations.index', $event))
            ->assertSessionHasErrors([
                'reference' => 'The ticket code field is required.',
            ]);
    }

    public function test_overlong_ticket_code_is_rejected(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $event = $this->createOpenEvent($staff);

        $this->actingAs($staff)
            ->from(route('registrations.index', $event))
            ->post(route('registrations.check-in', $event), [
                'reference' => str_repeat('X', 33),
            ])
            ->assertRedirect(route('registrations.index', $event))
            ->assertSessionHasErrors([
                'reference' => 'The ticket code field must not be greater than 32 characters.',
            ]);
    }

    public function test_attendee_cannot_be_checked_in_twice(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $event = $this->createOpenEvent($staff);
        $registration = $this->createRegistration($event, 'EVT-ABCD1234');

        $this->freezeTime();

        $this->actingAs($staff)
            ->from(route('registrations.index', $event))
            ->post(route('registrations.check-in', $event), [
                'reference' => $registration->reference,
            ])
            ->assertSessionHas('success');

        $checkedInAt = $registration->fresh()->checked_in_at;

        $this->travel(1)->minutes();

        $this->actingAs($staff)
            ->from(route('registrations.index', $event))
            ->post(route('registrations.check-in', $event), [
                'reference' => $registration->reference,
            ])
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

    private function createRegistration(Event $event, string $reference): Registration
    {
        return Registration::create([
            'event_id' => $event->id,
            'full_name' => 'Event Member',
            'email' => 'member@example.com',
            'status' => 'confirmed',
            'reference' => $reference,
        ]);
    }
}
