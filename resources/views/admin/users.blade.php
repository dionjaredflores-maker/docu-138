@extends('layouts.app')

@section('title', 'Staff · DOCU-138')

@section('main')
<div class="admin-head">
    <div class="admin-head-main">
        <div class="page-back-row">
            @include('partials.back-button', ['href' => route('admin.index'), 'label' => 'Back to Dashboard'])
        </div>
        <div class="admin-head-title">
            <h1>Staff Accounts</h1>
            <p class="sub">Manage Barangay 138 portal users, roles, email addresses, and Google Authenticator 2FA.</p>
        </div>
    </div>
</div>

@if($errors->any())
    <div class="alert alert-err" role="alert">
        @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
    </div>
@endif

<div class="admin-card admin-table-wrap" style="margin-bottom:20px">
    <table class="admin-table">
        <thead>
            <tr>
                <th>Staff Member</th>
                <th>Role &amp; Security</th>
                <th class="col-action">Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach($users as $u)
                <tr>
                    <td data-label="Staff Member">
                        <b>{{ $u->name }}</b>
                        <div class="table-meta">{{ $u->email }}</div>
                    </td>
                    <td data-label="Role & Security">
                        <div class="status-cell-pills">
                            <span class="role {{ $u->isSuperAdmin() ? 'sa' : '' }}">{{ $u->isSuperAdmin() ? 'Super Admin' : 'Admin' }}</span>
                            <span class="pill sm {{ $u->hasTotpEnabled() ? 'ok' : 'no' }}">{{ $u->hasTotpEnabled() ? '2FA On' : '2FA Off' }}</span>
                            <span class="pill sm {{ $u->is_active ? 'ok' : 'no' }}">{{ $u->is_active ? 'Can log in' : 'Turned off' }}</span>
                        </div>
                    </td>
                    <td data-label="Actions" class="col-action">
                        <div class="inline-actions" style="justify-content:flex-end">
                            <details style="display:inline-block">
                                <summary class="btn alt sm" style="list-style:none;cursor:pointer">Edit email</summary>
                                <form method="post" action="{{ route('admin.users.email', $u) }}" class="email-inline-form">
                                    @csrf
                                    <input type="email" name="email" value="{{ $u->email }}" data-no-leading-special="1" maxlength="150" required style="width:auto;min-width:210px;padding:6px 10px">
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
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<div class="admin-card">
    <h3 style="margin-bottom:4px">Add a staff member</h3>
    <p class="sub" style="margin-bottom:18px">Create a Barangay 138 Admin or Super Admin account.</p>

    <form method="post" action="{{ route('admin.users.store') }}">
        @csrf
        <div class="form-grid-2">
            <div class="f">
                <label for="new_staff_name">Full name (alphabetical letters only)</label>
                <input id="new_staff_name" name="name" maxlength="100" data-alpha-only="1" required>
            </div>
            <div class="f">
                <label for="new_staff_email">Email address</label>
                <input id="new_staff_email" type="email" name="email" data-no-leading-special="1" required>
            </div>
            <div class="f">
                <label for="new_staff_pass">Password (at least 8 characters)</label>
                <input id="new_staff_pass" type="password" name="password" minlength="8" required>
            </div>
            <div class="f">
                <label for="new_staff_role">Role</label>
                <select id="new_staff_role" name="role" required>
                    <option value="staff">Admin (Barangay Staff)</option>
                    <option value="super_admin">Super Admin</option>
                </select>
            </div>
        </div>
        <button type="submit" class="btn sm">Add staff member</button>
    </form>
</div>
@endsection
