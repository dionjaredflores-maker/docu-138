@php($chosenSlug = old('document_slug', $selectedType->slug ?? ''))
@php($initialBirth = old('birthdate', ''))
@php($birthParts = preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $initialBirth, $m) ? [$m[1], (int)$m[2], (int)$m[3]] : [old('birth_year'), old('birth_month'), old('birth_day')])
@php($months = ['January','February','March','April','May','June','July','August','September','October','November','December'])

<div class="card req-card">
    <div class="wizard-top">
        <div class="stepper-labels" id="wizardStepper" aria-hidden="true">
            <span class="st on" data-st="1"><b>1</b> Piliin</span>
            <span class="st" data-st="2"><b>2</b> Details</span>
            <span class="st" data-st="3"><b>3</b> Submit</span>
        </div>
        <div class="progress" id="wizardProgress" aria-hidden="true">
            <i class="on"></i><i></i><i></i>
        </div>
        <p class="stepname" id="stepName" aria-live="polite" tabindex="-1">Step 1 of 3: Piliin ang document</p>
    </div>

    <div id="draftNotice" class="notice" role="status" hidden>
        <span>Na-save namin ang huli mong sagot para di mo na ulitin.</span>
        <button type="button" id="clearDraftBtn" class="btn alt sm">Ulitin mula umpisa</button>
    </div>

    @if(!empty($securityError))
        <div class="alert alert-err" role="alert"><strong>Paki-check:</strong> {{ $securityError }}</div>
    @endif

    @if($errors->any())
        <div class="alert alert-err" role="alert">
            <strong>Paki-check ang mga naka-highlight na field sa ibaba:</strong>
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

        {{-- STEP 1: CHOOSE DOCUMENT --}}
        <div class="step" data-step="1">
            <fieldset class="f {{ $errors->has('document_slug') ? 'bad' : '' }}" id="f-doc" style="margin-bottom:0">
                <legend style="margin-bottom:14px">Pumili ng document para magsimula</legend>
                <div class="opts">
                    @foreach($types as $doc)
                        <label class="opt">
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
                                <small>{{ $doc->description }}</small>
                                <span class="opt-btn" aria-hidden="true">
                                    <span class="opt-btn-idle">Piliin ang dokumentong ito</span>
                                </span>
                            </span>
                        </label>
                    @endforeach
                </div>
                <p class="msg" {{ $errors->has('document_slug') ? '' : 'hidden' }}>
                    {{ $errors->first('document_slug') ?: 'Pumili muna ng isang document.' }}
                </p>
            </fieldset>
        </div>

        {{-- STEP 2: YOUR DETAILS --}}
        <div class="step" data-step="2" hidden>
            <div class="form-sec full-col">
                <div class="form-sec-title">
                    <img src="{{ asset('images/icons/user.svg') }}" alt="" width="18" height="18" aria-hidden="true">
                    <span>Personal Details</span>
                </div>

                <fieldset class="f full-col {{ $errors->hasAny(['first_name', 'middle_name', 'last_name', 'suffix']) ? 'bad' : '' }}" id="f-name">
                    <div class="field-label-row">
                        <legend id="nameLegend">Full name *</legend>
                        <small class="field-rule">Letters only · starts with a letter</small>
                    </div>
                    <div class="namegrid">
                        <div>
                            <label for="fn" class="sub" style="font-weight:600">First name *</label>
                            <input id="fn" name="first_name" value="{{ old('first_name') }}" autocomplete="given-name" maxlength="50" data-alpha-only="1" placeholder="e.g. Juan" aria-required="true" class="{{ $errors->has('first_name') ? 'e' : '' }}">
                        </div>
                        <div>
                            <label for="mn" class="sub" style="font-weight:600">Middle name (optional)</label>
                            <input id="mn" name="middle_name" value="{{ old('middle_name') }}" autocomplete="additional-name" maxlength="50" data-alpha-only="1" placeholder="e.g. Santos" class="{{ $errors->has('middle_name') ? 'e' : '' }}">
                        </div>
                        <div>
                            <label for="ln" class="sub" style="font-weight:600">Last name *</label>
                            <input id="ln" name="last_name" value="{{ old('last_name') }}" autocomplete="family-name" maxlength="50" data-alpha-only="1" placeholder="e.g. Dela Cruz" aria-required="true" class="{{ $errors->has('last_name') ? 'e' : '' }}">
                        </div>
                        <div>
                            <label for="sx" class="sub" style="font-weight:600">Suffix (optional)</label>
                            <select id="sx" name="suffix" autocomplete="honorific-suffix">
                                <option value="">None</option>
                                @foreach(['Jr.', 'Sr.', 'I', 'II', 'III', 'IV', 'V'] as $sfx)
                                    <option value="{{ $sfx }}" @selected(old('suffix') === $sfx)>{{ $sfx }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <p class="msg" {{ $errors->hasAny(['first_name', 'middle_name', 'last_name']) ? '' : 'hidden' }}>
                        {{ $errors->first('first_name') ?: $errors->first('middle_name') ?: $errors->first('last_name') ?: 'Dapat letter ang simula ng pangalan at walang special character sa unahan.' }}
                    </p>
                </fieldset>

                <fieldset class="f full-col {{ $errors->hasAny(['birthdate', 'sex']) ? 'bad' : '' }}" id="f-bday" style="margin-bottom:0">
                    <legend id="bdayLegend">Sex *</legend>
                    <div class="bday-sex-grid" id="bdaySexGrid">
                        <div class="bday-cols" id="bdayCols" hidden>
                            <div>
                                <label for="bm" class="sub" style="font-weight:600">Month</label>
                                <select id="bm" name="birth_month" aria-required="true">
                                    <option value="">Month</option>
                                    @foreach($months as $idx => $monthName)
                                        <option value="{{ $idx + 1 }}" @selected((string)($birthParts[1] ?? '') === (string)($idx + 1))>{{ $monthName }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="bd" class="sub" style="font-weight:600">Day</label>
                                <select id="bd" name="birth_day" aria-required="true">
                                    <option value="">Day</option>
                                    @for($day = 1; $day <= 31; $day++)
                                        <option value="{{ $day }}" @selected((string)($birthParts[2] ?? '') === (string)$day)>{{ $day }}</option>
                                    @endfor
                                </select>
                            </div>
                            <div>
                                <label for="by" class="sub" style="font-weight:600">Year</label>
                                <select id="by" name="birth_year" aria-required="true">
                                    <option value="">Year</option>
                                    @for($yr = (int) date('Y') - 1; $yr >= 1910; $yr--)
                                        <option value="{{ $yr }}" @selected((string)($birthParts[0] ?? '') === (string)$yr)>{{ $yr }}</option>
                                    @endfor
                                </select>
                            </div>
                        </div>
                        <div class="sex-col" id="sexCol">
                            <label for="sex" class="sub" style="font-weight:600">Sex</label>
                            <select id="sex" name="sex" aria-required="true">
                                <option value="">Piliin</option>
                                <option value="Male" @selected(old('sex') === 'Male')>Male</option>
                                <option value="Female" @selected(old('sex') === 'Female')>Female</option>
                            </select>
                        </div>
                    </div>
                    <p class="msg" {{ $errors->hasAny(['birthdate', 'sex']) ? '' : 'hidden' }}>
                        {{ $errors->first('birthdate') ?: $errors->first('sex') ?: 'Piliin ang hinihinging detalye.' }}
                    </p>
                </fieldset>
            </div>

            <div class="form-sec full-col">
                <div class="form-sec-title">
                    <img src="{{ asset('images/icons/pin-map.svg') }}" alt="" width="18" height="18" aria-hidden="true">
                    <span>Address &amp; Contact</span>
                </div>

                <div class="form-grid-2">
                    <div class="f full-col {{ $errors->has('address') ? 'bad' : '' }}" id="f-addr">
                        <label for="addr">Home address sa Barangay 138 *</label>
                        <input id="addr" name="address" value="{{ old('address') }}" autocomplete="street-address" maxlength="255" data-no-leading-special="1" placeholder="e.g. 123 Ampioco St., Barangay 138, Balut, Tondo" aria-required="true">
                        <p class="msg" {{ $errors->has('address') ? '' : 'hidden' }}>{{ $errors->first('address') ?: 'Ilagay ang kumpletong address sa Barangay 138.' }}</p>
                    </div>

                    <div class="f {{ $errors->has('phone') ? 'bad' : '' }}" id="f-phone">
                        <div class="field-label-row">
                            <label for="ph">Mobile number</label>
                            <small id="phoneCounter" class="digit-counter">{{ strlen(preg_replace('/\D/', '', (string) old('phone', ''))) }} / 11 digits</small>
                        </div>
                        <input id="ph" name="phone" type="tel" value="{{ old('phone') }}" inputmode="numeric" maxlength="11" pattern="09\d{9}" data-digits-only="11" data-counter-target="phoneCounter" autocomplete="tel" placeholder="09171234567">
                        <p class="msg" {{ $errors->has('phone') ? '' : 'hidden' }}>{{ $errors->first('phone') ?: 'Dapat 11 digits ang mobile number starting with 09.' }}</p>
                    </div>

                    <div class="f {{ $errors->has('email') ? 'bad' : '' }}" id="f-email">
                        <div class="field-label-row">
                            <label for="em">Email address</label>
                            <small class="field-rule">Optional kung may mobile</small>
                        </div>
                        <input id="em" name="email" type="email" value="{{ old('email') }}" autocomplete="email" maxlength="150" data-no-leading-special="1" placeholder="e.g. juan@email.com">
                        <p class="msg" {{ $errors->has('email') ? '' : 'hidden' }}>{{ $errors->first('email') ?: 'Maglagay ng valid email address o mobile number.' }}</p>
                    </div>
                </div>
            </div>

            <div class="form-sec full-col">
                <div class="form-sec-title">
                    <img src="{{ asset('images/icons/file-text.svg') }}" alt="" width="18" height="18" aria-hidden="true">
                    <span id="docSecTitle">Purpose ng Request</span>
                </div>

                <div id="extra-jobseeker" class="extra-doc-box" hidden>
                    <div class="f {{ $errors->has('years_of_residency') ? 'bad' : '' }}" id="f-years">
                        <label for="years_of_residency">Ilang taon ka nang nakatira sa Barangay 138? *</label>
                        <input type="text" inputmode="numeric" maxlength="3" data-digits-only="3" id="years_of_residency" name="years_of_residency" value="{{ old('years_of_residency', 1) }}">
                        <p class="msg" {{ $errors->has('years_of_residency') ? '' : 'hidden' }}>{{ $errors->first('years_of_residency') ?: 'Ilagay ang 1 to 120 years (numbers only).' }}</p>
                    </div>
                    <label class="chk" style="margin-bottom:0">
                        <input type="checkbox" id="oath_accepted" name="oath_accepted" value="1" @checked(old('oath_accepted'))>
                        <span><b>RA 11261 Oath of Undertaking:</b> Kumpirmado kong first-time job seeker ako at pipirma ako sa oath sa Barangay 138 Hall.</span>
                    </label>
                    <p class="msg" id="oathMsg" {{ $errors->has('oath_accepted') ? '' : 'hidden' }}>{{ $errors->first('oath_accepted') ?: 'Paki-check ang Oath of Undertaking.' }}</p>
                </div>

                <div id="extra-business" class="extra-doc-box" hidden>
                    <div class="form-grid-2">
                        <div class="f {{ $errors->has('business_name') ? 'bad' : '' }}" id="f-bizname">
                            <label for="business_name">Business / Trade Name *</label>
                            <input id="business_name" name="business_name" value="{{ old('business_name') }}" maxlength="160" data-no-leading-special="1">
                            <p class="msg" {{ $errors->has('business_name') ? '' : 'hidden' }}>{{ $errors->first('business_name') ?: 'Ilagay ang pangalan ng negosyo.' }}</p>
                        </div>
                        <div class="f {{ $errors->has('owner_or_entity') ? 'bad' : '' }}" id="f-bizowner">
                            <label for="owner_or_entity">Owner / Corporation (optional)</label>
                            <input id="owner_or_entity" name="owner_or_entity" value="{{ old('owner_or_entity') }}" maxlength="160" data-no-leading-special="1" placeholder="Iwanang blank kung ikaw mismo ang owner">
                            <p class="msg" {{ $errors->has('owner_or_entity') ? '' : 'hidden' }}>{{ $errors->first('owner_or_entity') ?: 'Hindi pwedeng magsimula sa special character.' }}</p>
                        </div>
                    </div>
                    <div class="f {{ $errors->has('business_address') ? 'bad' : '' }}" id="f-bizaddr" style="margin-bottom:0">
                        <label for="business_address">Business Address sa Barangay 138 *</label>
                        <input id="business_address" name="business_address" value="{{ old('business_address') }}" maxlength="255" data-no-leading-special="1">
                        <p class="msg" {{ $errors->has('business_address') ? '' : 'hidden' }}>{{ $errors->first('business_address') ?: 'Ilagay ang address ng negosyo.' }}</p>
                    </div>
                </div>

                <div id="extra-building" class="extra-doc-box" hidden>
                    <div class="f {{ $errors->has('building_description') ? 'bad' : '' }}" id="f-blddesc">
                        <label for="building_description">Project / Building Description *</label>
                        <input id="building_description" name="building_description" value="{{ old('building_description') }}" maxlength="200" placeholder="e.g. Two-storey residential house renovation">
                        <p class="msg" {{ $errors->has('building_description') ? '' : 'hidden' }}>{{ $errors->first('building_description') ?: 'I-describe ang ipapagawa o ire-renovate.' }}</p>
                    </div>
                    <div class="f {{ $errors->has('building_location') ? 'bad' : '' }}" id="f-bldloc" style="margin-bottom:0">
                        <label for="building_location">Construction Location sa Barangay 138 *</label>
                        <input id="building_location" name="building_location" value="{{ old('building_location') }}" maxlength="255" data-no-leading-special="1">
                        <p class="msg" {{ $errors->has('building_location') ? '' : 'hidden' }}>{{ $errors->first('building_location') ?: 'Ilagay ang location ng construction.' }}</p>
                    </div>
                </div>

                <div id="extra-closure" class="extra-doc-box" hidden>
                    <div class="form-grid-2">
                        <div class="f {{ $errors->has('business_name') ? 'bad' : '' }}" id="f-clsbiz">
                            <label for="closure_business_name">Business Name *</label>
                            <input id="closure_business_name" name="business_name" value="{{ old('business_name') }}" maxlength="160" data-no-leading-special="1" placeholder="e.g. J&E Enterprises">
                            <p class="msg" {{ $errors->has('business_name') ? '' : 'hidden' }}>{{ $errors->first('business_name') ?: 'Ilagay ang pangalan ng negosyo.' }}</p>
                        </div>
                        <div class="f {{ $errors->has('closure_date') ? 'bad' : '' }}" id="f-clsdate">
                            <label for="closure_date">Date Business Closed *</label>
                            <input type="date" id="closure_date" name="closure_date" value="{{ old('closure_date') }}">
                            <p class="msg" {{ $errors->has('closure_date') ? '' : 'hidden' }}>{{ $errors->first('closure_date') ?: 'Piliin kung kailan nagsara ang negosyo.' }}</p>
                        </div>
                    </div>
                    <div class="f {{ $errors->has('business_address') ? 'bad' : '' }}" id="f-clsaddr" style="margin-bottom:0">
                        <label for="closure_business_address">Business Address sa Barangay 138 *</label>
                        <input id="closure_business_address" name="business_address" value="{{ old('business_address') }}" maxlength="255" data-no-leading-special="1" placeholder="e.g. 128-130 Nepa St., Balut, Tondo, Manila">
                        <p class="msg" {{ $errors->has('business_address') ? '' : 'hidden' }}>{{ $errors->first('business_address') ?: 'Ilagay ang address ng negosyo.' }}</p>
                    </div>
                </div>

                <div class="f {{ $errors->has('purpose') ? 'bad' : '' }}" id="f-purpose" style="margin-bottom:0">
                    <label for="pur">Para saan ang document na ito? *</label>
                    <div class="purpose-chips" role="group" aria-label="Common purposes">
                        @php($purposePresets = [
                            ['label' => 'Employment requirement', 'for' => 'clearance,certificate'],
                            ['label' => 'Valid ID application', 'for' => 'clearance,certificate'],
                            ['label' => 'School / Scholarship', 'for' => 'indigency,certificate'],
                            ['label' => 'DSWD Medical / Financial Assistance', 'for' => 'indigency'],
                            ['label' => 'Secure Zoning & Building Permit', 'for' => 'building'],
                            ['label' => 'House renovation / repair', 'for' => 'building'],
                            ['label' => 'Any legal purposes it may serve', 'for' => 'closure,clearance,certificate'],
                            ['label' => 'BIR / DTI Business Closure', 'for' => 'closure'],
                        ])
                        @foreach($purposePresets as $preset)
                            <button type="button" class="purpose-chip" data-purpose="{{ $preset['label'] }}" data-for="{{ $preset['for'] }}">{{ $preset['label'] }}</button>
                        @endforeach
                    </div>
                    <input id="pur" name="purpose" value="{{ old('purpose') }}" maxlength="200" placeholder="I-type o pumili ng purpose sa itaas" aria-required="true">
                    <p class="msg" {{ $errors->has('purpose') ? '' : 'hidden' }}>{{ $errors->first('purpose') ?: 'Ilagay kung para saan gagamitin ang document.' }}</p>
                </div>
            </div>

            <div class="nav full-col" style="margin-top:24px">
                <button class="btn alt" type="button" data-prev>Bumalik</button>
                <button class="btn" type="button" data-next>I-review ang Details</button>
            </div>
        </div>

        {{-- STEP 3: REVIEW & SEND --}}
        <div class="step" data-step="3" hidden>
            <p class="sub"><strong>Double-check muna lahat ng details bago i-submit.</strong></p>
            <dl id="reviewBox"></dl>

            <p class="sub" style="margin-bottom:16px">Valid ito for <strong>14 days</strong> mula sa submission kapag na-validate na ng Barangay 138.</p>

            @include('partials.captcha')

            <label class="chk">
                <input type="checkbox" id="consent" name="consent" value="1" @checked(old('consent'))>
                <span>Kumpirmado kong tama ang lahat ng details at pumapayag ako sa Data Privacy Act of 2012.</span>
            </label>
            <p class="msg" id="consentMsg" {{ $errors->has('consent') ? '' : 'hidden' }}>
                {{ $errors->first('consent') ?: 'Paki-check muna ito bago mag-submit.' }}
            </p>

            <div class="nav">
                <button class="btn alt" type="button" data-prev>I-edit</button>
                <button class="btn red" type="submit" id="submitBtn">I-submit ang Request</button>
            </div>
        </div>
    </form>
</div>

<div id="docConfirmModal" class="doc-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="docConfirmTitle" hidden>
    <div class="doc-modal">
        <div class="doc-modal-icon">
            <img id="docConfirmIcon" src="{{ asset('images/icons/doc-clearance.svg') }}" alt="" width="28" height="28" aria-hidden="true">
        </div>
        <h3 id="docConfirmTitle">Sure ka na ba sa napili mo?</h3>
        <p class="sub" style="margin:8px 0 0">Ituloy ba natin ang request mo para sa <strong id="docConfirmName"></strong>?</p>
        <div class="doc-modal-actions">
            <button type="button" class="btn alt" id="docConfirmNo">Hindi, palitan</button>
            <button type="button" class="btn" id="docConfirmYes">Oo, ituloy na</button>
        </div>
    </div>
</div>
