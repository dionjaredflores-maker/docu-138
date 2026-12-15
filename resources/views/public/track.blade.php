@extends('layouts.app')

@section('title', __('ui.track_title'))

@section('main')
@php($tab = $activeTab ?? ($errors->hasAny(['reference_no', 'pin', 'captcha_code']) ? 'manual' : 'qr'))

<section class="track-hero">
    <div class="wrap">
        <div class="page-back-row">
            @include('partials.back-button', [
                'href' => isset($req) ? route('track') : route('home'),
                'label' => isset($req) ? __('ui.back_track') : __('ui.back_home'),
            ])
        </div>
        <div class="track-hero-inner">
            <h1>{{ __('ui.track_h1_prefix') }}<b>{{ __('ui.track_h1_accent') }}</b></h1>
            <p class="lead" style="margin:8px 0 0">
                {{ __('ui.track_lead') }}
            </p>
        </div>
    </div>
</section>

<section class="band-soft" style="min-height:66vh;padding-top:32px">
    <div class="wrap">
        @if(isset($req))
            @php($meta = \App\Models\DocRequest::statusMeta($req->status))
            @php($reqKey = 'ui.docs.' . $req->type->template . '.reqs')
            @php($docReqs = __($reqKey) !== $reqKey ? __($reqKey) : $req->type->requirements)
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
                                    {{ __('ui.validated_badge') }}
                                </span>
                            @elseif(!in_array($req->status, ['Rejected', 'Expired'], true))
                                <span class="pill status-verifying">{{ __('ui.pending_val_badge') }}</span>
                            @endif
                        </div>
                        <h2 style="margin-top:10px">{{ $req->type->name }}</h2>
                        <p class="status-tagalog">{{ $meta['tagalog'] }}</p>
                    </div>
                    <div class="status-timeframe">
                        <img src="{{ asset('images/icons/clock.svg') }}" alt="" width="18" height="18" aria-hidden="true">
                        <div>
                            <small>{{ __('ui.validity_14d') }}</small>
                            <b>{{ $req->timeFrameLabel() }}</b>
                        </div>
                    </div>
                </div>

                @if(!in_array($req->status, ['Rejected', 'Expired'], true))
                    <ol class="hstepper" aria-label="Request progress">
                        <li class="{{ $req->status === 'Submitted' ? 'now' : 'done' }}">
                            <span class="hst-dot">1</span>
                            <div>
                                <b>{{ __('ui.progress_1_title') }}</b>
                                <small>{{ __('ui.progress_1_sub') }}</small>
                            </div>
                        </li>
                        <li class="{{ in_array($req->status, ['Under Verification', 'Returned for Correction'], true) ? 'now' : ($stage > 1 ? 'done' : '') }}">
                            <span class="hst-dot">2</span>
                            <div>
                                <b>{{ __('ui.progress_2_title') }}</b>
                                <small>{{ __('ui.progress_2_sub') }}</small>
                            </div>
                        </li>
                        <li class="{{ $req->status === 'Approved' ? 'now' : ($stage > 2 ? 'done' : '') }}">
                            <span class="hst-dot">3</span>
                            <div>
                                <b>{{ __('ui.progress_3_title') }}</b>
                                <small>{{ __('ui.progress_3_sub') }}</small>
                            </div>
                        </li>
                        <li class="{{ $req->status === 'Ready for Release' ? 'now' : ($req->status === 'Released' ? 'done' : '') }}">
                            <span class="hst-dot">4</span>
                            <div>
                                <b>{{ $req->status === 'Released' ? __('ui.progress_4_released') : __('ui.progress_4_ready') }}</b>
                                <small>{{ __('ui.progress_4_sub') }}</small>
                            </div>
                        </li>
                    </ol>
                @endif

                <div class="result-grid">
                    <div>
                        <dl class="result-dl">
                            <div><dt>{{ __('ui.lbl_applicant') }}</dt><dd>{{ $req->resident->fullName() }}</dd></div>
                            <div><dt>{{ __('ui.ref_no') }}</dt><dd>{{ $req->reference_no }}</dd></div>
                            <div><dt>{{ __('ui.lbl_purpose') }}</dt><dd>{{ $req->purpose }}</dd></div>
                            <div><dt>{{ __('ui.lbl_date_requested') }}</dt><dd>{{ $req->created_at->format('M j, Y g:i A') }}</dd></div>
                            <div><dt>{{ __('ui.lbl_validated') }}</dt><dd>{{ $req->validated_at ? $req->validated_at->format('M j, Y g:i A') : __('ui.lbl_pending') }}</dd></div>
                        </dl>

                        @if($req->status === 'Returned for Correction' && !$req->isExpired())
                            <div class="card" style="background:var(--danger-tint);border-color:var(--status-danger-bg);margin-top:16px">
                                <h3 style="color:var(--status-danger-fg);margin-bottom:6px">{{ __('ui.submit_corrections') }}</h3>
                                <p class="sub">{{ __('ui.staff_note') }} <b>{{ $req->remarks ?: __('ui.staff_note_default') }}</b></p>
                                <form method="post" action="{{ route('track.resubmit', $req) }}" data-busy-submit data-busy-label="{{ __('ui.btn_sending') }}">
                                    @csrf
                                    <div class="f">
                                        <label for="resub_address">{{ __('ui.home_address') }}</label>
                                        <input id="resub_address" name="address" value="{{ old('address', $req->resident->address) }}" minlength="6" maxlength="255" data-no-leading-special="1" required>
                                    </div>
                                    <div class="f">
                                        <label for="resub_purpose">{{ __('ui.lbl_purpose') }}</label>
                                        <input id="resub_purpose" name="purpose" value="{{ old('purpose', $req->purpose) }}" minlength="3" maxlength="200" data-no-leading-special="1" required>
                                    </div>
                                    <button type="submit" class="btn">{{ __('ui.btn_resubmit') }}</button>
                                </form>
                            </div>
                        @elseif($req->isExpired())
                            <div class="alert alert-err" style="margin-top:16px">
                                <strong>{{ __('ui.expired_notice') }}</strong>
                                <div style="margin-top:10px">
                                    <a href="{{ route('request.index') }}" class="btn sm">{{ __('ui.request_again') }}</a>
                                </div>
                            </div>
                        @elseif($req->status === 'Ready for Release')
                            <div class="alert alert-ok" style="margin-top:16px">
                                <strong>{{ __('ui.ready_notice_prefix') }}</strong> {{ __('ui.ready_notice_body') }} {{ $docReqs }}
                            </div>
                        @endif
                    </div>

                    <div>
                        @if(!empty($requestQrSvg))
                            <div class="mini-qr-card" id="trackResultQr">
                                <div class="qr-frame-sm">{!! $requestQrSvg !!}</div>
                                <small>{{ __('ui.request_qr_label') }}</small>
                                <button type="button" class="btn alt sm no-print" data-download-qr="trackResultQr" data-filename="iAppsTondo-MIS-QR-{{ $req->reference_no }}.svg">{{ __('ui.save_qr') }}</button>
                            </div>
                        @endif

                        <div class="history-box">
                            <h3 style="margin-bottom:14px">{{ __('ui.activity_history') }}</h3>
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
                        <span>{{ __('ui.tab_qr') }}</span>
                    </button>
                    <button type="button" role="tab" id="manual" class="seg-tab {{ $tab === 'manual' ? 'is-active' : '' }}" aria-selected="{{ $tab === 'manual' ? 'true' : 'false' }}" data-track-tab="manual">
                        <img src="{{ asset('images/icons/search.svg') }}" alt="" width="18" height="18" aria-hidden="true">
                        <span>{{ __('ui.tab_manual') }}</span>
                    </button>
                </div>

                @if($errors->any())
                    <div class="alert alert-err" role="alert">
                        @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
                    </div>
                @endif

                <div data-track-panel="qr" {{ $tab === 'qr' ? '' : 'hidden' }}>
                    <h3>{{ __('ui.scan_qr_heading') }}</h3>
                    <p class="sub">{{ __('ui.scan_qr_desc') }}</p>

                    <div class="qr-scan-actions">
                        <button type="button" class="btn sm" id="startQrScanBtn">
                            <img src="{{ asset('images/icons/camera.svg') }}" alt="" width="18" height="18" class="btn-ic-white" aria-hidden="true">
                            <span>{{ __('ui.open_camera') }}</span>
                        </button>
                        <label class="btn alt sm" for="qrImageUpload" style="margin:0;cursor:pointer">
                            <img src="{{ asset('images/icons/upload.svg') }}" alt="" width="18" height="18" aria-hidden="true">
                            <span>{{ __('ui.upload_qr') }}</span>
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
                    <h3 style="margin-bottom:12px">{{ __('ui.manual_heading') }}</h3>

                    <form method="post" action="{{ route('track.show') }}" data-busy-submit data-busy-label="{{ __('ui.checking') }}">
                        @csrf
                        <div class="trackbox">
                            <div>
                                <label for="reference_no">{{ __('ui.ref_no') }}</label>
                                <input id="reference_no" name="reference_no" value="{{ old('reference_no', $req->reference_no ?? '') }}" placeholder="B138-261215-ABCDE" autocomplete="off" autocapitalize="characters" maxlength="32" pattern="[Bb]138-\d{6}-[A-Za-z0-9]{4,8}" required>
                            </div>
                            <div>
                                <label for="pin">{{ __('ui.pin_6') }}</label>
                                <input id="pin" name="pin" inputmode="numeric" maxlength="6" pattern="\d{6}" data-digits-only="6" placeholder="123456" required>
                            </div>
                            <button class="btn" type="submit">{{ __('ui.btn_check_status') }}</button>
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
                <details class="legend-details">
                    <summary>{{ __('ui.status_color_guide') }}</summary>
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
