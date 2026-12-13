@extends('layouts.app')

@section('title', 'Walk-In Request · DOCU-138')

@section('main')
<div class="adm-page-head">
    <div class="adm-head-left">
        @include('partials.back-button', ['href' => route('admin.requests'), 'label' => 'Back to Requests'])
        <div>
            <h1 class="adm-title">Encode Walk-In Request</h1>
            <p class="adm-sub">For residents applying in person at Barangay 138 Hall (all documents are free of charge).</p>
        </div>
    </div>
</div>

<div class="adm-card">
    <form method="post" action="{{ route('admin.walkin.store') }}">
        @csrf
        @if($errors->any())
            <div class="alert alert-err">
                @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
            </div>
        @endif

        <div class="adm-form-section">
            <h2 class="adm-form-sec-title">1. Document &amp; Desk Proof</h2>
            <div class="adm-form-grid-2">
                <div class="adm-field">
                    <label for="document_type_id">Document type *</label>
                    <select id="document_type_id" name="document_type_id" required>
                        @foreach($types as $t)
                            <option value="{{ $t->id }}" data-tpl="{{ $t->template }}" @selected((string) old('document_type_id') === (string) $t->id)>
                                {{ $t->name }} (Free)
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="adm-field">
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

        <div class="adm-form-section">
            <h2 class="adm-form-sec-title">2. Applicant Identity</h2>
            <div class="adm-form-grid-4" style="margin-bottom:14px">
                <div class="adm-field">
                    <label for="walkin_first_name">First name * (letters only)</label>
                    <input id="walkin_first_name" name="first_name" value="{{ old('first_name') }}" maxlength="50" data-alpha-only="1" required>
                </div>
                <div class="adm-field">
                    <label for="walkin_middle_name">Middle name (letters only)</label>
                    <input id="walkin_middle_name" name="middle_name" value="{{ old('middle_name') }}" maxlength="50" data-alpha-only="1">
                </div>
                <div class="adm-field">
                    <label for="walkin_last_name">Last name * (letters only)</label>
                    <input id="walkin_last_name" name="last_name" value="{{ old('last_name') }}" maxlength="50" data-alpha-only="1" required>
                </div>
                <div class="adm-field">
                    <label for="walkin_suffix">Suffix</label>
                    <input id="walkin_suffix" name="suffix" value="{{ old('suffix') }}" maxlength="15" data-alpha-only="1">
                </div>
            </div>

            <div class="adm-form-grid-2">
                <div class="adm-field">
                    <label for="walkin_sex">Sex</label>
                    <select id="walkin_sex" name="sex">
                        <option value="">Unspecified</option>
                        <option value="Male" @selected(old('sex') === 'Male')>Male</option>
                        <option value="Female" @selected(old('sex') === 'Female')>Female</option>
                    </select>
                </div>
                <div class="adm-field">
                    <label for="walkinBirthdate">Birthdate (required for First Time Job Seeker)</label>
                    <input type="date" id="walkinBirthdate" name="birthdate" value="{{ old('birthdate') }}">
                </div>
            </div>
        </div>

        <div class="adm-form-section">
            <h2 class="adm-form-sec-title">3. Address, Contact &amp; Purpose</h2>
            <div class="f">
                <label for="walkinAddress">Address in Barangay 138</label>
                <input id="walkinAddress" name="address" value="{{ old('address') }}" data-no-leading-special="1">
            </div>
            <div class="f">
                <label for="walkinPurpose">Purpose</label>
                <input id="walkinPurpose" name="purpose" value="{{ old('purpose') }}">
            </div>
            <div class="adm-form-grid-2">
                <div class="adm-field">
                    <label for="walkin_phone">Mobile (11 digits · 09XXXXXXXXX)</label>
                    <input id="walkin_phone" name="phone" value="{{ old('phone') }}" inputmode="numeric" maxlength="11" data-digits-only="11" placeholder="09171234567">
                </div>
                <div class="adm-field">
                    <label for="walkin_email">Email</label>
                    <input id="walkin_email" type="email" name="email" value="{{ old('email') }}" data-no-leading-special="1">
                </div>
            </div>
        </div>

        <div id="walkinExtraJob" class="adm-form-section" style="display:none">
            <h2 class="adm-form-sec-title">4. First Time Job Seeker Details</h2>
            <div class="adm-field" style="max-width:260px">
                <label for="walkin_years_res">Years of residency (1–120) *</label>
                <input id="walkin_years_res" type="text" inputmode="numeric" maxlength="3" data-digits-only="3" name="years_of_residency" value="{{ old('years_of_residency', 1) }}">
            </div>
        </div>

        <div id="walkinExtraBiz" class="adm-form-section" style="display:none">
            <h2 class="adm-form-sec-title">4. Business Details</h2>
            <div class="adm-form-grid-2">
                <div class="adm-field"><label>Business name *</label><input name="business_name" value="{{ old('business_name') }}" data-no-leading-special="1"></div>
                <div class="adm-field"><label>Business address *</label><input name="business_address" value="{{ old('business_address') }}" data-no-leading-special="1"></div>
            </div>
        </div>

        <div id="walkinExtraBldg" class="adm-form-section" style="display:none">
            <h2 class="adm-form-sec-title">4. Building Project Details</h2>
            <div class="adm-form-grid-2">
                <div class="adm-field"><label>Building description *</label><input name="building_description" value="{{ old('building_description') }}"></div>
                <div class="adm-field"><label>Building location *</label><input name="building_location" value="{{ old('building_location') }}" data-no-leading-special="1"></div>
            </div>
        </div>

        <div id="walkinExtraClosure" class="adm-form-section" style="display:none">
            <h2 class="adm-form-sec-title">4. Business Closure Details</h2>
            <div class="adm-form-grid-2" style="margin-bottom:14px">
                <div class="adm-field"><label>Business name *</label><input name="business_name" value="{{ old('business_name') }}" data-no-leading-special="1"></div>
                <div class="adm-field"><label>Date business closed *</label><input type="date" name="closure_date" value="{{ old('closure_date') }}"></div>
            </div>
            <div class="adm-field"><label>Business address *</label><input name="business_address" value="{{ old('business_address') }}" data-no-leading-special="1"></div>
        </div>

        <div class="adm-form-footer">
            <a href="{{ route('admin.requests') }}" class="adm-btn adm-btn-secondary">Cancel</a>
            <button type="submit" class="adm-btn adm-btn-primary">Save Walk-In Request</button>
        </div>
    </form>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
  const sel = document.getElementById('document_type_id');
  const setBox = (id, show) => {
    const el = document.getElementById(id);
    if (!el) return;
    el.style.display = show ? 'block' : 'none';
    el.querySelectorAll('input, select').forEach((inp) => { inp.disabled = !show; });
  };
  const toggle = () => {
    const tpl = sel.options[sel.selectedIndex]?.dataset?.tpl || '';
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
