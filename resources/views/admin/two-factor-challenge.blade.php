@extends('layouts.app')

@section('title', 'Google Authenticator Verification · DOCU-138')

@section('main')
<section style="padding-top:44px">
    <div class="wrap" style="max-width:540px">
        <div class="card">
            <div style="display:flex;align-items:center;gap:12px;margin-bottom:8px">
                <img src="{{ asset('images/icons/nav-2fa.svg') }}" alt="" width="28" height="28" aria-hidden="true">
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

                <div class="nav">
                    <a href="{{ route('admin.login') }}" class="btn alt">Use different account</a>
                    <button type="submit" class="btn">Verify &amp; Log in</button>
                </div>
            </form>
        </div>
    </div>
</section>
@endsection
