@php($chosenSlug = old('document_slug', $selectedType->slug ?? ''))
@php($initialBirth = old('birthdate', ''))
@php($birthParts = preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $initialBirth, $m) ? [$m[1], (int)$m[2], (int)$m[3]] : [old('birth_year'), old('birth_month'), old('birth_day')])
@php($months = ['January','February','March','April','May','June','July','August','September','October','November','December'])

<div class="card">
    <div class="progress" id="wizardProgress" aria-hidden="true">
        <i class="on"></i><i></i><i></i>
    </div>
    <p class="stepname" id="stepName" aria-live="polite" tabindex="-1">Step 1 of 3: Choose your document</p>

    <div id="draftNotice" class="notice" role="status" hidden>
        <span>We restored your saved answers so you don't have to retype them.</span>
        <button type="button" id="clearDraftBtn" class="btn alt sm">Start fresh</button>
    </div>

    @if(!empty($securityError))
        <div class="alert alert-err" role="alert"><strong>Please check this first:</strong> {{ $securityError }}</div>
    @endif

    @if($errors->any())
        <div class="alert alert-err" role="alert">
            <strong>Please check the highlighted boxes below:</strong>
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

        {{-- STEP 1: CHOOSE DOCUMENT (matches uploaded HTML template verbatim) --}}
        <div class="step" data-step="1">
            <fieldset class="f {{ $errors->has('document_slug') ? 'bad' : '' }}" id="f-doc">
                <legend>Which document do you need?</legend>
                <p class="sub">All documents are free. No file upload needed — bring your valid ID upon pickup.</p>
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
                                <div class="opt-head">
                                    <img class="doc-ic" src="{{ asset('images/icons/doc-' . $doc->template . '.svg') }}" alt="" aria-hidden="true">
                                    <b>{{ $doc->name }}</b>
                                </div>
                                <small>{{ $doc->description }}</small>
                            </span>
                        </label>
                    @endforeach
                </div>
                <p class="msg" {{ $errors->has('document_slug') ? '' : 'hidden' }}>
                    {{ $errors->first('document_slug') ?: 'Please choose one document.' }}
                </p>
            </fieldset>
            <div class="nav">
                <button class="btn" type="button" data-next>Next</button>
            </div>
        </div>

        {{-- STEP 2: YOUR DETAILS --}}
        <div class="step" data-step="2" hidden>
            <fieldset class="f full-col {{ $errors->hasAny(['first_name', 'last_name', 'middle_name']) ? 'bad' : '' }}" id="f-name">
                <legend>Full name *</legend>
                <p class="sub">Type your first name, middle name and last name. Add a suffix if you have one.</p>
                <div class="namegrid">
                    <div>
                        <label for="fn" class="sub" style="font-weight:400">First name</label>
                        <input id="fn" name="first_name" value="{{ old('first_name') }}" autocomplete="given-name" maxlength="60" aria-required="true" class="{{ $errors->has('first_name') ? 'e' : '' }}">
                    </div>
                    <div>
                        <label for="mn" class="sub" style="font-weight:400">Middle name (optional)</label>
                        <input id="mn" name="middle_name" value="{{ old('middle_name') }}" autocomplete="additional-name" maxlength="60">
                    </div>
                    <div>
                        <label for="ln" class="sub" style="font-weight:400">Last name</label>
                        <input id="ln" name="last_name" value="{{ old('last_name') }}" autocomplete="family-name" maxlength="60" aria-required="true" class="{{ $errors->has('last_name') ? 'e' : '' }}">
                    </div>
                    <div>
                        <label for="sx" class="sub" style="font-weight:400">Suffix (optional)</label>
                        <select id="sx" name="suffix" autocomplete="honorific-suffix">
                            <option value="">None</option>
                            @foreach(['Jr.', 'Sr.', 'I', 'II', 'III', 'IV', 'V'] as $sfx)
                                <option value="{{ $sfx }}" @selected(old('suffix') === $sfx)>{{ $sfx }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <p class="msg" {{ $errors->hasAny(['first_name', 'last_name']) ? '' : 'hidden' }}>
                    {{ $errors->first('first_name') ?: $errors->first('last_name') ?: 'Please type your first name and last name.' }}
                </p>
            </fieldset>

            <fieldset class="f full-col {{ $errors->hasAny(['birthdate', 'sex']) ? 'bad' : '' }}" id="f-bday">
                <legend>Birthdate &amp; Sex *</legend>
                <div class="bday-sex-grid">
                    <div>
                        <label for="bm" class="sub" style="font-weight:400">Month</label>
                        <select id="bm" name="birth_month" aria-required="true">
                            <option value="">Choose</option>
                            @foreach($months as $idx => $mName)
                                <option value="{{ $idx + 1 }}" @selected((int)$birthParts[1] === ($idx + 1))>{{ $mName }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="bd" class="sub" style="font-weight:400">Day</label>
                        <select id="bd" name="birth_day" aria-required="true">
                            <option value="">Day</option>
                            @for($d = 1; $d <= 31; $d++)
                                <option value="{{ $d }}" @selected((int)$birthParts[2] === $d)>{{ $d }}</option>
                            @endfor
                        </select>
                    </div>
                    <div>
                        <label for="by" class="sub" style="font-weight:400">Year</label>
                        <select id="by" name="birth_year" aria-required="true">
                            <option value="">Year</option>
                            @for($y = (int)date('Y') - 1; $y >= 1920; $y--)
                                <option value="{{ $y }}" @selected((int)$birthParts[0] === $y)>{{ $y }}</option>
                            @endfor
                        </select>
                    </div>
                    <div class="sex-col">
                        <label for="sex" class="sub" style="font-weight:400">Sex</label>
                        <select id="sex" name="sex" aria-required="true">
                            <option value="">Choose</option>
                            <option value="Male" @selected(old('sex') === 'Male')>Male</option>
                            <option value="Female" @selected(old('sex') === 'Female')>Female</option>
                        </select>
                    </div>
                </div>
                <p class="msg" {{ $errors->hasAny(['birthdate', 'sex']) ? '' : 'hidden' }}>
                    {{ $errors->first('birthdate') ?: $errors->first('sex') ?: 'Please choose your month, day, year of birth and sex.' }}
                </p>
            </fieldset>

            <div class="f full-col {{ $errors->has('address') ? 'bad' : '' }}" id="f-addr">
                <label for="addr">Home address *</label>
                <p class="sub">House number, street, and zone in Barangay 138</p>
                <input id="addr" name="address" value="{{ old('address') }}" autocomplete="street-address" maxlength="255" aria-required="true">
                <p class="msg" {{ $errors->has('address') ? '' : 'hidden' }}>{{ $errors->first('address') ?: 'Please type your home address.' }}</p>
            </div>

            <div class="f {{ $errors->has('phone') ? 'bad' : '' }}" id="f-phone">
                <label for="phone">Mobile number *</label>
                <p class="sub">The barangay may call or text you if needed</p>
                <input id="phone" name="phone" value="{{ old('phone') }}" type="tel" inputmode="tel" autocomplete="tel" maxlength="18" placeholder="0917 123 4567">
                <p class="msg" {{ $errors->has('phone') ? '' : 'hidden' }}>{{ $errors->first('phone') ?: 'Please type your mobile number.' }}</p>
            </div>

            <div class="f {{ $errors->has('email') ? 'bad' : '' }}" id="f-email">
                <label for="email">Email address (optional)</label>
                <p class="sub">Skip this if you don't have one (needed only if no mobile number)</p>
                <input id="email" name="email" value="{{ old('email') }}" type="email" autocomplete="email" maxlength="150" placeholder="name@example.com">
                <p class="msg" {{ $errors->has('email') ? '' : 'hidden' }}>{{ $errors->first('email') ?: 'That email does not look right.' }}</p>
            </div>

            <div class="f full-col {{ $errors->has('purpose') ? 'bad' : '' }}" id="f-purpose">
                <label for="purpose">Purpose of request *</label>
                <p class="sub">Tap a quick choice or type why you need this document</p>
                <div class="purpose-chips" id="purposeChips"></div>
                <input id="purpose" name="purpose" value="{{ old('purpose') }}" maxlength="200" placeholder="e.g. Employment requirement" aria-required="true">
                <p class="msg" {{ $errors->has('purpose') ? '' : 'hidden' }}>{{ $errors->first('purpose') ?: 'Please enter your purpose.' }}</p>
            </div>

            {{-- First Time Job Seeker extra fields --}}
            <div class="extra-doc-box" data-for-template="jobseeker" hidden>
                <div class="f {{ $errors->has('years_of_residency') ? 'bad' : '' }}" id="f-years">
                    <label for="years_of_residency">Years of residency in Barangay 138 *</label>
                    <input id="years_of_residency" name="years_of_residency" type="number" min="1" max="120" inputmode="numeric" value="{{ old('years_of_residency') }}" data-req="1" placeholder="e.g. 5" style="max-width:240px">
                    <p class="msg" {{ $errors->has('years_of_residency') ? '' : 'hidden' }}>{{ $errors->first('years_of_residency') ?: 'Please enter years of residency.' }}</p>
                </div>
                <div class="f {{ $errors->has('oath_accepted') ? 'bad' : '' }}" id="f-oath">
                    <label class="chk">
                        <input type="checkbox" id="oath_accepted" name="oath_accepted" value="1" data-req="1" @checked(old('oath_accepted'))>
                        <span><strong>RA 11261 Oath of Undertaking:</strong> I confirm this is my first time seeking employment, I am not a JobStart beneficiary, and I will sign the Oath at Barangay 138 Hall.</span>
                    </label>
                    <p class="msg" {{ $errors->has('oath_accepted') ? '' : 'hidden' }}>{{ $errors->first('oath_accepted') ?: 'Please confirm the Oath of Undertaking.' }}</p>
                </div>
            </div>

            {{-- Business Permit extra fields --}}
            <div class="extra-doc-box" data-for-template="business" hidden>
                <div class="form-grid-2">
                    <div class="f {{ $errors->has('business_name') ? 'bad' : '' }}" id="f-bname">
                        <label for="business_name">Registered business / store name *</label>
                        <input id="business_name" name="business_name" value="{{ old('business_name') }}" maxlength="160" data-req="1" placeholder="e.g. Santos Sari-Sari Store">
                        <p class="msg" {{ $errors->has('business_name') ? '' : 'hidden' }}>{{ $errors->first('business_name') ?: 'Please type your business name.' }}</p>
                    </div>
                    <div class="f">
                        <label for="owner_or_entity">Owner or corporate name (optional)</label>
                        <input id="owner_or_entity" name="owner_or_entity" value="{{ old('owner_or_entity') }}" maxlength="160" placeholder="Leave blank to use applicant name">
                    </div>
                </div>
                <div class="f {{ $errors->has('business_address') ? 'bad' : '' }}" id="f-baddr">
                    <label for="business_address">Business location in Barangay 138 *</label>
                    <input id="business_address" name="business_address" value="{{ old('business_address') }}" maxlength="255" data-req="1" placeholder="e.g. 175 Pahati St., Barangay 138, Tondo, Manila">
                    <p class="msg" {{ $errors->has('business_address') ? '' : 'hidden' }}>{{ $errors->first('business_address') ?: 'Please type your business address.' }}</p>
                </div>
            </div>

            {{-- Building Permit extra fields --}}
            <div class="extra-doc-box" data-for-template="building" hidden>
                <div class="form-grid-2">
                    <div class="f {{ $errors->has('building_description') ? 'bad' : '' }}" id="f-bdesc">
                        <label for="building_description">Building or project description *</label>
                        <input id="building_description" name="building_description" value="{{ old('building_description') }}" maxlength="200" data-req="1" placeholder="e.g. 2-storey residential house">
                        <p class="msg" {{ $errors->has('building_description') ? '' : 'hidden' }}>{{ $errors->first('building_description') ?: 'Please describe the building project.' }}</p>
                    </div>
                    <div class="f {{ $errors->has('building_location') ? 'bad' : '' }}" id="f-bloc">
                        <label for="building_location">Construction site address in Barangay 138 *</label>
                        <input id="building_location" name="building_location" value="{{ old('building_location') }}" maxlength="255" data-req="1" placeholder="e.g. 184 Nepa St., Balut, Tondo, Manila">
                        <p class="msg" {{ $errors->has('building_location') ? '' : 'hidden' }}>{{ $errors->first('building_location') ?: 'Please type the construction site address.' }}</p>
                    </div>
                </div>
            </div>

            <div class="nav">
                <button class="btn alt" type="button" data-back>Go back</button>
                <button class="btn" type="button" data-next>Next</button>
            </div>
        </div>

        {{-- STEP 3: REVIEW, CAPTCHA & SEND --}}
        <div class="step" data-step="3" hidden>
            <p style="margin-bottom:14px">Please check that everything is correct.</p>
            <dl id="review"></dl>

            @include('partials.captcha')

            <div class="f {{ $errors->has('consent') ? 'bad' : '' }}" id="f-consent">
                <label class="chk">
                    <input type="checkbox" id="consent" name="consent" value="1" @checked(old('consent')) required>
                    <span>I agree that Barangay 138 may use my information to process this document request under the Data Privacy Act of 2012 (RA 10173).</span>
                </label>
                <p class="msg" {{ $errors->has('consent') ? '' : 'hidden' }}>{{ $errors->first('consent') ?: 'Please agree to the Data Privacy Act notice.' }}</p>
            </div>

            <div class="nav">
                <button class="btn alt" type="button" data-back>Go back and fix</button>
                <button class="btn" type="submit">Send my request</button>
            </div>
        </div>
    </form>
</div>
