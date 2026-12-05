@extends('layout')
@section('title', 'Manage Users')
@section('content')
<div class="container">
<div class="page-header">
<div><span class="badge">Administration</span><h1>Manage users</h1></div>
</div>
<p class="muted">Assign members, staff, and admin roles. You cannot change your own role.</p>
<div class="card table-wrap">
    <table>
        <thead>
            <tr><th>Name</th><th>Email</th><th>Role</th></tr>
        </thead>
        <tbody>
            @forelse($users as $user)
                <tr>
                    <td>{{ $user->name }}</td>
                    <td>{{ $user->email }}</td>
                    <td>
                        @if($user->is(auth()->user()))
                            <span class="badge">{{ ucfirst($user->role) }} (you)</span>
                        @else
                            <form method="POST" action="{{ route('admin.users.update-role', $user) }}" style="display:flex;align-items:center;gap:8px;min-width:220px">
                                @csrf
                                @method('PATCH')
                                <select name="role" aria-label="Role for {{ $user->name }}" style="width:auto;min-width:110px">
                                    @foreach(['member' => 'Member', 'staff' => 'Staff', 'admin' => 'Admin'] as $role => $label)
                                        <option value="{{ $role }}" @selected($user->role === $role)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <button type="submit">Save</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="3">No users found.</td></tr>
            @endforelse
        </tbody>
    </table>
    {{ $users->links() }}
</div>
</div>
@endsection
