@extends('layouts.app')

@section('title', 'Set New Password · DOCU-138')

@section('main')
<section style="padding-top:44px">
    <div class="wrap" style="max-width:540px">
        <div class="card">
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

                <div class="nav">
                    <a href="{{ route('admin.login') }}" class="btn alt">Cancel</a>
                    <button type="submit" class="btn">Change password</button>
                </div>
            </form>
        </div>
    </div>
</section>
@endsection
