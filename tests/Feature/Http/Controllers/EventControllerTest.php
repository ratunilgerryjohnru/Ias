<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EventControllerTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('eventManagerRoles')]
    public function test_event_manager_can_set_host_and_members_can_see_it(string $role): void
    {
        $this->freezeTime();
        $manager = User::factory()->create(['role' => $role]);

        $this->actingAs($manager)
            ->post(route('events.store'), [
                'title' => 'Community Meetup',
                'description' => 'An event for the community.',
                'location' => 'Community Hall',
                'hosted_by' => 'Alex Rivera',
                'starts_at' => now()->addDay()->format('Y-m-d H:i:s'),
                'ends_at' => now()->addDay()->addHours(2)->format('Y-m-d H:i:s'),
                'capacity' => 25,
                'is_active' => true,
            ])
            ->assertRedirect(route('dashboard'));

        $event = Event::where('title', 'Community Meetup')->firstOrFail();

        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'created_by' => $manager->id,
            'hosted_by' => 'Alex Rivera',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'event_create',
            'subject' => 'event',
            'details' => 'Created event: Community Meetup',
        ]);

        $member = User::factory()->create(['role' => 'member']);

        $this->actingAs($member)
            ->get(route('events.public'))
            ->assertOk()
            ->assertSee('Hosted by:')
            ->assertSee('Alex Rivera');

        $this->actingAs($member)
            ->get(route('events.show', $event))
            ->assertOk()
            ->assertSee('Hosted by:')
            ->assertSee('Alex Rivera');
    }

    public function test_host_name_is_required_when_creating_an_event(): void
    {
        $this->freezeTime();
        $manager = User::factory()->create(['role' => 'staff']);

        $this->actingAs($manager)
            ->from(route('events.create'))
            ->post(route('events.store'), [
                'title' => 'Community Meetup',
                'description' => 'An event for the community.',
                'location' => 'Community Hall',
                'starts_at' => now()->addDay()->format('Y-m-d H:i:s'),
                'ends_at' => now()->addDay()->addHours(2)->format('Y-m-d H:i:s'),
                'capacity' => 25,
                'is_active' => true,
            ])
            ->assertRedirect(route('events.create'))
            ->assertSessionHasErrors([
                'hosted_by' => 'The hosted by field is required.',
            ]);

        $this->assertDatabaseMissing('events', [
            'title' => 'Community Meetup',
        ]);
    }

    public static function eventManagerRoles(): array
    {
        return [
            'host' => ['staff'],
            'admin' => ['admin'],
        ];
    }
}
