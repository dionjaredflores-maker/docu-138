@extends('layouts.app')

@section('title', 'Set New Password · DOCU-138')

@section('main')
<section class="adm-auth-shell">
    <div class="wrap">
        <div class="adm-auth-card">
            <div class="adm-auth-head">
                @include('partials.back-button', ['href' => route('admin.login'), 'label' => 'Back to login'])
                <span class="adm-auth-badge">Step 3 of 3</span>
            </div>

            <h1 class="adm-auth-title">Set a new password</h1>
            <p class="adm-sub" style="margin-bottom:18px">
                Email verified for <b>{{ $maskedEmail }}</b>. Choose a strong password with at least 8 characters.
            </p>

            @if($errors->any())
                <div class="alert alert-err" role="alert">
                    @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
                </div>
            @endif

            <form method="post" action="{{ route('admin.password.update') }}" data-busy-submit data-busy-label="Saving password...">
                @csrf
                <div class="f">
                    <label for="password">New password</label>
                    <input type="password" id="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" required autofocus>
                </div>
                <div class="f">
                    <label for="password_confirmation">Confirm new password</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" minlength="8" maxlength="72" autocomplete="new-password" required>
                </div>

                <button type="submit" class="adm-btn adm-btn-primary">Change password</button>
            </form>
        </div>
    </div>
</section>
@endsection
