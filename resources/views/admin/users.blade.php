@extends('layouts.app')

@section('title', 'Staff · DOCU-138')

@section('main')
<h2 style="margin-bottom:4px">Staff</h2>
<p class="sub" style="margin-bottom:18px">People who can log in to this dashboard and manage Google Authenticator 2FA.</p>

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
                <span class="pill {{ $u->hasTotpEnabled() ? 'ok' : 'no' }}">{{ $u->hasTotpEnabled() ? '2FA On' : '2FA Off' }}</span>
                <span class="pill {{ $u->is_active ? 'ok' : 'no' }}">{{ $u->is_active ? 'Can log in' : 'Turned off' }}</span>
                <details style="display:inline-block">
                    <summary class="btn alt sm" style="list-style:none;cursor:pointer">Edit email</summary>
                    <form method="post" action="{{ route('admin.users.email', $u) }}" style="margin-top:8px;display:flex;gap:6px;flex-wrap:wrap;align-items:center">
                        @csrf
                        <input type="email" name="email" value="{{ $u->email }}" data-no-leading-special="1" maxlength="150" required style="width:auto;min-width:220px;padding:6px 10px">
                        <button type="submit" class="btn sm">Save</button>
                    </form>
                </details>
                @if($u->hasTotpEnabled())
                    <form method="post" action="{{ route('admin.users.reset2fa', $u) }}" style="margin:0">
                        @csrf
                        <button type="submit" class="btn alt sm" data-confirm="Reset Google Authenticator 2FA for {{ $u->name }}?">Reset 2FA</button>
                    </form>
                @endif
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
            <div class="f"><label>Full name (alphabetical letters only)</label><input name="name" maxlength="100" data-alpha-only="1" required></div>
            <div class="f"><label>Email address</label><input type="email" name="email" data-no-leading-special="1" required></div>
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
