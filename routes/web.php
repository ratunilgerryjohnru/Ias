<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\SecurityController;
use App\Http\Controllers\UserController;
use App\Models\Event;
use App\Models\Registration;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (! auth()->check()) {
        return redirect()->route('login');
    }

    $next = Event::withCount('registrations')
        ->where('is_active', true)
        ->where('starts_at', '>=', now())
        ->orderBy('starts_at')
        ->first();

    return view('landing', compact('next'));
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.attempt');
});

Route::middleware('auth')->group(function () {
    Route::get('/member/dashboard', function () {
        $registrations = Registration::with('event')
            ->where('email', auth()->user()->email)
            ->latest()
            ->get();

        return view('member.dashboard', compact('registrations'));
    })->name('member.dashboard');
    Route::get('/events', [EventController::class, 'publicIndex'])->name('events.public');
    Route::get('/events/{event}', [EventController::class, 'publicShow'])->whereNumber('event')->name('events.show');
    Route::post('/events/{event}/register', [RegistrationController::class, 'store'])->name('registrations.store');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'role:staff,admin'])->group(function () {
    Route::get('/dashboard', [EventController::class, 'index'])->name('dashboard');
    Route::get('/events/create', [EventController::class, 'create'])->name('events.create');
    Route::post('/events', [EventController::class, 'store'])->name('events.store');
    Route::get('/events/{event}/edit', [EventController::class, 'edit'])->name('events.edit');
    Route::put('/events/{event}', [EventController::class, 'update'])->name('events.update');
    Route::delete('/events/{event}', [EventController::class, 'destroy'])->name('events.destroy');
    Route::get('/events/{event}/registrations', [RegistrationController::class, 'index'])->name('registrations.index');
    Route::post('/events/{event}/check-in', [RegistrationController::class, 'checkIn'])->name('registrations.check-in');
});

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/admin/users', [UserController::class, 'index'])->name('admin.users.index');
    Route::patch('/admin/users/{user}/role', [UserController::class, 'updateRole'])->name('admin.users.update-role');
    Route::get('/security', [SecurityController::class, 'index'])->name('security.index');
    Route::post('/security/backup', [SecurityController::class, 'backup'])->name('security.backup');
    Route::post('/security/restore', [SecurityController::class, 'restore'])->name('security.restore');
    Route::post('/security/restore-demo/reset', [SecurityController::class, 'resetRestoreDemo'])->name('security.restore-demo.reset');
    Route::post('/security/restore-demo/change', [SecurityController::class, 'changeRestoreDemo'])->name('security.restore-demo.change');
    Route::post('/security/alerts/{alert}/resolve', [SecurityController::class, 'resolveAlert'])->name('security.alerts.resolve');
});
