@extends('layouts.app')

@section('title', isset($type) && $type ? __('ui.request_specific_title', ['doc' => $type->name]) : __('ui.request_page_title'))

@section('main')
<section class="req-hero">
    <div class="wrap">
        <div class="page-back-row">
            @include('partials.back-button', ['href' => route('home'), 'label' => __('ui.back_home')])
        </div>
        <h1>
            @if(isset($type) && $type)
                {{ __('ui.request_h1_specific_prefix') }}<b>{{ $type->name }}</b>
            @else
                {{ __('ui.request_h1_prefix') }}<b>{{ __('ui.request_h1_accent') }}</b>
            @endif
        </h1>
        <p class="lead" style="margin:8px 0 0">
            {{ __('ui.request_sub') }}
        </p>
    </div>
</section>

<section style="padding-top:28px">
    <div class="wrap">
        @include('partials.request-wizard')
    </div>
</section>
@endsection
