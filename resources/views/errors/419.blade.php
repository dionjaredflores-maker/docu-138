@extends('layouts.app')

@section('title', 'Session Timed Out · iAppsTondo-MIS')

@section('main')
<section class="err-page">
    <div class="wrap">
        <div class="card err-card">
            <span class="err-code">Session Expired</span>
            <h2>Your page stayed open too long</h2>
            <p class="lead" style="margin:12px auto 0">
                For your security, forms expire after being idle. Don't worry — if you were filling out a request, your answers are saved on this device.
            </p>
            <div class="btns">
                <a class="btn" href="{{ route('home') }}#apply">Return &amp; Continue</a>
                <a class="btn alt" href="{{ route('track') }}">Check My Request</a>
            </div>
        </div>
    </div>
</section>
@endsection
