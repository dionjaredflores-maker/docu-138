@extends('layouts.app')

@section('title', 'Enter Verification Code · DOCU-138')

@section('main')
<section class="adm-auth-shell">
    <div class="wrap">
        <div class="adm-auth-card">
            <div class="adm-auth-head">
                @include('partials.back-button', ['href' => route('admin.password.request'), 'label' => 'Use different email'])
                <span class="adm-auth-badge">Step 2 of 3</span>
            </div>

            <h1 class="adm-auth-title">Enter 6-digit code</h1>
            <p class="adm-sub" style="margin-bottom:18px">
                We sent a 6-digit verification code to <b>{{ $maskedEmail }}</b>. Enter it below within 10 minutes to continue.
            </p>

            @if($errors->any())
                <div class="alert alert-err" role="alert">
                    @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
                </div>
            @endif

            <form method="post" action="{{ route('admin.password.verify') }}" data-busy-submit data-busy-label="Verifying code...">
                @csrf
                <div class="f">
                    <div class="field-label-row">
                        <label for="code">6-Digit Verification Code</label>
                        <small id="resetCodeCounter" class="digit-counter">0 / 6 digits</small>
                    </div>
                    <input
                        id="code"
                        name="code"
                        type="text"
                        inputmode="numeric"
                        autocomplete="one-time-code"
                        maxlength="6"
                        data-digits-only="6"
                        data-counter-target="resetCodeCounter"
                        placeholder="e.g. 123456"
                        required
                        autofocus
                    >
                </div>

                <button type="submit" class="adm-btn adm-btn-primary">Verify code</button>
            </form>

            <div class="adm-auth-footer">
                <span class="adm-sub" style="margin:0;font-size:0.84rem">Didn't receive the code? Check Spam or resend:</span>
                <form method="post" action="{{ route('admin.password.resend') }}" style="margin:0" data-busy-submit data-busy-label="Sending...">
                    @csrf
                    <button type="submit" class="adm-btn adm-btn-secondary adm-btn-sm" style="width:auto">Resend code</button>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection
