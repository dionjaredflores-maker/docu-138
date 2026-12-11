@extends('layouts.app')

@section('title', 'Request Sent · DOCU-138')

@section('body_attrs') data-clear-draft="1" @endsection

@section('main')
<section class="band-soft" style="min-height:70vh">
    <div class="wrap" style="max-width:780px">
        <div class="card big">
            <div class="tick" aria-hidden="true"><img class="tick-ic" src="{{ asset('images/icons/check.svg') }}" alt="" width="32" height="32" decoding="async"></div>
            <h2>Your request was sent!</h2>
            <p class="sub" style="margin-top:6px;font-size:0.96rem">
                Document: <strong>{{ $req->type->name }} (Free of Charge)</strong> · Applicant: <strong>{{ $req->resident->fullName() }}</strong>
            </p>

            <div class="cred-grid">
                <div class="cred-box">
                    <div class="sub" style="margin:0">Reference Number</div>
                    <div class="ref" id="copyRef">{{ $req->reference_no }}</div>
                    <button type="button" class="btn alt sm no-print" style="width:100%" data-copy-target="copyRef">Copy Reference No.</button>
                </div>
                <div class="cred-box">
                    <div class="sub" style="margin:0">6-Digit Secret PIN</div>
                    <div class="ref" id="copyPin">{{ $pin }}</div>
                    <button type="button" class="btn alt sm no-print" style="width:100%" data-copy-target="copyPin">Copy PIN</button>
                </div>
            </div>

            <div class="alert alert-err" style="text-align:left">
                <strong>Write these numbers down, take a screenshot, or download the receipt below!</strong><br>
                You need both your Reference Number and 6-Digit PIN to check your request. For your privacy, the PIN is only shown once.
            </div>

            <div class="alert alert-info" style="text-align:left">
                <strong>Bring when claiming at Barangay 138 Hall:</strong> {{ $req->type->requirements }}
            </div>

            @if($req->is_flagged)
                <div class="alert alert-info" style="text-align:left">
                    Note: Your submission was queued for standard staff review.
                </div>
            @endif

            <div class="btns no-print" style="justify-content:center;margin-top:20px">
                <a class="btn" href="{{ route('track') }}">Check my request</a>
                <button
                    type="button"
                    class="btn alt"
                    data-download-receipt
                    data-ref="{{ $req->reference_no }}"
                    data-pin="{{ $pin }}"
                    data-doc="{{ $req->type->name }}"
                    data-name="{{ $req->resident->fullName() }}"
                    data-reqs="{{ $req->type->requirements }}"
                >Save receipt (.txt)</button>
                <button type="button" class="btn alt" onclick="window.print()">Print receipt</button>
                <a class="btn alt" href="{{ route('home') }}">Request another document</a>
            </div>
        </div>
    </div>
</section>
@endsection
