@extends('layouts.app')

@section('title', isset($type) && $type ? "Request {$type->name} · DOCU-138" : 'Request a Document · DOCU-138')

@section('main')
<section class="req-hero">
    <div class="wrap">
        <div style="margin-bottom:12px">
            <a href="{{ route('home') }}" class="back-icon-btn" aria-label="Back to Home" title="Back to Home">
                <img src="{{ asset('images/icons/arrow-left.svg') }}" alt="" width="24" height="24" aria-hidden="true">
            </a>
        </div>
        <h1>
            @if(isset($type) && $type)
                Mag-request ng <b>{{ $type->name }}</b>
            @else
                Anong document ang <b>kailangan mo?</b>
            @endif
        </h1>
        <p class="lead" style="margin:8px 0 0">
            Libre &middot; Walang file upload &middot; 14-Day validity
        </p>
    </div>
</section>

<section style="padding-top:28px">
    <div class="wrap">
        @include('partials.request-wizard')
    </div>
</section>
@endsection
