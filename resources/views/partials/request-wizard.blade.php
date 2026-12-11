@php($chosenSlug = old('document_slug', $selectedType->slug ?? ''))
@php($initialBirth = old('birthdate', ''))
@php($birthParts = preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $initialBirth, $m) ? [$m[1], (int)$m[2], (int)$m[3]] : [old('birth_year'), old('birth_month'), old('birth_day')])
@php($months = ['January','February','March','April','May','June','July','August','September','October','November','December'])

<div class="card req-card">
    <div class="wizard-top">
        <div class="stepper-labels" id="wizardStepper" aria-hidden="true">
            <span class="st on" data-st="1"><b>1</b> Piliin ang Dokumento</span>
            <span class="st" data-st="2"><b>2</b> Iyong Impormasyon</span>
            <span class="st" data-st="3"><b>3</b> I-review at Isumite</span>
        </div>
        <div class="progress" id="wizardProgress" aria-hidden="true">
            <i class="on"></i><i></i><i></i>
        </div>
        <p class="stepname" id="stepName" aria-live="polite" tabindex="-1">Step 1 of 3: Choose your document</p>
    </div>

    <div id="draftNotice" class="notice" role="status" hidden>
        <span>Kabarangay, ibinalik namin ang huling sagot mo para hindi mo na ulitin.</span>
        <button type="button" id="clearDraftBtn" class="btn alt sm">Start fresh</button>
    </div>

    @if(!empty($securityError))
        <div class="alert alert-err" role="alert"><strong>Please check this first:</strong> {{ $securityError }}</div>
    @endif

    @if($errors->any())
        <div class="alert alert-err" role="alert">
            <strong>Kabarangay, paki-check ang mga naka-highlight na field sa ibaba:</strong>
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

        {{-- STEP 1: CHOOSE DOCUMENT WITH SVG ICONS --}}
        <div class="step" data-step="1">
            <fieldset class="f {{ $errors->has('document_slug') ? 'bad' : '' }}" id="f-doc">
                <legend>Anong dokumento ang kailangan mo?</legend>
                <p class="sub">All documents are free. No file upload needed — bring your valid ID upon pickup at Barangay 138 Hall.</p>
                <div class="opts">
                    @foreach($types as $doc)
                        <label class="opt">
                            <input
                                type="radio"
                                name="document_slug"
                                value="{{ $doc->slug }}"
                                data-template="{{ $doc->template }}"
                                data-name="{{ $doc->name }}"
                                @checked($chosenSlug === $doc->slug)
                            >
                            <span>
                                <span class="opt-top">
                                    <span class="opt-icon">
                                        <img src="{{ asset('images/icons/doc-' . $doc->template . '.svg') }}" alt="" width="22" height="22" decoding="async" aria-hidden="true">
                                    </span>
                                </span>
                                <b>{{ $doc->name }}</b>
                                <small>{{ $doc->description }}</small>
                                <span class="opt-btn" aria-hidden="true">
                                    <span class="opt-btn-idle">Piliin ang dokumentong ito</span>
                                    <span class="opt-btn-picked">&#10003; Napili na</span>
                                </span>
                            </span>
                        </label>
                    @endforeach
                </div>
                <p class="msg" {{ $errors->has('document_slug') ? '' : 'hidden' }}>
                    {{ $errors->first('document_slug') ?: 'Please choose one document.' }}
                </p>
            </fieldset>
            <div class="nav">
                <button class="btn" type="button" data-next>Magpatuloy (Next) &rarr;</button>
            </div>
        </div>

        {{-- STEP 2: YOUR DETAILS WITH STRICT VALIDATIONS --}}
        <div class="step" data-step="2" hidden>
            <div class="form-section-box full-col">
                <div class="form-sec-title">
                    <img src="{{ asset('images/icons/user.svg') }}" alt="" width="20" height="20" aria-hidden="true">
                    <span>Personal Information · Personal na Impormasyon</span>
                </div>

                <fieldset class="f full-col {{ $errors->hasAny(['first_name', 'middle_name', 'last_name', 'suffix']) ? 'bad' : '' }}" id="f-name">
                    <legend>Full name * <small class="field-rule">(Alphabetical letters only)</small></legend>
                    <p class="sub">Gumamit lamang ng mga letra (A–Z). Walang numero o special symbols sa pangalan.</p>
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
                        {{ $errors->first('first_name') ?: $errors->first('middle_name') ?: $errors->first('last_name') ?: 'Alphabetical letters only (no numbers or symbols).' }}
                    </p>
                </fieldset>

                <fieldset class="f full-col {{ $errors->hasAny(['birthdate', 'sex']) ? 'bad' : '' }}" id="f-bday" style="margin-bottom:0">
                    <legend>Birthdate &amp; Sex *</legend>
                    <div class="bday-sex-grid">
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
                        <div class="sex-col">
                            <label for="sex" class="sub" style="font-weight:600">Sex</label>
                            <select id="sex" name="sex" aria-required="true">
                                <option value="">Choose</option>
                                <option value="Male" @selected(old('sex') === 'Male')>Male</option>
                                <option value="Female" @selected(old('sex') === 'Female')>Female</option>
                            </select>
                        </div>
                    </div>
                    <p class="msg" {{ $errors->hasAny(['birthdate', 'sex']) ? '' : 'hidden' }}>
                        {{ $errors->first('birthdate') ?: $errors->first('sex') ?: 'Please choose your birth date and sex.' }}
                    </p>
                </fieldset>
            </div>

            <div class="form-section-box full-col">
                <div class="form-sec-title">
                    <img src="{{ asset('images/icons/pin-map.svg') }}" alt="" width="20" height="20" aria-hidden="true">
                    <span>Address &amp; Contact · Tirahan at Contact</span>
                </div>

                <div class="form-grid-2">
                    <div class="f full-col {{ $errors->has('address') ? 'bad' : '' }}" id="f-addr">
                        <label for="addr">Home address in Barangay 138 *</label>
                        <p class="sub">House number, street, or purok in Barangay 138, Balut, Tondo, Manila.</p>
                        <input id="addr" name="address" value="{{ old('address') }}" autocomplete="street-address" maxlength="255" placeholder="e.g. 123 Ampioco St., Barangay 138" aria-required="true">
                        <p class="msg" {{ $errors->has('address') ? '' : 'hidden' }}>{{ $errors->first('address') ?: 'Please type your complete street address.' }}</p>
                    </div>

                    <div class="f {{ $errors->has('phone') ? 'bad' : '' }}" id="f-phone">
                        <div class="field-label-row">
                            <label for="ph">Mobile number <small class="field-rule">(Numbers only · Max 11)</small></label>
                            <small id="phoneCounter" class="digit-counter">{{ strlen(preg_replace('/\D/', '', (string) old('phone', ''))) }} / 11 digits</small>
                        </div>
                        <p class="sub">11-digit Philippine mobile number starting with <code>09</code>.</p>
                        <input id="ph" name="phone" type="tel" value="{{ old('phone') }}" inputmode="numeric" maxlength="11" pattern="09\d{9}" data-digits-only="11" data-counter-target="phoneCounter" autocomplete="tel" placeholder="09171234567">
                        <p class="msg" {{ $errors->has('phone') ? '' : 'hidden' }}>{{ $errors->first('phone') ?: 'Mobile number must be exactly 11 digits (e.g., 09171234567).' }}</p>
                    </div>

                    <div class="f {{ $errors->has('email') ? 'bad' : '' }}" id="f-email">
                        <div class="field-label-row">
                            <label for="em">Email address <small class="field-rule">(Required if no mobile)</small></label>
                        </div>
                        <p class="sub">Optional if you entered a mobile number.</p>
                        <input id="em" name="email" type="email" value="{{ old('email') }}" autocomplete="email" maxlength="150" placeholder="e.g. juan@email.com">
                        <p class="msg" {{ $errors->has('email') ? '' : 'hidden' }}>{{ $errors->first('email') ?: 'Please enter a valid email address or mobile number.' }}</p>
                    </div>
                </div>
            </div>

            <div class="form-section-box full-col">
                <div class="form-sec-title">
                    <img src="{{ asset('images/icons/file-text.svg') }}" alt="" width="20" height="20" aria-hidden="true">
                    <span>Purpose &amp; Document Details · Layunin ng Request</span>
                </div>

                <div class="f {{ $errors->has('purpose') ? 'bad' : '' }}" id="f-purpose" style="margin-bottom:0">
                    <label for="pur">What is this document for? *</label>
                    <p class="sub">Tap a quick choice or type your purpose.</p>
                    <div class="purpose-chips" role="group" aria-label="Common purposes">
                        @foreach(['Employment requirement', 'Valid ID application', 'School / Scholarship', 'Medical / DSWD assistance', 'Business permit renewal', 'House renovation / repair'] as $preset)
                            <button type="button" class="purpose-chip" data-purpose="{{ $preset }}">{{ $preset }}</button>
                        @endforeach
                    </div>
                    <input id="pur" name="purpose" value="{{ old('purpose') }}" maxlength="200" placeholder="e.g. Employment requirement" aria-required="true">
                    <p class="msg" {{ $errors->has('purpose') ? '' : 'hidden' }}>{{ $errors->first('purpose') ?: 'Please state your purpose.' }}</p>
                </div>

                <div id="extra-jobseeker" class="extra-doc-box" hidden>
                    <div class="f {{ $errors->has('years_of_residency') ? 'bad' : '' }}" id="f-years">
                        <label for="years_of_residency">Years living in Barangay 138 * <small class="field-rule">(Numbers only · 1–120)</small></label>
                        <input type="text" inputmode="numeric" maxlength="3" data-digits-only="3" id="years_of_residency" name="years_of_residency" value="{{ old('years_of_residency', 1) }}">
                        <p class="msg" {{ $errors->has('years_of_residency') ? '' : 'hidden' }}>{{ $errors->first('years_of_residency') ?: 'Enter 1 to 120 years (numbers only).' }}</p>
                    </div>
                    <label class="chk">
                        <input type="checkbox" id="oath_accepted" name="oath_accepted" value="1" @checked(old('oath_accepted'))>
                        <span><b>RA 11261 Oath of Undertaking:</b> I confirm I am a first-time job seeker and will sign the oath at Barangay 138 Hall.</span>
                    </label>
                    <p class="msg" id="oathMsg" {{ $errors->has('oath_accepted') ? '' : 'hidden' }}>{{ $errors->first('oath_accepted') ?: 'Please confirm the Oath of Undertaking.' }}</p>
                </div>

                <div id="extra-business" class="extra-doc-box" hidden>
                    <div class="form-grid-2">
                        <div class="f {{ $errors->has('business_name') ? 'bad' : '' }}" id="f-bizname">
                            <label for="business_name">Business / Trade Name *</label>
                            <input id="business_name" name="business_name" value="{{ old('business_name') }}" maxlength="160">
                            <p class="msg" {{ $errors->has('business_name') ? '' : 'hidden' }}>{{ $errors->first('business_name') ?: 'Enter the business name.' }}</p>
                        </div>
                        <div class="f" id="f-bizowner">
                            <label for="owner_or_entity">Owner / Corporation Name (optional)</label>
                            <input id="owner_or_entity" name="owner_or_entity" value="{{ old('owner_or_entity') }}" maxlength="160" placeholder="Leave blank if same as applicant">
                        </div>
                    </div>
                    <div class="f {{ $errors->has('business_address') ? 'bad' : '' }}" id="f-bizaddr" style="margin-bottom:0">
                        <label for="business_address">Business Address in Barangay 138 *</label>
                        <input id="business_address" name="business_address" value="{{ old('business_address') }}" maxlength="255">
                        <p class="msg" {{ $errors->has('business_address') ? '' : 'hidden' }}>{{ $errors->first('business_address') ?: 'Enter the business address.' }}</p>
                    </div>
                </div>

                <div id="extra-building" class="extra-doc-box" hidden>
                    <div class="f {{ $errors->has('building_description') ? 'bad' : '' }}" id="f-blddesc">
                        <label for="building_description">Project / Building Description *</label>
                        <input id="building_description" name="building_description" value="{{ old('building_description') }}" maxlength="200" placeholder="e.g. Two-storey residential house renovation">
                        <p class="msg" {{ $errors->has('building_description') ? '' : 'hidden' }}>{{ $errors->first('building_description') ?: 'Describe the construction or repair.' }}</p>
                    </div>
                    <div class="f {{ $errors->has('building_location') ? 'bad' : '' }}" id="f-bldloc" style="margin-bottom:0">
                        <label for="building_location">Construction Location in Barangay 138 *</label>
                        <input id="building_location" name="building_location" value="{{ old('building_location') }}" maxlength="255">
                        <p class="msg" {{ $errors->has('building_location') ? '' : 'hidden' }}>{{ $errors->first('building_location') ?: 'Enter the construction address.' }}</p>
                    </div>
                </div>
            </div>

            <div class="nav full-col">
                <button class="btn alt" type="button" data-prev>&larr; Bumalik</button>
                <button class="btn" type="button" data-next>I-review ang Sagot &rarr;</button>
            </div>
        </div>

        {{-- STEP 3: REVIEW & SEND --}}
        <div class="step" data-step="3" hidden>
            <p class="sub"><strong>Suriin muna, Kabarangay:</strong> Siguraduhing tama ang lahat ng detalye bago ipadala.</p>
            <dl id="reviewBox"></dl>

            <div class="alert alert-info" style="display:flex;gap:10px;align-items:flex-start">
                <img src="{{ asset('images/icons/clock.svg') }}" alt="" width="20" height="20" style="flex:none;margin-top:2px" aria-hidden="true">
                <div>
                    <strong>14-Day Request Time Frame:</strong> Valid ang request na ito sa loob ng <strong>14 araw</strong> mula sa pagpapadala at ia-activate pagkatapos ma-validate ng Barangay 138 staff.
                </div>
            </div>

            @include('partials.captcha')

            <label class="chk">
                <input type="checkbox" id="consent" name="consent" value="1" @checked(old('consent'))>
                <span>I confirm these details are true and consent to Barangay 138 using them under the Data Privacy Act of 2012.</span>
            </label>
            <p class="msg" id="consentMsg" {{ $errors->has('consent') ? '' : 'hidden' }}>
                {{ $errors->first('consent') ?: 'Please check this box before submitting.' }}
            </p>

            <div class="nav">
                <button class="btn alt" type="button" data-prev>&larr; Baguhin</button>
                <button class="btn red" type="submit" id="submitBtn">Ipadala ang Request</button>
            </div>
        </div>
    </form>
</div>
