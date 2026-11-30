<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_accounts_are_not_seeded_in_production(): void
    {
        $environment = $this->app['env'];
        $this->app['env'] = 'production';

        try {
            app(DatabaseSeeder::class)->run();
        } finally {
            $this->app['env'] = $environment;
        }

        $this->assertDatabaseCount('users', 0);
    }
}
