@extends('layouts.app')

@section('title', 'Staff Login · DOCU-138')

@section('main')
<section style="padding-top:36px">
    <div class="wrap" style="max-width:540px">
        <div class="card">
            <h2 style="margin-bottom:4px">Staff login</h2>
            <p class="sub" style="margin-bottom:18px">For Barangay 138 staff and Super Admin only.</p>

            @if($errors->any())
                <div class="alert alert-err" role="alert">
                    @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
                </div>
            @endif

            <form method="post" action="{{ route('admin.login') }}">
                @csrf
                <div class="f">
                    <label for="email">Email address</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" data-no-leading-special="1" required autofocus>
                </div>
                <div class="f">
                    <div class="field-label-row">
                        <label for="password">Password</label>
                        <a href="{{ route('admin.password.request') }}" style="font-size:0.88rem;font-weight:600;color:var(--blue);text-decoration:none">Forgot password?</a>
                    </div>
                    <input type="password" id="password" name="password" required>
                </div>
                <label class="chk">
                    <input type="checkbox" name="remember" value="1">
                    <span>Keep me logged in on this device</span>
                </label>
                <div class="nav">
                    <a href="{{ route('home') }}" class="btn alt">Back</a>
                    <button type="submit" class="btn">Log in</button>
                </div>
            </form>
        </div>
    </div>
</section>
@endsection
