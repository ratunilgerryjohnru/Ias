<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\SecurityAlert;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', 'regex:/^[\pL\pM\s.\'-]+$/u'],
            'email' => ['required', 'email:rfc,dns', 'max:255', 'unique:users,email'],
            'password' => [
                'required',
                'confirmed',
                Password::min(12)->mixedCase()->numbers()->symbols(),
            ],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'member',
        ]);

        AuditLog::create([
            'user_id' => $user->id,
            'action' => 'account_register',
            'subject' => 'user',
            'details' => 'New member account registered',
            'ip_address' => $request->ip(),
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('home')->with('success', 'Member account created successfully.');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $credentials['email'])->first();
        if (! $user) {
            $this->failedLogin($request, null, $credentials['email']);
            return back()->withErrors(['email' => 'Invalid credentials.'])->onlyInput('email');
        }

        if ($user->locked_until && $user->locked_until->isFuture()) {
            return back()->withErrors(['email' => 'Account locked. Try again after 15 minutes.'])->onlyInput('email');
        }

        if (Hash::check($credentials['password'], $user->password)) {
            $user->update(['failed_attempts' => 0, 'locked_until' => null]);
            Auth::login($user);
            $request->session()->regenerate();
            AuditLog::create([
                'user_id' => $user->id,
                'action' => 'login',
                'subject' => 'user',
                'details' => 'Successful login',
                'ip_address' => $request->ip(),
            ]);
            if (in_array($user->role, ['staff', 'admin'], true)) {
                return redirect()->route('dashboard');
            }
            return redirect()->route('member.dashboard');
        }

        $this->failedLogin($request, $user, $credentials['email']);
        return back()->withErrors(['email' => 'Invalid credentials.'])->onlyInput('email');
    }

    private function failedLogin(Request $request, ?User $user, string $email): void
    {
        if ($user) {
            $attempts = $user->failed_attempts + 1;
            $update = ['failed_attempts' => $attempts];
            if ($attempts >= 3) {
                $update['locked_until'] = now()->addMinutes(15);
                SecurityAlert::create([
                    'user_id' => $user->id,
                    'email' => $email,
                    'type' => 'Repeated failed logins',
                    'message' => 'Three or more failed login attempts triggered account lockout.',
                    'ip_address' => $request->ip(),
                ]);
            }
            $user->update($update);
        }

        AuditLog::create([
            'user_id' => $user?->id,
            'action' => 'login_failed',
            'subject' => 'user',
            'details' => 'Failed login attempt for ' . $email,
            'ip_address' => $request->ip(),
        ]);
    }

    public function logout(Request $request)
    {
        if ($request->user()) {
            AuditLog::create([
                'user_id' => $request->user()->id,
                'action' => 'logout',
                'subject' => 'user',
                'details' => 'User logged out',
                'ip_address' => $request->ip(),
            ]);
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('home');
    }
}
