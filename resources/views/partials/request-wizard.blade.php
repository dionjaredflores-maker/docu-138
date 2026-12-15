@php($chosenSlug = old('document_slug', $selectedType->slug ?? ''))
@php($initialBirth = old('birthdate', ''))
@php($birthParts = preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $initialBirth, $m) ? [$m[1], (int)$m[2], (int)$m[3]] : [old('birth_year'), old('birth_month'), old('birth_day')])
@php($months = app()->getLocale() === 'tl'
    ? ['Enero','Pebrero','Marso','Abril','Mayo','Hunyo','Hulyo','Agosto','Setyembre','Oktubre','Nobyembre','Disyembre']
    : ['January','February','March','April','May','June','July','August','September','October','November','December'])

<div class="card req-card">
    <div class="wizard-top">
        <div class="stepper-labels" id="wizardStepper" aria-hidden="true">
            <span class="st on" data-st="1"><b>1</b> {{ __('ui.stepper_1') }}</span>
            <span class="st" data-st="2"><b>2</b> {{ __('ui.stepper_2') }}</span>
            <span class="st" data-st="3"><b>3</b> {{ __('ui.stepper_3') }}</span>
        </div>
        <div class="progress" id="wizardProgress" aria-hidden="true">
            <i class="on"></i><i></i><i></i>
        </div>
        <p class="stepname" id="stepName" aria-live="polite" tabindex="-1">{{ __('ui.step_label_1') }}</p>
    </div>

    <div id="draftNotice" class="notice" role="status" hidden>
        <span>{{ __('ui.draft_saved') }}</span>
        <button type="button" id="clearDraftBtn" class="btn alt sm">{{ __('ui.draft_clear') }}</button>
    </div>

    @if(!empty($securityError))
        <div class="alert alert-err" role="alert"><strong>{{ __('ui.check_first') }}</strong> {{ $securityError }}</div>
    @endif

    @if($errors->any())
        <div class="alert alert-err" role="alert">
            <strong>{{ __('ui.form_error_heading') }}</strong>
            <ul style="margin:6px 0 0;padding-left:20px">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form
        id="docuRequestForm"
        method="post"
        action="{{ $selectedType ? route('request.store', $selectedType) : route('request.store.unified') }}"
        data-base-action="{{ route('request.store', ['type' => '__SLUG__']) }}"
        data-start-step="{{ $selectedType && !$errors->any() ? 2 : 1 }}"
        data-preselected="{{ $selectedType ? '1' : '0' }}"
        data-has-errors="{{ $errors->any() ? '1' : '0' }}"
        novalidate
    >
        @csrf
        <input type="hidden" name="_form_token" value="{{ $formToken }}">
        <input type="hidden" id="birthdateHidden" name="birthdate" value="{{ $initialBirth }}">

        <div class="hp-field" aria-hidden="true">
            <label for="website_hp">Leave this field blank</label>
            <input type="text" id="website_hp" name="website_hp" tabindex="-1" autocomplete="off">
        </div>

        {{-- STEP 1: CHOOSE DOCUMENT (Mobile-only carousel to eliminate long scrolling) --}}
        <div class="step" data-step="1">
            <fieldset class="f {{ $errors->has('document_slug') ? 'bad' : '' }}" id="f-doc" style="margin-bottom:0">
                <legend style="margin-bottom:14px">{{ __('ui.choose_doc_legend') }}</legend>
                <div class="mobile-carousel mobile-carousel-docs" data-mobile-carousel="docs">
                    <div class="mcar-stage">
                        <span class="mcar-side-arrow mcar-side-prev is-hidden" data-mcar-edge="prev" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
                        </span>
                        <div class="opts mcar-track">
                            @foreach($types as $doc)
                                @php($docDescKey = 'ui.docs.' . $doc->template . '.desc')
                                @php($docDesc = __($docDescKey) !== $docDescKey ? __($docDescKey) : $doc->description)
                                <label class="opt mcar-slide">
                                    <input
                                        type="radio"
                                        name="document_slug"
                                        value="{{ $doc->slug }}"
                                        data-template="{{ $doc->template }}"
                                        data-name="{{ $doc->name }}"
                                        data-icon="{{ asset('images/icons/doc-' . $doc->template . '.svg') }}?v=2"
                                        @checked($chosenSlug === $doc->slug)
                                    >
                                    <span>
                                        <span class="opt-top">
                                            <span class="opt-icon">
                                                <img src="{{ asset('images/icons/doc-' . $doc->template . '.svg') }}?v=2" alt="" width="22" height="22" decoding="async" aria-hidden="true">
                                            </span>
                                        </span>
                                        <b>{{ $doc->name }}</b>
                                        <small>{{ $docDesc }}</small>
                                        <span class="opt-btn" aria-hidden="true">
                                            <span class="opt-btn-idle">{{ __('ui.choose_doc_btn') }}</span>
                                        </span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        <span class="mcar-side-arrow mcar-side-next" data-mcar-edge="next" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 6 15 12 9 18"/></svg>
                        </span>
                    </div>
                    <div class="mcar-dots" data-mcar-dots aria-hidden="true"></div>
                </div>
                <p class="msg" {{ $errors->has('document_slug') ? '' : 'hidden' }}>
                    {{ $errors->first('document_slug') ?: __('ui.choose_doc_err') }}
                </p>
            </fieldset>
        </div>

        {{-- STEP 2: YOUR DETAILS --}}
        <div class="step" data-step="2" hidden>
            <div class="form-sec full-col">
                <div class="form-sec-title">
                    <img src="{{ asset('images/icons/user.svg') }}" alt="" width="18" height="18" aria-hidden="true">
                    <span>{{ __('ui.sec_personal') }}</span>
                </div>

                <fieldset class="f full-col {{ $errors->hasAny(['first_name', 'middle_name', 'last_name', 'suffix']) ? 'bad' : '' }}" id="f-name">
                    <div class="field-label-row">
                        <legend id="nameLegend">{{ __('ui.full_name_legend') }}</legend>
                        <small class="field-rule">{{ __('ui.letters_only_rule') }}</small>
                    </div>
                    <div class="namegrid">
                        <div>
                            <label for="fn" class="sub" style="font-weight:600">{{ __('ui.first_name') }}</label>
                            <input id="fn" name="first_name" value="{{ old('first_name') }}" autocomplete="given-name" maxlength="50" data-alpha-only="1" placeholder="{{ __('ui.first_name_ph') }}" aria-required="true" class="{{ $errors->has('first_name') ? 'e' : '' }}">
                        </div>
                        <div>
                            <label for="mn" class="sub" style="font-weight:600">{{ __('ui.middle_name') }}</label>
                            <input id="mn" name="middle_name" value="{{ old('middle_name') }}" autocomplete="additional-name" maxlength="50" data-alpha-only="1" placeholder="{{ __('ui.middle_name_ph') }}" class="{{ $errors->has('middle_name') ? 'e' : '' }}">
                        </div>
                        <div>
                            <label for="ln" class="sub" style="font-weight:600">{{ __('ui.last_name') }}</label>
                            <input id="ln" name="last_name" value="{{ old('last_name') }}" autocomplete="family-name" maxlength="50" data-alpha-only="1" placeholder="{{ __('ui.last_name_ph') }}" aria-required="true" class="{{ $errors->has('last_name') ? 'e' : '' }}">
                        </div>
                        <div>
                            <label for="sx" class="sub" style="font-weight:600">{{ __('ui.suffix') }}</label>
                            <select id="sx" name="suffix" autocomplete="honorific-suffix">
                                <option value="">{{ __('ui.none') }}</option>
                                @foreach(['Jr.', 'Sr.', 'I', 'II', 'III', 'IV', 'V'] as $sfx)
                                    <option value="{{ $sfx }}" @selected(old('suffix') === $sfx)>{{ $sfx }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <p class="msg" {{ $errors->hasAny(['first_name', 'middle_name', 'last_name']) ? '' : 'hidden' }}>
                        {{ $errors->first('first_name') ?: $errors->first('middle_name') ?: $errors->first('last_name') ?: __('ui.name_err') }}
                    </p>
                </fieldset>

                <fieldset class="f full-col {{ $errors->hasAny(['birthdate', 'sex']) ? 'bad' : '' }}" id="f-bday" style="margin-bottom:0">
                    <legend id="bdayLegend">{{ __('ui.sex_legend') }}</legend>
                    <div class="bday-sex-grid" id="bdaySexGrid">
                        <div class="bday-cols" id="bdayCols" hidden>
                            <div>
                                <label for="bm" class="sub" style="font-weight:600">{{ __('ui.month') }}</label>
                                <select id="bm" name="birth_month" aria-required="true">
                                    <option value="">{{ __('ui.month') }}</option>
                                    @foreach($months as $idx => $monthName)
                                        <option value="{{ $idx + 1 }}" @selected((string)($birthParts[1] ?? '') === (string)($idx + 1))>{{ $monthName }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="bd" class="sub" style="font-weight:600">{{ __('ui.day') }}</label>
                                <select id="bd" name="birth_day" aria-required="true">
                                    <option value="">{{ __('ui.day') }}</option>
                                    @for($day = 1; $day <= 31; $day++)
                                        <option value="{{ $day }}" @selected((string)($birthParts[2] ?? '') === (string)$day)>{{ $day }}</option>
                                    @endfor
                                </select>
                            </div>
                            <div>
                                <label for="by" class="sub" style="font-weight:600">{{ __('ui.year') }}</label>
                                <select id="by" name="birth_year" aria-required="true">
                                    <option value="">{{ __('ui.year') }}</option>
                                    @for($yr = (int) date('Y') - 1; $yr >= 1910; $yr--)
                                        <option value="{{ $yr }}" @selected((string)($birthParts[0] ?? '') === (string)$yr)>{{ $yr }}</option>
                                    @endfor
                                </select>
                            </div>
                        </div>
                        <div class="sex-col" id="sexCol">
                            <label for="sex" class="sub" style="font-weight:600">{{ __('ui.sex') }}</label>
                            <select id="sex" name="sex" aria-required="true">
                                <option value="">{{ __('ui.choose') }}</option>
                                <option value="Male" @selected(old('sex') === 'Male')>{{ __('ui.male') }}</option>
                                <option value="Female" @selected(old('sex') === 'Female')>{{ __('ui.female') }}</option>
                            </select>
                        </div>
                    </div>
                    <p class="msg" {{ $errors->hasAny(['birthdate', 'sex']) ? '' : 'hidden' }}>
                        {{ $errors->first('birthdate') ?: $errors->first('sex') ?: __('ui.bday_sex_err') }}
                    </p>
                </fieldset>
            </div>

            <div class="form-sec full-col">
                <div class="form-sec-title">
                    <img src="{{ asset('images/icons/pin-map.svg') }}" alt="" width="18" height="18" aria-hidden="true">
                    <span>{{ __('ui.sec_address') }}</span>
                </div>

                <div class="form-grid-2">
                    <div class="f full-col {{ $errors->has('address') ? 'bad' : '' }}" id="f-addr">
                        <label for="addr">{{ __('ui.home_address') }}</label>
                        <input id="addr" name="address" value="{{ old('address') }}" autocomplete="street-address" maxlength="255" data-no-leading-special="1" placeholder="{{ __('ui.home_address_ph') }}" aria-required="true">
                        <p class="msg" {{ $errors->has('address') ? '' : 'hidden' }}>{{ $errors->first('address') ?: __('ui.home_address_err') }}</p>
                    </div>

                    <div class="f {{ $errors->has('phone') ? 'bad' : '' }}" id="f-phone">
                        <div class="field-label-row">
                            <label for="ph">{{ __('ui.mobile_number') }}</label>
                            <small id="phoneCounter" class="digit-counter">{{ strlen(preg_replace('/\D/', '', (string) old('phone', ''))) }} / 11 {{ __('ui.digits_label') }}</small>
                        </div>
                        <input id="ph" name="phone" type="tel" value="{{ old('phone') }}" inputmode="numeric" maxlength="11" pattern="09\d{9}" data-digits-only="11" data-counter-target="phoneCounter" autocomplete="tel" placeholder="09171234567">
                        <p class="msg" {{ $errors->has('phone') ? '' : 'hidden' }}>{{ $errors->first('phone') ?: __('ui.mobile_err') }}</p>
                    </div>

                    <div class="f {{ $errors->has('email') ? 'bad' : '' }}" id="f-email">
                        <div class="field-label-row">
                            <label for="em">{{ __('ui.email_address') }}</label>
                            <small class="field-rule">{{ __('ui.email_opt_rule') }}</small>
                        </div>
                        <input id="em" name="email" type="email" value="{{ old('email') }}" autocomplete="email" maxlength="150" data-no-leading-special="1" placeholder="{{ __('ui.email_ph') }}">
                        <p class="msg" {{ $errors->has('email') ? '' : 'hidden' }}>{{ $errors->first('email') ?: __('ui.email_err') }}</p>
                    </div>
                </div>
            </div>

            <div class="form-sec full-col">
                <div class="form-sec-title">
                    <img src="{{ asset('images/icons/file-text.svg') }}" alt="" width="18" height="18" aria-hidden="true">
                    <span id="docSecTitle">{{ __('ui.sec_purpose') }}</span>
                </div>

                <div id="extra-jobseeker" class="extra-doc-box" hidden>
                    <div class="f {{ $errors->has('years_of_residency') ? 'bad' : '' }}" id="f-years">
                        <label for="years_of_residency">{{ __('ui.years_residency') }}</label>
                        <input type="text" inputmode="numeric" maxlength="3" data-digits-only="3" id="years_of_residency" name="years_of_residency" value="{{ old('years_of_residency', 1) }}">
                        <p class="msg" {{ $errors->has('years_of_residency') ? '' : 'hidden' }}>{{ $errors->first('years_of_residency') ?: __('ui.years_residency_err') }}</p>
                    </div>
                    <label class="chk" style="margin-bottom:0">
                        <input type="checkbox" id="oath_accepted" name="oath_accepted" value="1" @checked(old('oath_accepted'))>
                        <span><b>{{ __('ui.oath_title') }}</b> {{ __('ui.oath_text') }}</span>
                    </label>
                    <p class="msg" id="oathMsg" {{ $errors->has('oath_accepted') ? '' : 'hidden' }}>{{ $errors->first('oath_accepted') ?: __('ui.oath_err') }}</p>
                </div>

                <div id="extra-business" class="extra-doc-box" hidden>
                    <div class="form-grid-2">
                        <div class="f {{ $errors->has('business_name') ? 'bad' : '' }}" id="f-bizname">
                            <label for="business_name">{{ __('ui.biz_name') }}</label>
                            <input id="business_name" name="business_name" value="{{ old('business_name') }}" maxlength="160" data-no-leading-special="1">
                            <p class="msg" {{ $errors->has('business_name') ? '' : 'hidden' }}>{{ $errors->first('business_name') ?: __('ui.biz_name_err') }}</p>
                        </div>
                        <div class="f {{ $errors->has('owner_or_entity') ? 'bad' : '' }}" id="f-bizowner">
                            <label for="owner_or_entity">{{ __('ui.biz_owner') }}</label>
                            <input id="owner_or_entity" name="owner_or_entity" value="{{ old('owner_or_entity') }}" maxlength="160" data-no-leading-special="1" placeholder="{{ __('ui.biz_owner_ph') }}">
                            <p class="msg" {{ $errors->has('owner_or_entity') ? '' : 'hidden' }}>{{ $errors->first('owner_or_entity') ?: __('ui.biz_owner_err') }}</p>
                        </div>
                    </div>
                    <div class="f {{ $errors->has('business_address') ? 'bad' : '' }}" id="f-bizaddr" style="margin-bottom:0">
                        <label for="business_address">{{ __('ui.biz_address') }}</label>
                        <input id="business_address" name="business_address" value="{{ old('business_address') }}" maxlength="255" data-no-leading-special="1">
                        <p class="msg" {{ $errors->has('business_address') ? '' : 'hidden' }}>{{ $errors->first('business_address') ?: __('ui.biz_address_err') }}</p>
                    </div>
                </div>

                <div id="extra-building" class="extra-doc-box" hidden>
                    <div class="f {{ $errors->has('building_description') ? 'bad' : '' }}" id="f-blddesc">
                        <label for="building_description">{{ __('ui.bldg_desc') }}</label>
                        <input id="building_description" name="building_description" value="{{ old('building_description') }}" maxlength="200" data-no-leading-special="1" placeholder="{{ __('ui.bldg_desc_ph') }}">
                        <p class="msg" {{ $errors->has('building_description') ? '' : 'hidden' }}>{{ $errors->first('building_description') ?: __('ui.bldg_desc_err') }}</p>
                    </div>
                    <div class="f {{ $errors->has('building_location') ? 'bad' : '' }}" id="f-bldloc" style="margin-bottom:0">
                        <label for="building_location">{{ __('ui.bldg_loc') }}</label>
                        <input id="building_location" name="building_location" value="{{ old('building_location') }}" maxlength="255" data-no-leading-special="1">
                        <p class="msg" {{ $errors->has('building_location') ? '' : 'hidden' }}>{{ $errors->first('building_location') ?: __('ui.bldg_loc_err') }}</p>
                    </div>
                </div>

                <div id="extra-closure" class="extra-doc-box" hidden>
                    <div class="form-grid-2">
                        <div class="f {{ $errors->has('business_name') ? 'bad' : '' }}" id="f-clsbiz">
                            <label for="closure_business_name">{{ __('ui.biz_name') }}</label>
                            <input id="closure_business_name" name="business_name" value="{{ old('business_name') }}" maxlength="160" data-no-leading-special="1" placeholder="e.g. J&E Enterprises">
                            <p class="msg" {{ $errors->has('business_name') ? '' : 'hidden' }}>{{ $errors->first('business_name') ?: __('ui.biz_name_err') }}</p>
                        </div>
                        <div class="f {{ $errors->has('closure_date') ? 'bad' : '' }}" id="f-clsdate">
                            <label for="closure_date">{{ __('ui.closure_date') }}</label>
                            <input type="date" id="closure_date" name="closure_date" value="{{ old('closure_date') }}" max="{{ date('Y-m-d') }}">
                            <p class="msg" {{ $errors->has('closure_date') ? '' : 'hidden' }}>{{ $errors->first('closure_date') ?: __('ui.closure_date_err') }}</p>
                        </div>
                    </div>
                    <div class="f {{ $errors->has('business_address') ? 'bad' : '' }}" id="f-clsaddr" style="margin-bottom:0">
                        <label for="closure_business_address">{{ __('ui.biz_address') }}</label>
                        <input id="closure_business_address" name="business_address" value="{{ old('business_address') }}" maxlength="255" data-no-leading-special="1" placeholder="128-130 Nepa St., Balut, Tondo, Manila">
                        <p class="msg" {{ $errors->has('business_address') ? '' : 'hidden' }}>{{ $errors->first('business_address') ?: __('ui.biz_address_err') }}</p>
                    </div>
                </div>

                <div class="f {{ $errors->has('purpose') ? 'bad' : '' }}" id="f-purpose" style="margin-bottom:0">
                    <label for="pur">{{ __('ui.purpose_label') }}</label>
                    <div class="purpose-chips" role="group" aria-label="{{ __('ui.sec_purpose') }}">
                        @foreach(__('ui.purpose_presets') as $preset)
                            <button type="button" class="purpose-chip" data-purpose="{{ $preset['label'] }}" data-for="{{ $preset['for'] }}">{{ $preset['label'] }}</button>
                        @endforeach
                    </div>
                    <input id="pur" name="purpose" value="{{ old('purpose') }}" maxlength="200" data-no-leading-special="1" placeholder="{{ __('ui.purpose_ph') }}" aria-required="true">
                    <p class="msg" {{ $errors->has('purpose') ? '' : 'hidden' }}>{{ $errors->first('purpose') ?: __('ui.purpose_err') }}</p>
                </div>
            </div>

            <div class="nav full-col" style="margin-top:24px">
                <button class="btn alt" type="button" data-prev>{{ __('ui.btn_back') }}</button>
                <button class="btn" type="button" data-next>{{ __('ui.btn_review') }}</button>
            </div>
        </div>

        {{-- STEP 3: REVIEW & SEND --}}
        <div class="step" data-step="3" hidden>
            <p class="sub"><strong>{{ __('ui.review_intro') }}</strong></p>
            <dl id="reviewBox"></dl>

            <p class="sub" style="margin-bottom:16px">
                {{ __('ui.validity_note_prefix') }}<strong>{{ __('ui.validity_note_bold') }}</strong>{{ __('ui.validity_note_suffix') }}
            </p>

            @include('partials.captcha')

            <label class="chk">
                <input type="checkbox" id="consent" name="consent" value="1" @checked(old('consent'))>
                <span>{{ __('ui.consent_text') }}</span>
            </label>
            <p class="msg" id="consentMsg" {{ $errors->has('consent') ? '' : 'hidden' }}>
                {{ $errors->first('consent') ?: __('ui.consent_err') }}
            </p>

            <div class="nav">
                <button class="btn alt" type="button" data-prev>{{ __('ui.btn_edit') }}</button>
                <button class="btn red" type="submit" id="submitBtn">{{ __('ui.btn_submit') }}</button>
            </div>
        </div>
    </form>
</div>

<div id="docConfirmModal" class="doc-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="docConfirmTitle" hidden>
    <div class="doc-modal">
        <div class="doc-modal-icon">
            <img id="docConfirmIcon" src="{{ asset('images/icons/doc-clearance.svg') }}" alt="" width="28" height="28" aria-hidden="true">
        </div>
        <h3 id="docConfirmTitle">{{ __('ui.confirm_title') }}</h3>
        <p class="sub" style="margin:8px 0 0">{{ __('ui.confirm_body_prefix') }}<strong id="docConfirmName"></strong>?</p>
        <div class="doc-modal-actions">
            <button type="button" class="btn alt" id="docConfirmNo">{{ __('ui.confirm_no') }}</button>
            <button type="button" class="btn" id="docConfirmYes">{{ __('ui.confirm_yes') }}</button>
        </div>
    </div>
</div>
