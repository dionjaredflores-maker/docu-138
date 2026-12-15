@extends('layouts.app')

@section('title', 'Google Authenticator 2FA · iAppsTondo-MIS')

@section('main')
<div class="admin-head">
    <div class="admin-head-main">
        <div class="page-back-row">
            @include('partials.back-button', ['href' => route('admin.index'), 'label' => 'Back to Dashboard'])
        </div>
        <div class="admin-head-title">
            <h1>Google Authenticator (2FA)</h1>
            <p class="sub">Protect your Barangay 138 staff account with an authenticator app.</p>
        </div>
    </div>
</div>

@if($errors->any())
    <div class="alert alert-err" role="alert">
        @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
    </div>
@endif

@if(!empty($recoveryCodes))
    <div class="admin-card" style="border-color:var(--status-ok-fg);background:var(--status-ok-bg);margin-bottom:18px">
        <h3 style="color:var(--status-ok-fg);margin-bottom:6px">Save Your One-Time Recovery Codes</h3>
        <p class="sub" style="color:var(--status-ok-fg)">Keep these backup codes somewhere safe. Each code works once if you ever lose access to Google Authenticator:</p>
        <div class="recovery-grid">
            @foreach($recoveryCodes as $rc)
                <code>{{ $rc }}</code>
            @endforeach
        </div>
    </div>
@endif

@if($user->hasTotpEnabled())
    <div class="admin-card">
        <div class="card-head-row" style="justify-content:flex-start;gap:12px">
            <span class="pill status-ready">2FA Active</span>
            <span class="sub" style="margin:0">Enabled on {{ $user->totp_enabled_at?->format('M j, Y g:i A') }}</span>
        </div>
        <p class="sub" style="margin-bottom:18px">
            Your account requires a 6-digit code from Google Authenticator every time you sign in.
        </p>

        <form method="post" action="{{ route('admin.2fa.disable') }}" style="max-width:420px">
            @csrf
            <div class="f">
                <label for="current_password">Confirm current password to turn off 2FA</label>
                <input type="password" id="current_password" name="current_password" required>
            </div>
            <button type="submit" class="btn alt red sm" data-confirm="Turn off Google Authenticator 2FA for your account?">Disable 2FA</button>
        </form>
    </div>
@else
    <div class="admin-card">
        <h3 style="margin-bottom:6px">Set up Google Authenticator</h3>
        <p class="sub" style="margin-bottom:20px">
            Open <b>Google Authenticator</b> on your phone, tap <b>+</b> &rarr; <b>Scan a QR code</b>, then enter the 6-digit code shown.
        </p>

        <div class="twofa-setup-grid">
            <div class="qr-svg-wrap" style="justify-self:start">
                {!! $setupQrSvg !!}
            </div>

            <div>
                <p class="sub" style="margin-bottom:8px">Can't scan? Enter this setup key manually in Google Authenticator:</p>
                <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
                    <code id="totpSecretChip" class="secret-chip">{{ $secret }}</code>
                    <button type="button" class="btn alt sm" data-copy-target="totpSecretChip">Copy key</button>
                </div>

                <form method="post" action="{{ route('admin.2fa.enable') }}" style="margin-top:20px;max-width:340px">
                    @csrf
                    <div class="f">
                        <label for="setup_code">6-Digit Code from Google Authenticator *</label>
                        <input
                            id="setup_code"
                            name="code"
                            inputmode="numeric"
                            maxlength="6"
                            pattern="\d{6}"
                            data-digits-only="6"
                            placeholder="123456"
                            required
                        >
                    </div>
                    <button type="submit" class="btn sm">Activate Google Authenticator</button>
                </form>
            </div>
        </div>
    </div>
@endif
@endsection
