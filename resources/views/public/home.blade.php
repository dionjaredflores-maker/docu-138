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
            <div class="mcar-controls" aria-label="{{ __('ui.how_heading') }}">
                <button type="button" class="mcar-btn" data-mcar-prev aria-label="{{ __('ui.carousel_prev') }}">&#8592;</button>
                <div class="mcar-dots" data-mcar-dots></div>
                <span class="mcar-count" data-mcar-count>1 / 3</span>
                <button type="button" class="mcar-btn" data-mcar-next aria-label="{{ __('ui.carousel_next') }}">&#8594;</button>
            </div>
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
