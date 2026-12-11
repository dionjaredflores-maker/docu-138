@extends('layouts.app')

@section('title', 'Staff · DOCU-138')

@section('main')
<h2 style="margin-bottom:4px">Staff</h2>
<p class="sub" style="margin-bottom:18px">People who can log in to this dashboard.</p>

@if($errors->any())
    <div class="alert alert-err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
@endif

<div class="card" style="margin-bottom:18px">
    @foreach($users as $u)
        <div class="srow">
            <div>
                <b>{{ $u->name }}</b>
                <p class="sub" style="margin:2px 0 0">{{ $u->email }}</p>
            </div>
            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
                <span class="role {{ $u->isSuperAdmin() ? 'sa' : '' }}">{{ $u->isSuperAdmin() ? 'Super Admin' : 'Admin' }}</span>
                <span class="pill {{ $u->is_active ? 'ok' : 'no' }}">{{ $u->is_active ? 'Can log in' : 'Turned off' }}</span>
                @if($u->id !== auth()->id())
                    <form method="post" action="{{ route('admin.users.toggle', $u) }}" style="margin:0">
                        @csrf
                        <button type="submit" class="btn alt sm" @if($u->is_active) data-confirm="Turn off login access for {{ $u->name }}?" @endif>{{ $u->is_active ? 'Turn off' : 'Turn on' }}</button>
                    </form>
                @endif
            </div>
        </div>
    @endforeach
</div>

<div class="card">
    <h3 style="margin-bottom:12px">Add a staff member</h3>
    <form method="post" action="{{ route('admin.users.store') }}">
        @csrf
        <div class="form-grid-2">
            <div class="f"><label>Full name</label><input name="name" required></div>
            <div class="f"><label>Email address</label><input type="email" name="email" required></div>
            <div class="f"><label>Password (at least 8 characters)</label><input type="password" name="password" minlength="8" required></div>
            <div class="f">
                <label>Role</label>
                <select name="role" required>
                    <option value="staff">Admin (Barangay Staff)</option>
                    <option value="super_admin">Super Admin</option>
                </select>
            </div>
        </div>
        <button type="submit" class="btn sm">Add staff member</button>
    </form>
</div>
@endsection
