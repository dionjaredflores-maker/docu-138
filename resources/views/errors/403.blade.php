@extends('layouts.app')

@section('title', 'Access Denied · iAppsTondo-MIS')

@section('main')
<section class="err-page">
    <div class="wrap">
        <div class="card err-card">
            <span class="err-code">Error 403</span>
            <h2>You don't have access to this page</h2>
            <p class="lead" style="margin:12px auto 0">
                This area is restricted to authorized Barangay 138 personnel. If you are a resident, you can request or track a document from the home page.
            </p>
            <div class="btns">
                <a class="btn" href="{{ route('home') }}">Go to Home</a>
                <a class="btn alt" href="{{ route('track') }}">Check My Request</a>
            </div>
        </div>
    </div>
</section>
@endsection
