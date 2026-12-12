@extends('layouts.app')

@section('title', 'DOCU-138 · Barangay 138 document requests')

@section('main')
<section class="hero">
    <div class="wrap hero-grid">
        <div class="hero-copy">
            <h1>Kabarangay, kunin ang barangay papers mo <b>online.</b></h1>
            <p class="lead">
                Mabilis at libre para sa mga residente ng Barangay 138.
            </p>
            <div class="btns">
                <a class="btn" href="{{ route('request.index') }}">Mag-request ng Dokumento</a>
                <a class="btn alt" href="{{ route('track') }}">I-check ang Request</a>
            </div>
        </div>
    </div>
</section>

<section class="how" id="how">
    <div class="wrap">
        <div class="sec-head">
            <h2>Paano ito gumagana?</h2>
        </div>
        <ol class="flow">
            <li>
                <span class="n"><img class="flow-ic" src="{{ asset('images/icons/step-request.svg') }}" alt="" width="24" height="24" decoding="async" aria-hidden="true"></span>
                <h3>1. Piliin at Punan</h3>
                <p>Piliin ang dokumento at punan ang form.</p>
            </li>
            <li>
                <span class="n"><img class="flow-ic" src="{{ asset('images/icons/step-generate.svg') }}" alt="" width="24" height="24" decoding="async" aria-hidden="true"></span>
                <h3>2. I-validate ng Staff</h3>
                <p>Susuriin at ihahanda ng Barangay 138.</p>
            </li>
            <li>
                <span class="n"><img class="flow-ic" src="{{ asset('images/icons/step-track.svg') }}" alt="" width="24" height="24" decoding="async" aria-hidden="true"></span>
                <h3>3. I-scan at Kunin</h3>
                <p>I-check sa QR code at kunin dala ang valid ID.</p>
            </li>
        </ol>
    </div>
</section>

<section id="services">
    <div class="wrap">
        <div class="sec-head">
            <h2>Anong dokumento ang kailangan mo?</h2>
        </div>

        <div class="svc-grid">
            @foreach($types as $doc)
                <article class="svc-card">
                    <div class="svc-icon-box">
                        <img class="svc-ic" src="{{ asset('images/icons/doc-' . $doc->template . '.svg') }}" alt="" width="24" height="24" loading="lazy" decoding="async" aria-hidden="true">
                    </div>
                    <div class="svc-body">
                        <h3>{{ $doc->name }}</h3>
                        <p>{{ $doc->description }}</p>
                    </div>
                    <div class="svc-foot">
                        <a href="{{ route('request.create', $doc) }}" class="btn svc-btn">Mag-request</a>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>

<section id="track" class="band-soft track-band">
    <div class="wrap">
        <div class="card qr-callout">
            <div class="qr-callout-main">
                <div class="svc-icon-box" aria-hidden="true">
                    <img class="svc-ic" src="{{ asset('images/icons/qr.svg') }}" alt="" width="24" height="24" loading="lazy" decoding="async">
                </div>
                <div>
                    <h2>Kabarangay, i-check ang request mo!</h2>
                    <p class="lead">Gamitin ang iyong QR Code o Reference Number.</p>
                </div>
            </div>
            <div class="btns">
                <a class="btn" href="{{ route('track') }}">Buksan ang Tracker</a>
                <a class="btn alt" href="{{ route('track') }}#manual">Reference Number</a>
            </div>
        </div>
    </div>
</section>
@endsection
