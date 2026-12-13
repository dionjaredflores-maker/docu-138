@extends('layouts.app')

@section('title', 'Forgot Password · DOCU-138')

@section('main')
<section style="padding-top:44px">
    <div class="wrap" style="max-width:540px">
        <div class="card">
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

                <div class="nav">
                    <a href="{{ route('admin.login') }}" class="btn alt">Back to login</a>
                    <button type="submit" class="btn">Send verification code</button>
                </div>
            </form>
        </div>
    </div>
</section>
@endsection
