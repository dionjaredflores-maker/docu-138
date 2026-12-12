@extends('layouts.app')

@section('title', 'Track My Request · DOCU-138')

@section('main')
@php($tab = $activeTab ?? ($errors->hasAny(['reference_no', 'pin', 'captcha_code']) ? 'manual' : 'qr'))

<section class="track-hero">
    <div class="wrap">
        <div class="track-hero-inner">
            <h1>Nasaan na ang <b>request mo?</b></h1>
            <p class="lead" style="margin:8px auto 0">
                I-scan ang personal QR Code mo o ilagay ang Reference Number para makita ang live status.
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
                        <img src="{{ asset('images/icons/clock.svg') }}" alt="" width="18" height="18" aria-hidden="true">
                        <div>
                            <small>14-Day Validity</small>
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
                                <small>Na-receive online</small>
                            </div>
                        </li>
                        <li class="{{ in_array($req->status, ['Under Verification', 'Returned for Correction'], true) ? 'now' : ($stage > 1 ? 'done' : '') }}">
                            <span class="hst-dot">2</span>
                            <div>
                                <b>Staff validation</b>
                                <small>Chine-check ng staff</small>
                            </div>
                        </li>
                        <li class="{{ $req->status === 'Approved' ? 'now' : ($stage > 2 ? 'done' : '') }}">
                            <span class="hst-dot">3</span>
                            <div>
                                <b>Preparing PDF</b>
                                <small>Pirma at dry seal</small>
                            </div>
                        </li>
                        <li class="{{ $req->status === 'Ready for Release' ? 'now' : ($req->status === 'Released' ? 'done' : '') }}">
                            <span class="hst-dot">4</span>
                            <div>
                                <b>{{ $req->status === 'Released' ? 'Released' : 'Ready for pick up' }}</b>
                                <small>Barangay 138 Hall</small>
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
                            <div><dt>Validated</dt><dd>{{ $req->validated_at ? $req->validated_at->format('M j, Y g:i A') : 'Pending' }}</dd></div>
                        </dl>

                        @if($req->status === 'Returned for Correction' && !$req->isExpired())
                            <div class="card" style="background:var(--danger-tint);border-color:var(--status-danger-bg);margin-top:16px">
                                <h3 style="color:var(--status-danger-fg);margin-bottom:6px">Submit Corrections</h3>
                                <p class="sub">Note ng staff: <b>{{ $req->remarks ?: 'Paki-update ang iyong details.' }}</b></p>
                                <form method="post" action="{{ route('track.resubmit', $req) }}" data-busy-submit data-busy-label="Resubmitting...">
                                    @csrf
                                    <div class="f">
                                        <label for="resub_address">Address sa Barangay 138</label>
                                        <input id="resub_address" name="address" value="{{ old('address', $req->resident->address) }}" data-no-leading-special="1" required>
                                    </div>
                                    <div class="f">
                                        <label for="resub_purpose">Purpose</label>
                                        <input id="resub_purpose" name="purpose" value="{{ old('purpose', $req->purpose) }}" required>
                                    </div>
                                    <button type="submit" class="btn">I-resubmit</button>
                                </form>
                            </div>
                        @elseif($req->isExpired())
                            <div class="alert alert-err" style="margin-top:16px">
                                <strong>Nag-expire na ang request mo (14 days).</strong>
                                <div style="margin-top:10px">
                                    <a href="{{ route('request.index') }}" class="btn sm">Mag-request Ulit</a>
                                </div>
                            </div>
                        @elseif($req->status === 'Ready for Release')
                            <div class="alert alert-ok" style="margin-top:16px">
                                <strong>Ready na!</strong> Dalhin sa Barangay 138 Hall (Mon–Fri, 8AM–5PM): {{ $req->type->requirements }}
                            </div>
                        @endif
                    </div>

                    <div>
                        @if(!empty($requestQrSvg))
                            <div class="mini-qr-card" id="trackResultQr">
                                <div class="qr-frame-sm">{!! $requestQrSvg !!}</div>
                                <small>Request QR Code</small>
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
                                        @if($l->note)<div class="sub">{{ $l->note }}</div>@endif
                                        <div class="sub">{{ $l->created_at->format('M j, Y g:i A') }}</div>
                                    </li>
                                @endforeach
                            </ol>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <div class="track-hub-clean" @if(isset($req)) style="margin-top:24px" @endif>
            <div class="card">
                <div class="seg-tabs" role="tablist" aria-label="Tracking methods">
                    <button type="button" role="tab" class="seg-tab {{ $tab === 'qr' ? 'is-active' : '' }}" aria-selected="{{ $tab === 'qr' ? 'true' : 'false' }}" data-track-tab="qr">
                        <img src="{{ asset('images/icons/qr.svg') }}" alt="" width="18" height="18" aria-hidden="true">
                        <span>QR Code</span>
                    </button>
                    <button type="button" role="tab" id="manual" class="seg-tab {{ $tab === 'manual' ? 'is-active' : '' }}" aria-selected="{{ $tab === 'manual' ? 'true' : 'false' }}" data-track-tab="manual">
                        <img src="{{ asset('images/icons/search.svg') }}" alt="" width="18" height="18" aria-hidden="true">
                        <span>Reference No. (Optional)</span>
                    </button>
                </div>

                @if($errors->any())
                    <div class="alert alert-err" role="alert">
                        @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
                    </div>
                @endif

                <div data-track-panel="qr" {{ $tab === 'qr' ? '' : 'hidden' }}>
                    <h3>I-scan o i-upload ang QR Code mo</h3>
                    <p class="sub">Gamitin ang camera ng phone mo o mag-upload ng QR screenshot.</p>

                    <div class="qr-scan-actions">
                        <button type="button" class="btn sm" id="startQrScanBtn">
                            <img src="{{ asset('images/icons/camera.svg') }}" alt="" width="18" height="18" class="btn-ic-white" aria-hidden="true">
                            <span>Buksan ang Camera</span>
                        </button>
                        <label class="btn alt sm" for="qrImageUpload" style="margin:0;cursor:pointer">
                            <img src="{{ asset('images/icons/upload.svg') }}" alt="" width="18" height="18" aria-hidden="true">
                            <span>Mag-upload ng QR</span>
                        </label>
                        <input type="file" id="qrImageUpload" accept="image/*,.svg" hidden>
                    </div>

                    <div id="qrVideoWrap" class="qr-video-wrap" hidden>
                        <video id="qrVideo" playsinline muted></video>
                        <div class="qr-reticle" aria-hidden="true"></div>
                    </div>

                    <p id="qrScanStatus" class="sub" style="margin-top:10px;font-weight:600" aria-live="polite"></p>
                </div>

                <div data-track-panel="manual" {{ $tab === 'manual' ? '' : 'hidden' }}>
                    <h3 style="margin-bottom:12px">Lookup gamit ang Reference No. &amp; PIN</h3>

                    <form method="post" action="{{ route('track.show') }}" data-busy-submit data-busy-label="Checking...">
                        @csrf
                        <div class="trackbox">
                            <div>
                                <label for="reference_no">Reference number</label>
                                <input id="reference_no" name="reference_no" value="{{ old('reference_no', $req->reference_no ?? '') }}" placeholder="B138-261211-ABCDE" autocomplete="off" autocapitalize="characters" maxlength="32" required>
                            </div>
                            <div>
                                <label for="pin">6-Digit PIN</label>
                                <input id="pin" name="pin" inputmode="numeric" maxlength="6" pattern="\d{6}" data-digits-only="6" placeholder="123456" required>
                            </div>
                            <button class="btn" type="submit">I-check Status</button>
                        </div>

                        @if(!empty($requireCaptcha))
                            <div style="margin-top:16px">
                                @include('partials.captcha', ['frameId' => 'trackCaptchaFrame'])
                            </div>
                        @endif
                    </form>
                </div>
            </div>

            <div class="track-extras">
                <div class="card general-qr-box" style="padding:18px 22px">
                    <div class="qr-frame-sm">{!! $generalQrSvg !!}</div>
                    <div>
                        <h3 style="font-size:1rem">General Barangay 138 QR Code</h3>
                        <p class="sub" style="margin:4px 0 0">I-scan ito para mabuksan agad ang tracker page sa phone mo.</p>
                    </div>
                </div>

                <details class="legend-details">
                    <summary>Status Color Guide</summary>
                    <ul class="status-legend" style="margin-top:12px">
                        @foreach(\App\Models\DocRequest::STATUSES as $st)
                            @php($m = \App\Models\DocRequest::statusMeta($st))
                            <li>
                                <span class="pill sm {{ $m['class'] }}">{{ $m['label'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                </details>
            </div>
        </div>
    </div>
</section>
@endsection
