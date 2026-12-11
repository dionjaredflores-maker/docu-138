@extends('layouts.app')

@section('title', "Request {$type->name} · DOCU-138")

@section('main')
<section style="padding-top:28px">
    <div class="wrap">
        <div style="margin-bottom:14px">
            <a href="{{ route('home') }}" style="text-decoration:none;font-weight:700">&larr; Back to home</a>
        </div>

        <div class="sec-head">
            <h1>{{ $type->name }}</h1>
            <p><strong>Free of charge</strong> · Ready in {{ $type->processing_days }} working day(s). Bring original requirements when claiming: {{ $type->requirements }}</p>
        </div>

        @include('partials.request-wizard')
    </div>
</section>
@endsection
