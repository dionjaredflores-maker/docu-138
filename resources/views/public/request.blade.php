@extends('layouts.app')

@section('title', isset($type) && $type ? "Request {$type->name} · DOCU-138" : 'Request a Document · DOCU-138')

@section('main')
<section class="req-hero">
    <div class="wrap">
        <div style="margin-bottom:16px">
            <a href="{{ route('home') }}" class="back-link">&larr; Bumalik sa Home</a>
        </div>

        <div class="req-header-grid">
            <div>
                <span class="pill status-submitted">Barangay 138 Online Document Request</span>
                <h1 style="margin-top:10px">
                    @if(isset($type) && $type)
                        Mag-request ng <b>{{ $type->name }}</b>
                    @else
                        Kabarangay, mag-request ng <b>dokumento</b>
                    @endif
                </h1>
                <p class="lead" style="margin:12px 0 0">
                    @if(isset($type) && $type)
                        {{ $type->description }} Libre at handa sa loob ng {{ $type->processing_days }} working day(s). Dalhin lamang ang original valid ID sa pagkuha.
                    @else
                        Piliin ang kailangan mong dokumento at punan ang form. Walang bayad, walang kailangang i-upload na file, at valid ang request sa loob ng 14 araw.
                    @endif
                </p>
            </div>

            <div class="req-trust-list">
                <div class="trust-item">
                    <img src="{{ asset('images/icons/shield-check.svg') }}" alt="" width="20" height="20" aria-hidden="true">
                    <span><b>Libreng Serbisyo</b> · Free of Charge</span>
                </div>
                <div class="trust-item">
                    <img src="{{ asset('images/icons/clock.svg') }}" alt="" width="20" height="20" aria-hidden="true">
                    <span><b>14-Day Time Frame</b> · Valid at masusubaybayan online</span>
                </div>
                <div class="trust-item">
                    <img src="{{ asset('images/icons/qr.svg') }}" alt="" width="20" height="20" aria-hidden="true">
                    <span><b>QR Code Tracking</b> · May instant QR code pagkatapos mag-submit</span>
                </div>
            </div>
        </div>
    </div>
</section>

<section style="padding-top:28px">
    <div class="wrap">
        @include('partials.request-wizard')
    </div>
</section>
@endsection
