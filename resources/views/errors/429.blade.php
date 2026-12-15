@extends('layouts.app')

@section('title', 'Too Many Attempts · iAppsTondo-MIS')

@section('main')
<section class="err-page">
    <div class="wrap">
        <div class="card err-card">
            <span class="err-code">Please Wait</span>
            <h2>Too many requests in a short time</h2>
            <p class="lead" style="margin:12px auto 0">
                To keep iAppsTondo-MIS fast and safe for all Barangay 138 residents, please wait one minute before trying again.
            </p>
            <div class="btns">
                <a class="btn" href="{{ route('home') }}">Go to Home</a>
                <a class="btn alt" href="{{ route('track') }}">Check My Request</a>
            </div>
        </div>
    </div>
</section>
@endsection
