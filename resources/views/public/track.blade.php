@extends('layouts.app')

@section('title', 'Check My Request · DOCU-138')

@section('main')
@php($tab = $activeTab ?? ($errors->hasAny(['reference_no', 'pin', 'captcha_code']) ? 'manual' : 'qr'))

<section class="track-hero">
    <div class="wrap">
        <div class="track-hero-inner">
            <span class="pill status-submitted">Kabarangay Tracker · QR Code &amp; Optional Ref No.</span>
            <h1 style="margin-top:10px">Kabarangay, <b>i-check ang request mo!</b></h1>
            <p class="lead" style="margin:10px auto 0">
                I-scan o i-upload ang iyong Request QR Code para makita agad ang color-coded status, validation state, at natitirang araw. Maaari ring gamitin ang Reference Number bilang optional na paraan.
            </p>
        </div>
    </div>
</section>

<section class="band-soft" style="min-height:66vh;padding-top:32px">
    <div class="wrap">
        @if(isset($req))
            @php($meta = \App\Models\DocRequest::statusMeta($req->status))
            @php($stage = match($req->status) {
                'Submitted' => 0,
                'Under Verification', 'Returned for Correction' => 1,
                'Approved' => 2,
                'Ready for Release', 'Released' => 3,
                default => 0,
            })

            <div class="card result-shell">
                <div class="status-banner {{ $meta['class'] }}">
                    <div class="status-banner-main">
                        <div class="status-pills-row">
                            <span class="pill {{ $meta['class'] }}">{{ $meta['label'] }}</span>
                            @if($req->validated_at)
                                <span class="pill status-ready">
                                    <img src="{{ asset('images/icons/shield-check.svg') }}" alt="" width="14" height="14" aria-hidden="true">
                                    Validated by Barangay 138
                                </span>
                            @elseif(!in_array($req->status, ['Rejected', 'Expired'], true))
                                <span class="pill status-verifying">Pending Staff Validation</span>
                            @endif
                        </div>
                        <h2 style="margin-top:10px">{{ $req->type->name }}</h2>
                        <p class="status-tagalog">{{ $meta['tagalog'] }}</p>
                    </div>
                    <div class="status-timeframe">
                        <img src="{{ asset('images/icons/clock.svg') }}" alt="" width="20" height="20" aria-hidden="true">
                        <div>
                            <small>Request Time Frame (14 Days)</small>
                            <b>{{ $req->timeFrameLabel() }}</b>
                        </div>
                    </div>
                </div>

                @if(!in_array($req->status, ['Rejected', 'Expired'], true))
                    <ol class="hstepper" aria-label="Request progress">
                        <li class="{{ $req->status === 'Submitted' ? 'now' : 'done' }}">
                            <span class="hst-dot">1</span>
                            <div>
                                <b>Request received</b>
                                <small>Natanggap online</small>
                            </div>
                        </li>
                        <li class="{{ in_array($req->status, ['Under Verification', 'Returned for Correction'], true) ? 'now' : ($stage > 1 ? 'done' : '') }}">
                            <span class="hst-dot">2</span>
                            <div>
                                <b>Being checked &amp; validated</b>
                                <small>Sinusuri ng staff</small>
                            </div>
                        </li>
                        <li class="{{ $req->status === 'Approved' ? 'now' : ($stage > 2 ? 'done' : '') }}">
                            <span class="hst-dot">3</span>
                            <div>
                                <b>Document prepared</b>
                                <small>Pirma at dry seal</small>
                            </div>
                        </li>
                        <li class="{{ $req->status === 'Ready for Release' ? 'now' : ($req->status === 'Released' ? 'done' : '') }}">
                            <span class="hst-dot">4</span>
                            <div>
                                <b>{{ $req->status === 'Released' ? 'Released / Picked up' : 'Ready for pickup' }}</b>
                                <small>Sa Barangay 138 Hall</small>
                            </div>
                        </li>
                    </ol>
                @endif

                <div class="result-grid">
                    <div>
                        <dl class="result-dl">
                            <div><dt>Applicant</dt><dd>{{ $req->resident->fullName() }}</dd></div>
                            <div><dt>Reference No.</dt><dd>{{ $req->reference_no }}</dd></div>
                            <div><dt>Purpose</dt><dd>{{ $req->purpose }}</dd></div>
                            <div><dt>Date Requested</dt><dd>{{ $req->created_at->format('M j, Y g:i A') }}</dd></div>
                            <div><dt>Validated At</dt><dd>{{ $req->validated_at ? $req->validated_at->format('M j, Y g:i A') : 'Pending Barangay 138 validation' }}</dd></div>
                            <div><dt>Fee</dt><dd>Free of Charge (Walang Bayad)</dd></div>
                        </dl>

                        @if($req->status === 'Returned for Correction' && !$req->isExpired())
                            <div class="card" style="background:var(--danger-tint);border-color:var(--status-danger-bg);margin-top:16px">
                                <h3 style="color:var(--status-danger-fg);margin-bottom:6px">Submit Corrections</h3>
                                <p class="sub">Note from staff: <b>{{ $req->remarks ?: 'Please update your details.' }}</b></p>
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
                        @elseif($req->isExpired())
                            <div class="alert alert-err" style="margin-top:16px">
                                <strong>Nag-expire na ang request na ito (lumagpas sa 14 days).</strong> Maaari kang magpadala ng panibagong request kung kailangan pa ang dokumento.
                                <div style="margin-top:10px">
                                    <a href="{{ route('request.index') }}" class="btn sm">Mag-request ng Bago</a>
                                </div>
                            </div>
                        @elseif($req->status === 'Ready for Release')
                            <div class="alert alert-ok" style="margin-top:16px">
                                <strong>Handa na para kunin!</strong> Dalhin sa Barangay 138 Hall (Mon–Fri, 8:00 AM – 5:00 PM): {{ $req->type->requirements }}
                            </div>
                        @endif
                    </div>

                    <div>
                        @if(!empty($requestQrSvg))
                            <div class="mini-qr-card" id="trackResultQr">
                                <div class="qr-frame-sm">{!! $requestQrSvg !!}</div>
                                <small>Personal Request QR Code</small>
                                <button type="button" class="btn alt sm no-print" data-download-qr="trackResultQr" data-filename="DOCU138-QR-{{ $req->reference_no }}.svg">Save QR</button>
                            </div>
                        @endif

                        <div class="history-box">
                            <h3 style="margin-bottom:14px">Activity History</h3>
                            <ol class="steps">
                                @foreach($req->logs as $l)
                                    @php($lMeta = \App\Models\DocRequest::statusMeta($l->status))
                                    <li class="done">
                                        <span class="pill sm {{ $lMeta['class'] }}">{{ $lMeta['label'] }}</span>
                                        <div style="margin-top:4px"><b>{{ $l->action }}</b></div>
                                        @if($l->note)<div class="sub">Note: {{ $l->note }}</div>@endif
                                        <div class="sub">{{ $l->created_at->format('M j, Y g:i A') }}</div>
                                    </li>
                                @endforeach
                            </ol>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <div class="track-hub" @if(isset($req)) style="margin-top:26px" @endif>
            <div class="card track-lookup-card">
                <div class="seg-tabs" role="tablist" aria-label="Tracking methods">
                    <button type="button" role="tab" class="seg-tab {{ $tab === 'qr' ? 'is-active' : '' }}" aria-selected="{{ $tab === 'qr' ? 'true' : 'false' }}" data-track-tab="qr">
                        <img src="{{ asset('images/icons/qr.svg') }}" alt="" width="18" height="18" aria-hidden="true">
                        <span>QR Code Scanner (Main)</span>
                    </button>
                    <button type="button" role="tab" id="manual" class="seg-tab {{ $tab === 'manual' ? 'is-active' : '' }}" aria-selected="{{ $tab === 'manual' ? 'true' : 'false' }}" data-track-tab="manual">
                        <img src="{{ asset('images/icons/search.svg') }}" alt="" width="18" height="18" aria-hidden="true">
                        <span>Reference Number (Optional)</span>
                    </button>
                </div>

                @if($errors->any())
                    <div class="alert alert-err" role="alert">
                        @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
                    </div>
                @endif

                <div data-track-panel="qr" {{ $tab === 'qr' ? '' : 'hidden' }}>
                    <div class="qr-scanner-panel">
                        <h3>I-scan o i-upload ang iyong QR Code</h3>
                        <p class="sub">
                            Gamitin ang camera ng cellphone o i-upload ang screenshot ng QR code na nakuha mo pagkatapos mag-submit.
                        </p>

                        <div class="qr-scan-actions">
                            <button type="button" class="btn sm" id="startQrScanBtn">
                                <img src="{{ asset('images/icons/camera.svg') }}" alt="" width="18" height="18" class="btn-ic-white" aria-hidden="true">
                                <span>Buksan ang Camera</span>
                            </button>
                            <label class="btn alt sm" for="qrImageUpload" style="margin:0;cursor:pointer">
                                <img src="{{ asset('images/icons/upload.svg') }}" alt="" width="18" height="18" aria-hidden="true">
                                <span>Upload QR Screenshot</span>
                            </label>
                            <input type="file" id="qrImageUpload" accept="image/*,.svg" hidden>
                        </div>

                        <div id="qrVideoWrap" class="qr-video-wrap" hidden>
                            <video id="qrVideo" playsinline muted></video>
                            <div class="qr-reticle" aria-hidden="true"></div>
                        </div>

                        <p id="qrScanStatus" class="sub" style="margin-top:10px;font-weight:600" aria-live="polite"></p>
                    </div>
                </div>

                <div data-track-panel="manual" {{ $tab === 'manual' ? '' : 'hidden' }}>
                    <h3 style="margin-bottom:4px">Optional: Reference Number &amp; PIN</h3>
                    <p class="sub" style="margin-bottom:16px">Gamitin ito kung walang QR code. Ilagay ang Reference Number at 6-digit PIN.</p>

                    <form method="post" action="{{ route('track.show') }}" data-busy-submit data-busy-label="Checking...">
                        @csrf
                        <div class="trackbox">
                            <div>
                                <label for="reference_no">Reference number</label>
                                <input id="reference_no" name="reference_no" value="{{ old('reference_no', $req->reference_no ?? '') }}" placeholder="e.g. B138-261211-ABCDE" autocomplete="off" autocapitalize="characters" maxlength="32" required>
                            </div>
                            <div>
                                <label for="pin">6-Digit PIN <small class="field-rule">(Numbers only)</small></label>
                                <input id="pin" name="pin" inputmode="numeric" maxlength="6" pattern="\d{6}" data-digits-only="6" placeholder="e.g. 123456" required>
                            </div>
                            <button class="btn" type="submit">I-check Ngayon</button>
                        </div>

                        @if(!empty($requireCaptcha))
                            <div style="margin-top:16px">
                                @include('partials.captcha', ['frameId' => 'trackCaptchaFrame'])
                            </div>
                        @endif
                    </form>
                </div>
            </div>

            <aside class="card track-guide-card">
                <div class="general-qr-box">
                    <div class="qr-frame-sm">{!! $generalQrSvg !!}</div>
                    <div>
                        <h3>General Barangay 138 QR Code</h3>
                        <p class="sub" style="margin:4px 0 0">I-scan ito sa Barangay Hall o poster para mabuksan agad ang tracking page sa cellphone.</p>
                    </div>
                </div>

                <hr style="border:0;border-top:1px solid var(--line-soft);margin:18px 0">

                <h4 class="legend-title">Color-Coded Status Guide</h4>
                <ul class="status-legend">
                    @foreach(\App\Models\DocRequest::STATUSES as $st)
                        @php($m = \App\Models\DocRequest::statusMeta($st))
                        <li>
                            <span class="pill sm {{ $m['class'] }}">{{ $m['label'] }}</span>
                        </li>
                    @endforeach
                </ul>
            </aside>
        </div>
    </div>
</section>
@endsection
