@extends('layouts.app')

@section('title', 'Page Not Found · iAppsTondo-MIS')

@section('main')
<section class="err-page">
    <div class="wrap">
        <div class="card err-card">
            <span class="err-code">Error 404</span>
            <h2>We couldn't find that page</h2>
            <p class="lead" style="margin:12px auto 0">
                The link may have been mistyped or moved. You can go back to the home page to request a document or check your request status.
            </p>
            <div class="btns">
                <a class="btn" href="{{ route('home') }}">Go to Home</a>
                <a class="btn alt" href="{{ route('track') }}">Check My Request</a>
            </div>
        </div>
    </div>
</section>
@endsection
