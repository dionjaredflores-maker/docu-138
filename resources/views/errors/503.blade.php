@extends('layouts.app')

@section('title', 'Under Maintenance · iAppsTondo-MIS')

@section('main')
<section class="err-page">
    <div class="wrap">
        <div class="card err-card">
            <span class="err-code">Temporarily Unavailable</span>
            <h2>iAppsTondo-MIS is taking a quick break</h2>
            <p class="lead" style="margin:12px auto 0">
                The portal is temporarily undergoing maintenance. Please check back shortly, or visit Barangay 138 Hall during office hours (Mon–Fri, 8:00 AM – 5:00 PM).
            </p>
            <div class="btns">
                <a class="btn" href="{{ route('home') }}">Try Again</a>
            </div>
        </div>
    </div>
</section>
@endsection
