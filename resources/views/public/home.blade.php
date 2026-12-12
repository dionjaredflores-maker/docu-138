@extends('layouts.app')

@section('title', 'DOCU-138 · Barangay 138 Document Requests')

@section('main')
<section class="hero">
    <div class="wrap hero-grid">
        <div class="hero-copy">
            <h1>Kabarangay, kunin ang barangay papers mo <b>online!</b></h1>
            <p class="lead">
                Mabilis, madali, at libreng online service para sa Barangay 138.
            </p>
            <div class="btns">
                <a class="btn" href="{{ route('request.index') }}">Mag-request ng Dokumento</a>
                <a class="btn alt" href="{{ route('track') }}">I-track ang Request</a>
            </div>
        </div>
    </div>
</section>

<section class="how" id="how">
    <div class="wrap">
        <div class="sec-head">
            <h2>3 easy steps lang, ready na!</h2>
        </div>
        <ol class="flow">
            <li>
                <span class="n"><img class="flow-ic" src="{{ asset('images/icons/step-request.svg') }}" alt="" width="24" height="24" decoding="async" aria-hidden="true"></span>
                <h3>1. Piliin at Mag-fill Up</h3>
                <p>Piliin ang kailangan mong document at ilagay ang details mo.</p>
            </li>
            <li>
                <span class="n"><img class="flow-ic" src="{{ asset('images/icons/step-generate.svg') }}" alt="" width="24" height="24" decoding="async" aria-hidden="true"></span>
                <h3>2. Staff Validation</h3>
                <p>I-ve-verify at ihahanda ng Barangay 138 staff ang request mo.</p>
            </li>
            <li>
                <span class="n"><img class="flow-ic" src="{{ asset('images/icons/step-track.svg') }}" alt="" width="24" height="24" decoding="async" aria-hidden="true"></span>
                <h3>3. Scan QR at Pick Up</h3>
                <p>I-check ang status gamit ang QR code at kunin dala ang valid ID.</p>
            </li>
        </ol>
    </div>
</section>

<section id="track" class="band-soft track-cta">
    <div class="wrap track-cta-inner">
        <h2>May pending request ka na ba?</h2>
        <p class="lead">Silipin agad ang real-time status gamit ang QR Code o Reference Number mo.</p>
        <div class="btns">
            <a class="btn" href="{{ route('track') }}">Buksan ang QR Tracker</a>
            <a class="btn alt" href="{{ route('track') }}#manual">Gamitin ang Ref No.</a>
        </div>
    </div>
</section>
@endsection
