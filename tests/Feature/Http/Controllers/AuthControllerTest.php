<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_failed_login_audit_omits_email_and_stores_a_masked_ip(): void
    {
        $email = 'unknown@example.test';

        $this->from(route('login'))
            ->post(route('login.attempt'), [
                'email' => $email,
                'password' => 'incorrect-password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email']);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'login_failed',
            'details' => 'Failed login attempt',
            'ip_address' => '127.0.0.0',
        ]);
        $this->assertDatabaseMissing('audit_logs', [
            'details' => 'Failed login attempt for '.$email,
        ]);
    }

    public function test_login_and_registration_pages_disclose_audit_log_retention(): void
    {
        $notice = 'For security, account, registration, and administrative activity is recorded in an admin-only audit log. Entries older than 30 days are purged daily; stored IP addresses are masked.';

        $this->get(route('login'))
            ->assertOk()
            ->assertSee($notice);

        $this->get(route('register'))
            ->assertOk()
            ->assertSee($notice);
    }

    public function test_registration_stores_a_salted_password_hash_and_accepts_the_correct_password(): void
    {
        $password = 'Secure12345!';

        $response = $this->post(route('register.attempt'), [
            'name' => 'Secure Member',
            'email' => 'secure.member@gmail.com',
            'password' => $password,
            'password_confirmation' => $password,
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('home'));

        $user = User::where('email', 'secure.member@gmail.com')->firstOrFail();
        $storedPassword = DB::table('users')->where('id', $user->id)->value('password');

        $this->assertNotSame($password, $storedPassword);
        $this->assertTrue(Hash::check($password, $storedPassword));
        $this->assertTrue(Hash::check($password, $user->password));

        $this->post(route('logout'))
            ->assertRedirect('/');

        $this->post(route('login.attempt'), [
            'email' => 'secure.member@gmail.com',
            'password' => $password,
        ])->assertRedirect(route('member.dashboard'));
    }

    public function test_registration_rejects_a_weak_password(): void
    {
        $this->from(route('register'))
            ->post(route('register.attempt'), [
                'name' => 'Secure Member',
                'email' => 'secure.member@gmail.com',
                'password' => 'weak123',
                'password_confirmation' => 'weak123',
            ])
            ->assertRedirect(route('register'))
            ->assertInvalid(['password']);

        $this->assertDatabaseMissing('users', [
            'email' => 'secure.member@gmail.com',
        ]);
    }
}
