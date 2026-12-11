@extends('layouts.app')

@section('title', 'DOCU-138 · Barangay 138 document requests')

@section('main')
<section class="hero">
    <div class="wrap hero-grid">
        <div class="hero-copy">
            <p class="eyebrow">Barangay 138 · Zone 12, District 1 · Balut, Tondo, Manila</p>
            <h1>Get your barangay papers <b>online.</b></h1>
            <p class="lead">
                Ask for a certificate, clearance, or permit from your phone or computer — completely free. No need to line up at the barangay hall.
            </p>
            <div class="btns">
                <a class="btn" href="#apply">Request a document</a>
                <a class="btn alt" href="#track">Check my request</a>
            </div>
        </div>
    </div>
</section>

<section id="apply">
    <div class="wrap">
        <div class="sec-head">
            <h2>Request a document</h2>
            <p>Three easy steps. Take your time. You can go back at any point.</p>
        </div>

        @include('partials.request-wizard')
    </div>
</section>

<section id="track" class="band-soft">
    <div class="wrap">
        <div class="sec-head">
            <h2>Check my request</h2>
            <p>Type the reference number and PIN you were given, then press the button.</p>
        </div>
        <div class="card">
            <form method="post" action="{{ route('track.show') }}" data-busy-submit data-busy-label="Checking...">
                @csrf
                <div class="trackbox">
                    <div>
                        <label for="home_ref">Reference number</label>
                        <input id="home_ref" name="reference_no" placeholder="Example: B138-261210-ABCDE" autocomplete="off" autocapitalize="characters" maxlength="32" required>
                    </div>
                    <div>
                        <label for="home_pin">6-Digit PIN</label>
                        <input id="home_pin" name="pin" inputmode="numeric" maxlength="6" pattern="\d{6}" placeholder="e.g. 123456" required>
                    </div>
                    <button class="btn" type="submit">Check now</button>
                </div>
            </form>
        </div>
    </div>
</section>

<section class="how" id="how">
    <div class="wrap">
        <div class="sec-head">
            <h2>How it works</h2>
            <p>Request, get it prepared, and check on it any time.</p>
        </div>
        <ol class="flow">
            <li>
                <span class="n"><img class="flow-ic" src="{{ asset('images/icons/step-request.svg') }}" alt="" width="24" height="24" loading="lazy" decoding="async" aria-hidden="true"></span>
                <h3>1. Request</h3>
                <p>Choose your document and answer a few questions.</p>
            </li>
            <li>
                <span class="n"><img class="flow-ic" src="{{ asset('images/icons/step-generate.svg') }}" alt="" width="24" height="24" loading="lazy" decoding="async" aria-hidden="true"></span>
                <h3>2. Generate</h3>
                <p>Your document is prepared and checked by barangay staff.</p>
            </li>
            <li>
                <span class="n"><img class="flow-ic" src="{{ asset('images/icons/step-track.svg') }}" alt="" width="24" height="24" loading="lazy" decoding="async" aria-hidden="true"></span>
                <h3>3. Track</h3>
                <p>See if it's ready, then pick it up at the Barangay Hall with your valid ID.</p>
            </li>
        </ol>
    </div>
</section>
@endsection
