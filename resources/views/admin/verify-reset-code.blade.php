@extends('layouts.app')

@section('title', 'Enter Verification Code · DOCU-138')

@section('main')
<section style="padding-top:44px">
    <div class="wrap" style="max-width:540px">
        <div class="card">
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

                <div class="nav">
                    <a href="{{ route('admin.password.request') }}" class="btn alt">Use different email</a>
                    <button type="submit" class="btn">Verify code</button>
                </div>
            </form>

            <div style="margin-top:16px;padding-top:14px;border-top:1px solid var(--line-soft);display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap">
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
