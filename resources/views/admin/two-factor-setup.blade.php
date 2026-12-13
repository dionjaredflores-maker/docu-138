@extends('layouts.app')

@section('title', 'Google Authenticator 2FA · DOCU-138')

@section('main')
<div class="adm-page-head">
    <div class="adm-head-left">
        @include('partials.back-button', ['href' => route('admin.index'), 'label' => 'Back to Dashboard'])
        <div>
            <h1 class="adm-title">Google Authenticator (2FA)</h1>
            <p class="adm-sub">Protect your Barangay 138 staff account with time-based one-time verification codes.</p>
        </div>
    </div>
</div>

@if($errors->any())
    <div class="alert alert-err" role="alert">
        @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
    </div>
@endif

@if(!empty($recoveryCodes))
    <div class="adm-card" style="border-color:var(--status-ok-fg);background:var(--status-ok-bg)">
        <h2 class="adm-card-title" style="color:var(--status-ok-fg);margin-bottom:6px">Save Your One-Time Recovery Codes</h2>
        <p class="sub" style="color:var(--status-ok-fg);margin-bottom:12px">Keep these backup codes somewhere safe. Each code works once if you ever lose access to Google Authenticator:</p>
        <div class="recovery-grid">
            @foreach($recoveryCodes as $rc)
                <code>{{ $rc }}</code>
            @endforeach
        </div>
    </div>
@endif

@if($user->hasTotpEnabled())
    <div class="adm-card">
        <div class="adm-card-head">
            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
                <span class="pill status-ready">2FA Active</span>
                <span class="adm-sub" style="margin:0">Enabled on {{ $user->totp_enabled_at?->format('M j, Y g:i A') }}</span>
            </div>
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
            <button type="submit" class="adm-btn adm-btn-danger-outline" data-confirm="Turn off Google Authenticator 2FA for your account?">Disable 2FA</button>
        </form>
    </div>
@else
    <div class="adm-card">
        <div class="adm-card-head">
            <h2 class="adm-card-title">Set up Google Authenticator</h2>
        </div>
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
                    <button type="submit" class="adm-btn adm-btn-primary">Activate Google Authenticator</button>
                </form>
            </div>
        </div>
    </div>
@endif
@endsection
