<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Event;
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
