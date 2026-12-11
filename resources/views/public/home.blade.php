@extends('layouts.app')

@section('title', 'DOCU-138 · Barangay 138 document requests')

@section('main')
<section class="hero">
    <div class="wrap hero-grid">
        <div class="hero-copy">
            <h1>Kabarangay, kunin ang barangay papers mo <b>online!</b></h1>
            <p class="lead">
                Mag-request ng certificate, clearance, o permit gamit ang iyong cellphone o computer — libreng-libre at hindi na kailangang pumila sa Barangay 138 Hall.
            </p>
            <div class="btns">
                <a class="btn" href="{{ route('request.index') }}">Mag-request ng Dokumento</a>
                <a class="btn alt" href="{{ route('track') }}">Kabarangay, i-check ang request mo!</a>
            </div>
        </div>
    </div>
</section>

<section class="how" id="how">
    <div class="wrap">
        <div class="sec-head">
            <h2>Madali lang, Kabarangay! Paano ito gumagana?</h2>
            <p>Tatlong simpleng hakbang mula sa pag-request hanggang sa pag-claim sa Barangay 138 Hall.</p>
        </div>
        <ol class="flow">
            <li>
                <span class="n"><img class="flow-ic" src="{{ asset('images/icons/step-request.svg') }}" alt="" width="24" height="24" decoding="async" aria-hidden="true"></span>
                <h3>1. Mag-request Online</h3>
                <p>Piliin ang dokumento at ilagay ang iyong tamang impormasyon sa aming request page.</p>
            </li>
            <li>
                <span class="n"><img class="flow-ic" src="{{ asset('images/icons/step-generate.svg') }}" alt="" width="24" height="24" decoding="async" aria-hidden="true"></span>
                <h3>2. I-validate ng Barangay</h3>
                <p>I-ve-verify at ihahanda ng Barangay 138 staff ang iyong dokumento sa loob ng 1–3 working days.</p>
            </li>
            <li>
                <span class="n"><img class="flow-ic" src="{{ asset('images/icons/step-track.svg') }}" alt="" width="24" height="24" decoding="async" aria-hidden="true"></span>
                <h3>3. I-scan ang QR at Kunin</h3>
                <p>I-scan ang QR code upang makita ang status. Kunin ito sa Barangay Hall dala ang valid ID.</p>
            </li>
        </ol>
    </div>
</section>

<section id="services">
    <div class="wrap">
        <div class="sec-head">
            <h2>Anong dokumento ang kailangan mo, Kabarangay?</h2>
            <p>Lahat ng dokumento ay libreng-libre. Pumili ng serbisyo sa ibaba upang magpatuloy sa request form.</p>
        </div>

        <div class="svc-grid">
            @foreach($types as $doc)
                <a href="{{ route('request.create', $doc) }}" class="svc-card">
                    <div class="svc-icon-box">
                        <img class="svc-ic" src="{{ asset('images/icons/doc-' . $doc->template . '.svg') }}" alt="" width="26" height="26" loading="lazy" decoding="async" aria-hidden="true">
                    </div>
                    <div class="svc-body">
                        <h3>{{ $doc->name }}</h3>
                        <p>{{ $doc->description }}</p>
                    </div>
                    <div class="svc-foot">
                        <span class="pill ok">Free · {{ $doc->processing_days }} day(s)</span>
                        <span class="svc-go">Mag-request &rarr;</span>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</section>

<section id="track" class="band-soft">
    <div class="wrap">
        <div class="card qr-callout">
            <div class="qr-callout-copy">
                <span class="pill status-submitted">QR Tracking · 14-Day Validity</span>
                <h2 style="margin-top:10px">Kabarangay, i-check ang request mo gamit ang QR Code!</h2>
                <p class="lead" style="margin:12px 0 22px">
                    I-scan ang General QR Code ng Barangay 138 o ang iyong personal Request QR Code upang makita kung handa na ang dokumento mo. Optional din ang Reference Number lookup.
                </p>
                <div class="btns">
                    <a class="btn" href="{{ route('track') }}">Buksan ang QR Tracker</a>
                    <a class="btn alt" href="{{ route('track') }}#manual">Gamitin ang Reference Number (Optional)</a>
                </div>
            </div>
            <div class="qr-callout-box" aria-label="Barangay 138 General Tracking QR Code">
                <div class="qr-frame-sm">{!! $generalQrSvg !!}</div>
                <small>I-scan para buksan ang Tracking Page</small>
            </div>
        </div>
    </div>
</section>
@endsection
