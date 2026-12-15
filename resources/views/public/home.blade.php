@extends('layouts.app')

@section('title', __('ui.home_title'))

@section('main')
<section class="hero">
    <div class="wrap hero-grid">
        <div class="hero-copy">
            <h1>{{ __('ui.hero_h1_prefix') }}<b>{{ __('ui.hero_h1_accent') }}</b></h1>
            <p class="lead">
                {{ __('ui.hero_lead') }}
            </p>
            <div class="btns">
                <a class="btn" href="{{ route('request.index') }}">{{ __('ui.hero_cta_request') }}</a>
                <a class="btn alt" href="{{ route('track') }}">{{ __('ui.hero_cta_track') }}</a>
            </div>
        </div>
    </div>
</section>

<section class="how" id="how">
    <div class="wrap">
        <div class="sec-head">
            <h2>{{ __('ui.how_heading') }}</h2>
        </div>
        <div class="mobile-carousel mobile-carousel-on-dark" data-mobile-carousel="how">
            <div class="mcar-stage">
                <span class="mcar-side-arrow mcar-side-prev is-hidden" data-mcar-edge="prev" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
                </span>
                <ol class="flow mcar-track">
                    <li class="mcar-slide">
                        <span class="n"><img class="flow-ic" src="{{ asset('images/icons/step-request.svg') }}" alt="" width="24" height="24" decoding="async" aria-hidden="true"></span>
                        <h3>{{ __('ui.step1_title') }}</h3>
                        <p>{{ __('ui.step1_desc') }}</p>
                    </li>
                    <li class="mcar-slide">
                        <span class="n"><img class="flow-ic" src="{{ asset('images/icons/step-generate.svg') }}" alt="" width="24" height="24" decoding="async" aria-hidden="true"></span>
                        <h3>{{ __('ui.step2_title') }}</h3>
                        <p>{{ __('ui.step2_desc') }}</p>
                    </li>
                    <li class="mcar-slide">
                        <span class="n"><img class="flow-ic" src="{{ asset('images/icons/step-track.svg') }}" alt="" width="24" height="24" decoding="async" aria-hidden="true"></span>
                        <h3>{{ __('ui.step3_title') }}</h3>
                        <p>{{ __('ui.step3_desc') }}</p>
                    </li>
                </ol>
                <span class="mcar-side-arrow mcar-side-next" data-mcar-edge="next" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 6 15 12 9 18"/></svg>
                </span>
            </div>
            <div class="mcar-dots" data-mcar-dots aria-hidden="true"></div>
        </div>
    </div>
</section>

<section id="track" class="band-soft track-cta">
    <div class="wrap track-cta-inner">
        <h2>{{ __('ui.track_cta_h2') }}</h2>
        <p class="lead">{{ __('ui.track_cta_lead') }}</p>
        <div class="btns">
            <a class="btn" href="{{ route('track') }}">{{ __('ui.track_cta_qr') }}</a>
            <a class="btn alt" href="{{ route('track') }}#manual">{{ __('ui.track_cta_ref') }}</a>
        </div>
    </div>
</section>
@endsection
