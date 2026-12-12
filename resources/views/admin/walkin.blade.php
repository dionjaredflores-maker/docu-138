@extends('layouts.app')

@section('title', 'Walk-In Request · DOCU-138')

@section('main')
<div style="margin-bottom:14px">
    <a href="{{ route('admin.requests') }}" class="btn alt sm">&larr; Back to requests</a>
</div>

<h2 style="margin-bottom:4px">Encode Walk-In Request</h2>
<p class="sub" style="margin-bottom:18px">For residents applying in person at Barangay 138 Hall (all documents are free of charge).</p>

<div class="card">
    <form method="post" action="{{ route('admin.walkin.store') }}">
        @csrf
        @if($errors->any())
            <div class="alert alert-err">
                @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
            </div>
        @endif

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

        <div class="namegrid" style="margin-bottom:18px">
            <div><label>First name * (letters only)</label><input name="first_name" value="{{ old('first_name') }}" maxlength="50" data-alpha-only="1" required></div>
            <div><label>Middle name (letters only)</label><input name="middle_name" value="{{ old('middle_name') }}" maxlength="50" data-alpha-only="1"></div>
            <div><label>Last name * (letters only)</label><input name="last_name" value="{{ old('last_name') }}" maxlength="50" data-alpha-only="1" required></div>
            <div><label>Suffix</label><input name="suffix" value="{{ old('suffix') }}" maxlength="15" data-alpha-only="1"></div>
        </div>

        <div class="form-grid-2">
            <div class="f">
                <label>Sex</label>
                <select name="sex">
                    <option value="">Unspecified</option>
                    <option value="Male">Male</option>
                    <option value="Female">Female</option>
                </select>
            </div>
            <div class="f"><label>Birthdate (required for First Time Job Seeker)</label><input type="date" id="walkinBirthdate" name="birthdate" value="{{ old('birthdate') }}"></div>
        </div>

        <div class="f"><label>Address in Barangay 138</label><input id="walkinAddress" name="address" value="{{ old('address') }}" data-no-leading-special="1"></div>
        <div class="f"><label>Purpose</label><input id="walkinPurpose" name="purpose" value="{{ old('purpose') }}"></div>

        <div class="form-grid-2">
            <div class="f"><label>Mobile (11 digits · 09XXXXXXXXX)</label><input name="phone" value="{{ old('phone') }}" inputmode="numeric" maxlength="11" data-digits-only="11" placeholder="09171234567"></div>
            <div class="f"><label>Email</label><input type="email" name="email" value="{{ old('email') }}" data-no-leading-special="1"></div>
        </div>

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
                <div><label>Building description *</label><input name="building_description" value="{{ old('building_description') }}"></div>
                <div><label>Building location *</label><input name="building_location" value="{{ old('building_location') }}" data-no-leading-special="1"></div>
            </div>
        </div>
        <div id="walkinExtraClosure" class="f" style="display:none">
            <div class="form-grid-2">
                <div><label>Business name *</label><input name="business_name" value="{{ old('business_name') }}" data-no-leading-special="1"></div>
                <div><label>Date business closed *</label><input type="date" name="closure_date" value="{{ old('closure_date') }}"></div>
            </div>
            <div class="f" style="margin-bottom:0"><label>Business address *</label><input name="business_address" value="{{ old('business_address') }}" data-no-leading-special="1"></div>
        </div>

        <button type="submit" class="btn">Save Walk-In Request</button>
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
