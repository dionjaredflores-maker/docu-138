@extends('layouts.app')

@section('title', 'Enter Verification Code · iAppsTondo-MIS')

@section('main')
<section class="auth-section">
    <div class="auth-shell">
        <div class="card">
            <div class="page-back-row">
                @include('partials.back-button', ['href' => route('admin.password.request'), 'label' => 'Back to Forgot Password'])
            </div>

            <h2 style="margin-bottom:4px">Enter 6-digit code</h2>
            <p class="sub" style="margin-bottom:18px">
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

                <button type="submit" class="btn" style="width:100%">Verify code</button>
            </form>

            <div class="auth-resend-row">
                <span class="sub" style="margin:0">Didn't receive the code? Check Spam or resend:</span>
                <form method="post" action="{{ route('admin.password.resend') }}" style="margin:0" data-busy-submit data-busy-label="Sending...">
                    @csrf
                    <button type="submit" class="btn alt sm">Resend code</button>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection
