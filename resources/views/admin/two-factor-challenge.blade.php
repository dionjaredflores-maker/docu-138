@extends('layouts.app')

@section('title', 'Google Authenticator Verification · DOCU-138')

@section('main')
<section class="adm-auth-shell">
    <div class="wrap">
        <div class="adm-auth-card">
            <div class="adm-auth-head">
                @include('partials.back-button', ['href' => route('admin.login'), 'label' => 'Use different account'])
                <span class="adm-auth-badge">2FA Required</span>
            </div>

            <div style="display:flex;align-items:center;gap:10px;margin-bottom:6px">
                <img src="{{ asset('images/icons/nav-2fa.svg') }}" alt="" width="24" height="24" aria-hidden="true">
                <h1 class="adm-auth-title">Two-Factor Authentication</h1>
            </div>
            <p class="adm-sub" style="margin-bottom:18px">
                Signing in as <b>{{ $pendingEmail }}</b>. Enter the 6-digit code from your <b>Google Authenticator</b> app (or one of your saved recovery codes).
            </p>

            @if($errors->any())
                <div class="alert alert-err" role="alert">
                    @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
                </div>
            @endif

            <form method="post" action="{{ route('admin.2fa.verify') }}" data-busy-submit data-busy-label="Verifying...">
                @csrf
                <div class="f">
                    <label for="code">6-Digit Authenticator Code (or Recovery Code)</label>
                    <input
                        id="code"
                        name="code"
                        inputmode="numeric"
                        autocomplete="one-time-code"
                        maxlength="20"
                        placeholder="e.g. 123456"
                        required
                        autofocus
                    >
                </div>

                <button type="submit" class="adm-btn adm-btn-primary">Verify &amp; Log in</button>
            </form>
        </div>
    </div>
</section>
@endsection
