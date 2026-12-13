@extends('layouts.app')

@section('title', 'Staff · DOCU-138')

@section('main')
<div class="adm-page-head">
    <div class="adm-head-left">
        @include('partials.back-button', ['href' => route('admin.index'), 'label' => 'Back to Dashboard'])
        <div>
            <h1 class="adm-title">Staff &amp; Access Control</h1>
            <p class="adm-sub">Manage Barangay 138 dashboard accounts, email recovery addresses, and Google Authenticator 2FA.</p>
        </div>
    </div>
</div>

@if($errors->any())
    <div class="alert alert-err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
@endif

<div class="adm-card adm-card-table">
    <div class="adm-card-head" style="padding:18px 20px 14px;margin-bottom:0">
        <h2 class="adm-card-title">Staff Directory</h2>
        <span class="pill sm">{{ $users->count() }} account(s)</span>
    </div>
    <div class="adm-table-wrap">
        <table class="adm-table">
            <thead>
                <tr>
                    <th>Member</th>
                    <th>Role</th>
                    <th>2FA</th>
                    <th>Access</th>
                    <th style="text-align:right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($users as $u)
                    <tr>
                        <td>
                            <span class="adm-cell-main">{{ $u->name }}</span>
                            <span class="adm-cell-sub">{{ $u->email }}</span>
                        </td>
                        <td>
                            <span class="adm-role {{ $u->isSuperAdmin() ? 'adm-role-sa' : '' }}">{{ $u->isSuperAdmin() ? 'Super Admin' : 'Admin' }}</span>
                        </td>
                        <td>
                            <span class="pill sm {{ $u->hasTotpEnabled() ? 'ok' : 'no' }}">{{ $u->hasTotpEnabled() ? '2FA On' : '2FA Off' }}</span>
                        </td>
                        <td>
                            <span class="pill sm {{ $u->is_active ? 'ok' : 'no' }}">{{ $u->is_active ? 'Can log in' : 'Turned off' }}</span>
                        </td>
                        <td>
                            <div class="adm-table-actions">
                                <details class="adm-inline-edit">
                                    <summary class="adm-btn adm-btn-secondary adm-btn-sm">Edit email</summary>
                                    <form method="post" action="{{ route('admin.users.email', $u) }}" class="adm-inline-edit-box">
                                        @csrf
                                        <input type="email" name="email" value="{{ $u->email }}" data-no-leading-special="1" maxlength="150" required>
                                        <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm">Save</button>
                                    </form>
                                </details>

                                @if($u->hasTotpEnabled())
                                    <form method="post" action="{{ route('admin.users.reset2fa', $u) }}" style="margin:0">
                                        @csrf
                                        <button type="submit" class="adm-btn adm-btn-secondary adm-btn-sm" data-confirm="Reset Google Authenticator 2FA for {{ $u->name }}?">Reset 2FA</button>
                                    </form>
                                @endif

                                @if($u->id !== auth()->id())
                                    <form method="post" action="{{ route('admin.users.toggle', $u) }}" style="margin:0">
                                        @csrf
                                        <button type="submit" class="adm-btn {{ $u->is_active ? 'adm-btn-danger-outline' : 'adm-btn-secondary' }} adm-btn-sm" @if($u->is_active) data-confirm="Turn off login access for {{ $u->name }}?" @endif>
                                            {{ $u->is_active ? 'Turn off' : 'Turn on' }}
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="adm-card">
    <div class="adm-card-head">
        <h2 class="adm-card-title">Add a staff member</h2>
    </div>
    <form method="post" action="{{ route('admin.users.store') }}">
        @csrf
        <div class="adm-form-grid-2">
            <div class="adm-field">
                <label for="new_staff_name">Full name (alphabetical letters only)</label>
                <input id="new_staff_name" name="name" maxlength="100" data-alpha-only="1" required>
            </div>
            <div class="adm-field">
                <label for="new_staff_email">Email address</label>
                <input id="new_staff_email" type="email" name="email" data-no-leading-special="1" required>
            </div>
            <div class="adm-field">
                <label for="new_staff_password">Password (at least 8 characters)</label>
                <input id="new_staff_password" type="password" name="password" minlength="8" required>
            </div>
            <div class="adm-field">
                <label for="new_staff_role">Role</label>
                <select id="new_staff_role" name="role" required>
                    <option value="staff">Admin (Barangay Staff)</option>
                    <option value="super_admin">Super Admin</option>
                </select>
            </div>
        </div>
        <div class="adm-form-footer">
            <button type="submit" class="adm-btn adm-btn-primary">Add staff member</button>
        </div>
    </form>
</div>
@endsection
