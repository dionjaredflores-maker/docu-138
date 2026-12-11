@extends('layouts.app')

@section('title', 'Check My Request · DOCU-138')

@section('main')
<section class="band-soft" style="min-height:70vh">
    <div class="wrap" style="max-width:860px">
        <div class="sec-head">
            <h1>Check my request</h1>
            <p>Enter the Reference Number and 6-Digit PIN you saved when you submitted your request.</p>
        </div>

        <div class="card">
            <form method="post" action="{{ route('track.show') }}" data-busy-submit data-busy-label="Checking...">
                @csrf

                @if($errors->any())
                    <div class="alert alert-err" role="alert">
                        @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
                    </div>
                @endif

                <div class="trackbox">
                    <div>
                        <label for="reference_no">Reference number</label>
                        <input id="reference_no" name="reference_no" value="{{ old('reference_no', $req->reference_no ?? '') }}" placeholder="e.g. B138-261210-ABCDE" autocomplete="off" autocapitalize="characters" maxlength="32" required>
                    </div>
                    <div>
                        <label for="pin">6-Digit PIN</label>
                        <input id="pin" name="pin" inputmode="numeric" maxlength="6" pattern="\d{6}" placeholder="e.g. 123456" required>
                    </div>
                    <button class="btn" type="submit">Check now</button>
                </div>

                @if(!empty($requireCaptcha))
                    <div style="margin-top:16px">
                        @include('partials.captcha', ['frameId' => 'trackCaptchaFrame'])
                    </div>
                @endif
            </form>

            @isset($req)
                @php($stage = match($req->status) {
                    'Submitted' => 0,
                    'Under Verification', 'Returned for Correction' => 1,
                    'Approved' => 2,
                    'Ready for Release', 'Released' => 3,
                    default => 0,
                })
                <div id="status">
                    @if($req->status === 'Rejected')
                        <p class="answer err">
                            {{ $req->type->name }}: We couldn't approve this request.
                            @if($req->remarks) Reason: {{ $req->remarks }}. @endif
                            Please visit Barangay 138 Hall for help.
                        </p>
                    @elseif($req->status === 'Returned for Correction')
                        <p class="answer err">
                            {{ $req->type->name }}: Please update your details below. Note from staff: {{ $req->remarks }}
                        </p>
                    @elseif($req->status === 'Released')
                        <p class="answer">
                            {{ $req->type->name }}: You picked up this document on {{ $req->released_at?->format('M j, Y g:i A') }}. Thank you.
                        </p>
                    @elseif($req->status === 'Ready for Release')
                        <p class="answer">
                            {{ $req->type->name }}: Your document is ready! Please pick it up at Barangay 138 Hall and bring your valid ID ({{ $req->type->requirements }}).
                        </p>
                    @elseif($req->status === 'Approved')
                        <p class="answer">
                            {{ $req->type->name }}: Your request is approved and being prepared for signature. Please wait for the pickup status.
                        </p>
                    @elseif($req->status === 'Under Verification')
                        <p class="answer">
                            {{ $req->type->name }}: Barangay staff are checking your request.
                        </p>
                    @else
                        <p class="answer">
                            {{ $req->type->name }}: We received your request. Staff will check it soon.
                        </p>
                    @endif

                    @if($req->status !== 'Rejected')
                        <ol class="steps">
                            <li class="{{ $req->status === 'Submitted' ? 'now' : 'done' }}">
                                Request received {{ $req->status === 'Submitted' ? '(now)' : '' }}
                            </li>
                            <li class="{{ in_array($req->status, ['Under Verification', 'Returned for Correction'], true) ? 'now' : ($stage > 1 ? 'done' : '') }}">
                                Being checked by staff {{ in_array($req->status, ['Under Verification', 'Returned for Correction'], true) ? '(now)' : '' }}
                            </li>
                            <li class="{{ $req->status === 'Approved' ? 'now' : ($stage > 2 ? 'done' : '') }}">
                                Document prepared {{ $req->status === 'Approved' ? '(now)' : '' }}
                            </li>
                            <li class="{{ $req->status === 'Ready for Release' ? 'now' : ($req->status === 'Released' ? 'done' : '') }}">
                                Ready for pickup {{ $req->status === 'Ready for Release' ? '(now)' : '' }}
                            </li>
                        </ol>
                    @endif

                    @if($req->status === 'Returned for Correction')
                        <div class="card" style="background:var(--tint);border-color:var(--line-tint);margin-top:18px">
                            <h3 style="margin-bottom:6px">Submit Corrections</h3>
                            <p class="sub">Fix the details requested by staff below, then tap Resubmit Request.</p>
                            <form method="post" action="{{ route('track.resubmit', $req) }}" data-busy-submit data-busy-label="Resubmitting...">
                                @csrf
                                <div class="f">
                                    <label for="resub_address">Address in Barangay 138</label>
                                    <input id="resub_address" name="address" value="{{ old('address', $req->resident->address) }}" required>
                                </div>
                                <div class="f">
                                    <label for="resub_purpose">Purpose</label>
                                    <input id="resub_purpose" name="purpose" value="{{ old('purpose', $req->purpose) }}" required>
                                </div>
                                <button type="submit" class="btn">Resubmit Request</button>
                            </form>
                        </div>
                    @endif
                </div>
            @endisset
        </div>
    </div>
</section>
@endsection
