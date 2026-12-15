@extends('layouts.app')

@section('title', 'Something Went Wrong · iAppsTondo-MIS')

@section('main')
<section class="err-page">
    <div class="wrap">
        <div class="card err-card">
            <span class="err-code">Error 500</span>
            <h2>Something went wrong on our side</h2>
            <p class="lead" style="margin:12px auto 0">
                Please try again in a moment. If you were filling out a request, your answers are saved on this device. You can also visit Barangay 138 Hall for assistance.
            </p>
            <div class="btns">
                <a class="btn" href="{{ route('home') }}">Go to Home</a>
                <a class="btn alt" href="{{ route('track') }}">Check My Request</a>
            </div>
        </div>
    </div>
</section>
@endsection
