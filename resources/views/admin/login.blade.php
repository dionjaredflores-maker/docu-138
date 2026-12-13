@extends('layouts.app')

@section('title', 'Staff Login · DOCU-138')

@section('main')
<section class="auth-section">
    <div class="auth-shell">
        <div class="card">
            <div class="page-back-row">
                @include('partials.back-button', ['href' => route('home'), 'label' => 'Back to Home'])
            </div>

            <h2 style="margin-bottom:4px">Staff login</h2>
            <p class="sub" style="margin-bottom:18px">For Barangay 138 Staff and Super Admin only.</p>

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
                        <a href="{{ route('admin.password.request') }}" class="auth-link">Forgot password?</a>
                    </div>
                    <input type="password" id="password" name="password" required>
                </div>
                <label class="chk">
                    <input type="checkbox" name="remember" value="1">
                    <span>Keep me logged in on this device</span>
                </label>
                <button type="submit" class="btn" style="width:100%">Log in</button>
            </form>
        </div>
    </div>
</section>
@endsection
