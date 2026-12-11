@extends('layouts.app')

@section('title', 'DOCU-138 · Barangay 138 document requests')

@section('main')
<section class="hero">
    <div class="wrap hero-grid">
        <div class="hero-copy">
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

<section id="apply" style="padding-top:20px">
    <div class="wrap">
        <div class="sec-head">
            <h2>Request a document</h2>
            <p>Three easy steps. Take your time. You can go back at any point.</p>
        </div>

        @include('partials.request-wizard')
    </div>
</section>

<section id="track" style="padding-top:20px">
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

<section id="charter" style="padding-top:20px">
    <div class="wrap">
        <div class="sec-head">
            <h2>Barangay 138 Citizen's Charter</h2>
            <p>Barangay 138 Hall, Zone 12, District 1, Balut, Tondo, Manila · Mon–Fri, 8:00 AM – 5:00 PM · All documents are FREE.</p>
        </div>

        <table class="charter-table">
            <thead>
                <tr>
                    <th>Document</th>
                    <th>What to bring upon pickup</th>
                    <th>Fee</th>
                    <th>Processing</th>
                    <th>Validity</th>
                </tr>
            </thead>
            <tbody>
                @foreach($types as $doc)
                    <tr>
                        <td data-label="Document"><b>{{ $doc->name }}</b></td>
                        <td data-label="What to bring">{{ $doc->requirements }}</td>
                        <td data-label="Fee"><span class="charter-free">Free</span></td>
                        <td data-label="Processing">{{ $doc->processing_days }} day(s)</td>
                        <td data-label="Validity">{{ $doc->validity_text }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <p class="charter-note">
            Signatories: Punong Barangay <b>Victor R. Gepte Jr.</b> &amp; Barangay Secretary <b>Ann Jealou V. Cruz</b> · Legal basis: RA 11032 (ARTA), RA 11261, RA 7160, and RA 10173.
        </p>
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
                <span class="n">1</span>
                <h3>Request</h3>
                <p>Choose your document and answer a few questions.</p>
            </li>
            <li>
                <span class="n">2</span>
                <h3>Generate</h3>
                <p>Your document is prepared and checked by barangay staff.</p>
            </li>
            <li>
                <span class="n">3</span>
                <h3>Track</h3>
                <p>See if it's ready, then pick it up at the Barangay Hall with your valid ID.</p>
            </li>
        </ol>
    </div>
</section>
@endsection
