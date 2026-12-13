@extends('layouts.app')

@section('title', 'Staff Login · DOCU-138')

@section('main')
<section class="adm-auth-shell">
    <div class="wrap">
        <div class="adm-auth-card">
            <div class="adm-auth-head">
                @include('partials.back-button', ['href' => route('home'), 'label' => 'Back to Home'])
                <span class="adm-auth-badge">Staff &amp; Super Admin</span>
            </div>

            <h1 class="adm-auth-title">Staff login</h1>
            <p class="adm-sub" style="margin-bottom:18px">Sign in to manage Barangay 138 document requests and issuance.</p>

            @if($errors->any())
                <div class="alert alert-err" role="alert">
                    @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
                </div>
            @endif

            <form method="post" action="{{ route('admin.login') }}" data-busy-submit data-busy-label="Signing in...">
                @csrf
                <div class="f">
                    <label for="email">Email address</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" data-no-leading-special="1" required autofocus>
                </div>
                <div class="f">
                    <div class="field-label-row">
                        <label for="password">Password</label>
                        <a href="{{ route('admin.password.request') }}" style="font-size:0.84rem;font-weight:600;color:var(--blue);text-decoration:none">Forgot password?</a>
                    </div>
                    <input type="password" id="password" name="password" required>
                </div>
                <label class="chk">
                    <input type="checkbox" name="remember" value="1">
                    <span>Keep me logged in on this device</span>
                </label>
                <button type="submit" class="adm-btn adm-btn-primary">Log in</button>
            </form>
        </div>
    </div>
</section>
@endsection
