@extends('layouts.app')

@section('title', 'Request Sent · DOCU-138')

@section('body_attrs') data-clear-draft="1" @endsection

@section('main')
<section class="band-soft" style="min-height:74vh">
    <div class="wrap" style="max-width:740px">
        <div class="card big">
            <div class="tick" aria-hidden="true"><img class="tick-ic" src="{{ asset('images/icons/check.svg') }}" alt="" width="32" height="32" decoding="async"></div>
            <h2>Ayos! Na-send na ang request mo.</h2>
            <p class="sub" style="margin-top:6px;font-size:0.96rem">
                <strong>{{ $req->type->name }}</strong> &middot; {{ $req->resident->fullName() }}
            </p>

            <div class="submitted-qr-panel">
                <div class="qr-svg-wrap" id="requestQrBox">
                    {!! $requestQrSvg !!}
                </div>
                <div class="submitted-qr-info">
                    <h3>I-save ang QR Code mo</h3>
                    <p class="sub" style="margin-top:6px">
                        I-scan lang ito anytime para ma-check ang status ng document mo.
                    </p>
                    <div class="timeframe-pill">
                        <img src="{{ asset('images/icons/clock.svg') }}" alt="" width="18" height="18" aria-hidden="true">
                        <span>Valid until <b>{{ $req->expires_at?->format('M j, Y') }}</b> (14 days)</span>
                    </div>
                    <div class="btns no-print" style="margin-top:14px">
                        <button type="button" class="btn sm" data-download-qr="requestQrBox" data-filename="DOCU138-QR-{{ $req->reference_no }}.svg">Download QR</button>
                        <a class="btn alt sm" href="{{ $trackQrUrl }}">Tingnan ang Status</a>
                    </div>
                </div>
            </div>

            <div class="optional-backup-box">
                <div class="optional-head">
                    <b>Reference Number &amp; PIN (Optional Backup)</b>
                </div>
                <div class="cred-grid" style="margin:12px 0 0">
                    <div class="cred-box">
                        <div class="sub" style="margin:0">Reference Number</div>
                        <div class="ref" id="copyRef">{{ $req->reference_no }}</div>
                        <button type="button" class="btn alt sm no-print" style="width:100%" data-copy-target="copyRef">Copy</button>
                    </div>
                    <div class="cred-box">
                        <div class="sub" style="margin:0">6-Digit PIN</div>
                        <div class="ref" id="copyPin">{{ $pin }}</div>
                        <button type="button" class="btn alt sm no-print" style="width:100%" data-copy-target="copyPin">Copy</button>
                    </div>
                </div>
            </div>

            <div class="alert alert-info" style="text-align:left;margin-top:16px">
                <strong>Dalhin kapag kukunin na sa Barangay Hall:</strong> {{ $req->type->requirements }}
            </div>

            @if($req->is_flagged)
                <div class="alert alert-info" style="text-align:left">
                    Note: Naka-queue ito para sa standard staff review.
                </div>
            @endif

            <div class="btns no-print" style="justify-content:center;margin-top:20px">
                <button
                    type="button"
                    class="btn alt"
                    data-download-receipt
                    data-ref="{{ $req->reference_no }}"
                    data-pin="{{ $pin }}"
                    data-doc="{{ $req->type->name }}"
                    data-name="{{ $req->resident->fullName() }}"
                    data-reqs="{{ $req->type->requirements }}"
                    data-qr-url="{{ $trackQrUrl }}"
                >Save receipt</button>
                <button type="button" class="btn alt" onclick="window.print()">Print</button>
                <a class="btn" href="{{ route('request.index') }}">Mag-request Ulit</a>
            </div>
        </div>
    </div>
</section>
@endsection
