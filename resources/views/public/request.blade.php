@extends('layouts.app')

@section('title', isset($type) && $type ? "Request {$type->name} · DOCU-138" : 'Request a Document · DOCU-138')

@section('main')
<section class="req-hero">
    <div class="wrap">
        <div style="margin-bottom:12px">
            @include('partials.back-button', ['href' => route('home'), 'label' => 'Back to Home'])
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
