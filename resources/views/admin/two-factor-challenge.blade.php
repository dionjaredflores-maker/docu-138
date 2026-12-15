@extends('layouts.app')

@section('title', 'Google Authenticator Verification · iAppsTondo-MIS')

@section('main')
<section class="auth-section">
    <div class="auth-shell">
        <div class="card">
            <div class="page-back-row">
                @include('partials.back-button', ['href' => route('admin.login'), 'label' => 'Back to Login'])
            </div>

            <div style="display:flex;align-items:center;gap:10px;margin-bottom:6px">
                <img src="{{ asset('images/icons/nav-2fa.svg') }}" alt="" width="26" height="26" aria-hidden="true">
                <h2>Two-Factor Authentication</h2>
            </div>
            <p class="sub" style="margin-bottom:18px">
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

                <button type="submit" class="btn" style="width:100%">Verify &amp; Log in</button>
            </form>
        </div>
    </div>
</section>
@endsection
