<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! App::environment(['local', 'testing'])) {
            return;
        }

        User::updateOrCreate(['email' => 'admin@example.com'], [
            'name' => 'System Administrator',
            'password' => Hash::make('Admin123!'),
            'role' => 'admin',
        ]);
        User::updateOrCreate(['email' => 'staff@example.com'], [
            'name' => 'Event Staff',
            'password' => Hash::make('Staff123!'),
            'role' => 'staff',
        ]);
        User::updateOrCreate(['email' => 'member@example.com'], [
            'name' => 'Event Member',
            'password' => Hash::make('Member123!'),
            'role' => 'member',
        ]);
    }
}
