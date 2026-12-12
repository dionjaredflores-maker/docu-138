@extends('layouts.app')

@section('title', 'Google Authenticator 2FA · DOCU-138')

@section('main')
<div class="rt" style="margin-bottom:16px;align-items:center">
    <div>
        <h2>Google Authenticator (2FA)</h2>
        <p class="sub" style="margin:4px 0 0">Protect your Barangay 138 staff account with an authenticator app.</p>
    </div>
    <a href="{{ route('admin.requests') }}" class="btn alt sm">Back to requests</a>
</div>

@if($errors->any())
    <div class="alert alert-err" role="alert">
        @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
    </div>
@endif

@if(!empty($recoveryCodes))
    <div class="card" style="border-color:var(--status-ok-fg);background:var(--status-ok-bg);margin-bottom:18px">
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
    <div class="card">
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px">
            <span class="pill status-ready">2FA Active</span>
            <span>Enabled on {{ $user->totp_enabled_at?->format('M j, Y g:i A') }}</span>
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
    <div class="card">
        <h3 style="margin-bottom:8px">Set up Google Authenticator</h3>
        <p class="sub" style="margin-bottom:18px">
            Open <b>Google Authenticator</b> on your phone, tap <b>+</b> &rarr; <b>Scan a QR code</b>, then enter the 6-digit code shown.
        </p>

        <div class="twofa-setup-grid">
            <div class="qr-svg-wrap" style="justify-self:start">
                {!! $setupQrSvg !!}
            </div>

            <div>
                <p class="sub" style="margin-bottom:6px">Can't scan? Enter this setup key manually in Google Authenticator:</p>
                <code class="secret-chip">{{ $secret }}</code>

                <form method="post" action="{{ route('admin.2fa.enable') }}" style="margin-top:18px;max-width:340px">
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
