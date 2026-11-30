<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        $users = User::query()
            ->select(['id', 'name', 'email', 'role'])
            ->orderBy('name')
            ->paginate(15);

        return view('users.index', compact('users'));
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', 'in:member,staff,admin'],
        ]);

        if ($user->is($request->user())) {
            return back()->withErrors(['role' => 'You cannot change your own role.']);
        }

        $previousRole = $user->role;
        $newRole = $validated['role'];

        if ($previousRole !== $newRole) {
            DB::transaction(function () use ($request, $user, $previousRole, $newRole): void {
                $user->update(['role' => $newRole]);

                AuditLog::create([
                    'user_id' => $request->user()->id,
                    'action' => 'user_role_updated',
                    'subject' => 'user',
                    'details' => "Changed role for user #{$user->id} from {$previousRole} to {$newRole}",
                    'ip_address' => $request->ip(),
                ]);
            });
        }

        return redirect()
            ->route('admin.users.index')
            ->with('success', "{$user->name}'s role is now ".ucfirst($newRole).'.');
    }
}
