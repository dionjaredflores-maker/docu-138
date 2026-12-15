@extends('layouts.app')

@section('title', 'Forgot Password · iAppsTondo-MIS')

@section('main')
<section class="auth-section">
    <div class="auth-shell">
        <div class="card">
            <div class="page-back-row">
                @include('partials.back-button', ['href' => route('admin.login'), 'label' => 'Back to Login'])
            </div>

            <h2 style="margin-bottom:4px">Forgot password</h2>
            <p class="sub" style="margin-bottom:18px">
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

                <button type="submit" class="btn" style="width:100%">Send verification code</button>
            </form>
        </div>
    </div>
</section>
@endsection
