@extends('layouts.app')

@section('title', __('ui.submitted_title'))

@section('body_attrs') data-clear-draft="1" @endsection

@section('main')
@php($reqKey = 'ui.docs.' . $req->type->template . '.reqs')
@php($docReqs = __($reqKey) !== $reqKey ? __($reqKey) : $req->type->requirements)

<section class="band-soft" style="min-height:74vh">
    <div class="wrap" style="max-width:740px">
        <div class="card big">
            <div class="tick" aria-hidden="true"><img class="tick-ic" src="{{ asset('images/icons/check.svg') }}" alt="" width="32" height="32" decoding="async"></div>
            <h2>{{ __('ui.submitted_heading') }}</h2>
            <p class="sub" style="margin-top:6px;font-size:0.96rem">
                <strong>{{ $req->type->name }}</strong> &middot; {{ $req->resident->fullName() }}
            </p>

            <div class="submitted-qr-panel">
                <div class="qr-svg-wrap" id="requestQrBox">
                    {!! $requestQrSvg !!}
                </div>
                <div class="submitted-qr-info">
                    <h3>{{ __('ui.save_qr_heading') }}</h3>
                    <p class="sub" style="margin-top:6px">
                        {{ __('ui.save_qr_desc') }}
                    </p>
                    <div class="timeframe-pill">
                        <img src="{{ asset('images/icons/clock.svg') }}" alt="" width="18" height="18" aria-hidden="true">
                        <span>{{ __('ui.valid_until') }} <b>{{ $req->expires_at?->format('M j, Y') }}</b> {{ __('ui.days_14') }}</span>
                    </div>
                    <div class="btns no-print" style="margin-top:14px">
                        <button type="button" class="btn sm" data-download-qr="requestQrBox" data-filename="iAppsTondo-MIS-QR-{{ $req->reference_no }}.svg">{{ __('ui.download_qr') }}</button>
                        <a class="btn alt sm" href="{{ $trackQrUrl }}">{{ __('ui.view_status') }}</a>
                    </div>
                </div>
            </div>

            <div class="optional-backup-box">
                <div class="optional-head">
                    <b>{{ __('ui.backup_heading') }}</b>
                </div>
                <div class="cred-grid" style="margin:12px 0 0">
                    <div class="cred-box">
                        <div class="sub" style="margin:0">{{ __('ui.ref_no') }}</div>
                        <div class="ref" id="copyRef">{{ $req->reference_no }}</div>
                        <button type="button" class="btn alt sm no-print" style="width:100%" data-copy-target="copyRef">{{ __('ui.copy') }}</button>
                    </div>
                    <div class="cred-box">
                        <div class="sub" style="margin:0">{{ __('ui.pin_6') }}</div>
                        <div class="ref" id="copyPin">{{ $pin }}</div>
                        <button type="button" class="btn alt sm no-print" style="width:100%" data-copy-target="copyPin">{{ __('ui.copy') }}</button>
                    </div>
                </div>
            </div>

            <div class="alert alert-info" style="text-align:left;margin-top:16px">
                <strong>{{ __('ui.bring_pickup') }}</strong> {{ $docReqs }}
            </div>

            @if($req->is_flagged)
                <div class="alert alert-info" style="text-align:left">
                    {{ __('ui.flagged_note') }}
                </div>
            @endif

            <div id="satThanksBanner" class="alert alert-ok" style="text-align:left;margin-top:12px" @if(!$req->satisfaction) hidden @endif>
                {{ __('ui.sat_thanks') }}
            </div>

            <div class="btns no-print" style="justify-content:center;margin-top:20px">
                <button
                    type="button"
                    class="btn alt"
                    data-download-receipt
                    data-ref="{{ $req->reference_no }}"
                    data-pin="{{ $pin }}"
                    data-doc="{{ $req->type->name }}"
                    data-name="{{ $req->resident->fullName() }}"
                    data-reqs="{{ $docReqs }}"
                    data-qr-url="{{ $trackQrUrl }}"
                >{{ __('ui.save_receipt') }}</button>
                <button type="button" class="btn alt" onclick="window.print()">{{ __('ui.print') }}</button>
                @if(!empty($showSatisfactionPopup))
                    <button type="button" class="btn alt" id="openSatisfactionBtn">{{ __('ui.rate_experience_btn') }}</button>
                @endif
                <a class="btn" href="{{ route('request.index') }}">{{ __('ui.request_again') }}</a>
            </div>
        </div>
    </div>
</section>

{{-- Client Satisfaction Rating Pop-Up (identifies rater by requested document name) --}}
<div
    id="satisfactionModal"
    class="doc-modal-backdrop no-print"
    role="dialog"
    aria-modal="true"
    aria-labelledby="satModalTitle"
    data-auto-open="{{ !empty($showSatisfactionPopup) ? '1' : '0' }}"
    hidden
>
    <div class="doc-modal sat-modal">
        <div class="sat-badge">{{ __('ui.sat_rater_label') }} <strong>{{ $req->type->name }}</strong></div>
        <h3 id="satModalTitle">{{ __('ui.sat_title') }}</h3>
        <p class="sub" style="margin:6px 0 14px">{{ __('ui.sat_subtitle') }}</p>

        <form id="satisfactionForm" method="post" action="{{ route('satisfaction.store') }}">
            @csrf
            <input type="hidden" name="doc_request_id" value="{{ $req->id }}">
            <input type="hidden" name="rating" id="satRatingValue" value="">

            <div class="sat-stars-wrap">
                <p class="sub" style="margin:0 0 8px;font-weight:600">{{ __('ui.sat_choose_star') }}</p>
                <div class="sat-stars" role="radiogroup" aria-label="{{ __('ui.sat_choose_star') }}">
                    @for($s = 1; $s <= 5; $s++)
                        <button type="button" class="sat-star" data-star="{{ $s }}" aria-label="{{ $s }} / 5" aria-checked="false" role="radio">&#9733;</button>
                    @endfor
                </div>
                <p id="satRatingLabel" class="sat-rating-label" aria-live="polite">&nbsp;</p>
            </div>

            <div class="f" style="text-align:left;margin-top:10px">
                <label for="satComment">{{ __('ui.sat_comment_label') }}</label>
                <textarea id="satComment" name="comment" rows="3" maxlength="300" data-no-leading-special="1" placeholder="{{ __('ui.sat_comment_ph') }}"></textarea>
            </div>

            <p id="satErrorMsg" class="msg" hidden style="text-align:left;margin-bottom:10px"></p>

            <div class="doc-modal-actions">
                <button type="button" class="btn alt" id="satSkipBtn">{{ __('ui.sat_skip') }}</button>
                <button type="submit" class="btn" id="satSubmitBtn">{{ __('ui.sat_submit') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
