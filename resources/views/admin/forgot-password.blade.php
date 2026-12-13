@extends('layouts.app')

@section('title', 'Forgot Password · DOCU-138')

@section('main')
<section class="adm-auth-shell">
    <div class="wrap">
        <div class="adm-auth-card">
            <div class="adm-auth-head">
                @include('partials.back-button', ['href' => route('admin.login'), 'label' => 'Back to login'])
                <span class="adm-auth-badge">Password Recovery</span>
            </div>

            <h1 class="adm-auth-title">Forgot password</h1>
            <p class="adm-sub" style="margin-bottom:18px">
                Enter your Barangay 138 Staff or Super Admin email address and we will send a 6-digit verification code to your email.
            </p>

            @if($errors->any())
                <div class="alert alert-err" role="alert">
                    @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
                </div>
            @endif

            <form method="post" action="{{ route('admin.password.send') }}" data-busy-submit data-busy-label="Sending code...">
                @csrf
                <div class="f">
                    <label for="email">Email address</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="{{ old('email') }}"
                        maxlength="150"
                        data-no-leading-special="1"
                        placeholder="e.g. staff@gmail.com"
                        required
                        autofocus
                    >
                </div>

                <button type="submit" class="adm-btn adm-btn-primary">Send verification code</button>
            </form>
        </div>
    </div>
</section>
@endsection
