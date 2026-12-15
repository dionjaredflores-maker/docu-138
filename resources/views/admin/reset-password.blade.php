@extends('layouts.app')

@section('title', 'Set New Password · iAppsTondo-MIS')

@section('main')
<section class="auth-section">
    <div class="auth-shell">
        <div class="card">
            <div class="page-back-row">
                @include('partials.back-button', ['href' => route('admin.login'), 'label' => 'Back to Login'])
            </div>

            <h2 style="margin-bottom:4px">Set a new password</h2>
            <p class="sub" style="margin-bottom:18px">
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

                <button type="submit" class="btn" style="width:100%">Change password</button>
            </form>
        </div>
    </div>
</section>
@endsection
