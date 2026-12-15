@extends('layouts.app')

@section('title', 'Walk-In Request · iAppsTondo-MIS')

@section('main')
<div class="admin-head">
    <div class="admin-head-main">
        <div class="page-back-row">
            @include('partials.back-button', ['href' => route('admin.requests'), 'label' => 'Back to Requests'])
        </div>
        <div class="admin-head-title">
            <h1>Encode Walk-In Request</h1>
            <p class="sub">For residents applying in person at Barangay 138, Balut, Tondo, Manila Hall (all documents are free of charge).</p>
        </div>
    </div>
</div>

<div class="admin-card">
    <form method="post" action="{{ route('admin.walkin.store') }}" data-busy-submit data-busy-label="Saving request...">
        @csrf
        @if($errors->any())
            <div class="alert alert-err" role="alert">
                @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
            </div>
        @endif

        <div class="form-sec">
            <div class="form-sec-title">1. Document &amp; Desk Verification</div>
            <div class="form-grid-2">
                <div class="f">
                    <label for="document_type_id">Document type *</label>
                    <select id="document_type_id" name="document_type_id" required>
                        @foreach($types as $t)
                            <option value="{{ $t->id }}" data-tpl="{{ $t->template }}" @selected((string) old('document_type_id') === (string) $t->id)>
                                {{ $t->name }} (Free)
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="f">
                    <label for="proof_type">Proof presented at desk *</label>
                    <select id="proof_type" name="proof_type" required>
                        <option value="Government-issued ID">Government-issued ID</option>
                        <option value="Utility bill">Utility bill</option>
                        <option value="Existing barangay record">Existing barangay record</option>
                        <option value="Other barangay-accepted proof">Other barangay-accepted proof</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="form-sec">
            <div class="form-sec-title">2. Applicant Name &amp; Profile</div>
            <div class="namegrid" style="margin-bottom:18px">
                <div>
                    <label for="wi_fn">First name * <span class="field-rule">(letters only)</span></label>
                    <input id="wi_fn" name="first_name" value="{{ old('first_name') }}" maxlength="50" data-alpha-only="1" required>
                </div>
                <div>
                    <label for="wi_mn">Middle name <span class="field-rule">(letters only)</span></label>
                    <input id="wi_mn" name="middle_name" value="{{ old('middle_name') }}" maxlength="50" data-alpha-only="1">
                </div>
                <div>
                    <label for="wi_ln">Last name * <span class="field-rule">(letters only)</span></label>
                    <input id="wi_ln" name="last_name" value="{{ old('last_name') }}" maxlength="50" data-alpha-only="1" required>
                </div>
                <div>
                    <label for="wi_sx">Suffix</label>
                    <input id="wi_sx" name="suffix" value="{{ old('suffix') }}" maxlength="15" data-alpha-only="1" placeholder="e.g. Jr., III">
                </div>
            </div>

            <div class="form-grid-2">
                <div class="f">
                    <label for="wi_sex">Sex *</label>
                    <select id="wi_sex" name="sex">
                        <option value="">Unspecified</option>
                        <option value="Male" @selected(old('sex') === 'Male')>Male</option>
                        <option value="Female" @selected(old('sex') === 'Female')>Female</option>
                    </select>
                </div>
                <div class="f">
                    <label for="walkinBirthdate">Birthdate <span class="field-rule">(Job Seeker required)</span></label>
                    <input type="date" id="walkinBirthdate" name="birthdate" value="{{ old('birthdate') }}">
                </div>
            </div>
        </div>

        <div class="form-sec">
            <div class="form-sec-title">3. Address, Purpose &amp; Contact</div>
            <div class="f">
                <label for="walkinAddress">Address in Barangay 138</label>
                <input id="walkinAddress" name="address" value="{{ old('address') }}" data-no-leading-special="1" placeholder="House No., Street, Barangay 138, Balut, Tondo, Manila">
            </div>
            <div class="f">
                <label for="walkinPurpose">Purpose</label>
                <input id="walkinPurpose" name="purpose" value="{{ old('purpose') }}" maxlength="200" data-no-leading-special="1" placeholder="e.g. Employment requirement, DSWD assistance">
            </div>

            <div class="form-grid-2">
                <div class="f">
                    <label for="wi_phone">Mobile <span class="field-rule">(11 digits &middot; 09XXXXXXXXX)</span></label>
                    <input id="wi_phone" name="phone" value="{{ old('phone') }}" inputmode="numeric" maxlength="11" data-digits-only="11" placeholder="09171234567">
                </div>
                <div class="f">
                    <label for="wi_email">Email</label>
                    <input id="wi_email" type="email" name="email" value="{{ old('email') }}" data-no-leading-special="1" placeholder="resident@email.com">
                </div>
            </div>
        </div>

        <div id="walkinExtraSection" class="form-sec">
            <div class="form-sec-title">4. Document-Specific Details</div>
            <div id="walkinExtraJob" class="f" style="display:none">
                <label>Years of residency (numbers only, 1–120) *</label>
                <input type="text" inputmode="numeric" maxlength="3" data-digits-only="3" name="years_of_residency" value="{{ old('years_of_residency', 1) }}" style="max-width:240px">
            </div>
            <div id="walkinExtraBiz" class="f" style="display:none">
                <div class="form-grid-2">
                    <div><label>Business name *</label><input name="business_name" value="{{ old('business_name') }}" data-no-leading-special="1"></div>
                    <div><label>Business address *</label><input name="business_address" value="{{ old('business_address') }}" data-no-leading-special="1"></div>
                </div>
            </div>
            <div id="walkinExtraBldg" class="f" style="display:none">
                <div class="form-grid-2">
                    <div><label>Building description *</label><input name="building_description" value="{{ old('building_description') }}" maxlength="200" data-no-leading-special="1"></div>
                    <div><label>Building location *</label><input name="building_location" value="{{ old('building_location') }}" maxlength="255" data-no-leading-special="1"></div>
                </div>
            </div>
            <div id="walkinExtraClosure" class="f" style="display:none">
                <div class="form-grid-2">
                    <div><label>Business name *</label><input name="business_name" value="{{ old('business_name') }}" maxlength="160" data-no-leading-special="1"></div>
                    <div><label>Date business closed *</label><input type="date" name="closure_date" value="{{ old('closure_date') }}" max="{{ date('Y-m-d') }}"></div>
                </div>
                <div class="f" style="margin-bottom:0"><label>Business address *</label><input name="business_address" value="{{ old('business_address') }}" data-no-leading-special="1"></div>
            </div>
        </div>

        <div class="form-actions-bar">
            <a href="{{ route('admin.requests') }}" class="btn alt">Cancel</a>
            <button type="submit" class="btn">Save Walk-In Request</button>
        </div>
    </form>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
  const sel = document.getElementById('document_type_id');
  const sec = document.getElementById('walkinExtraSection');
  const setBox = (id, show) => {
    const el = document.getElementById(id);
    if (!el) return;
    el.style.display = show ? 'block' : 'none';
    el.querySelectorAll('input, select').forEach((inp) => { inp.disabled = !show; });
  };
  const toggle = () => {
    const tpl = sel.options[sel.selectedIndex]?.dataset?.tpl || '';
    const hasExtra = ['jobseeker', 'business', 'building', 'closure'].includes(tpl);
    if (sec) sec.style.display = hasExtra ? 'block' : 'none';
    setBox('walkinExtraJob', tpl === 'jobseeker');
    setBox('walkinExtraBiz', tpl === 'business');
    setBox('walkinExtraBldg', tpl === 'building');
    setBox('walkinExtraClosure', tpl === 'closure');
    const bd = document.getElementById('walkinBirthdate');
    if (bd) bd.required = tpl === 'jobseeker';
  };
  sel.addEventListener('change', toggle);
  toggle();
});
</script>
@endpush
@endsection
