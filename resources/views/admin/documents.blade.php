@extends('layouts.app')

@section('title', 'Documents · DOCU-138')

@section('main')
<div class="adm-page-head">
    <div class="adm-head-left">
        @include('partials.back-button', ['href' => route('admin.index'), 'label' => 'Back to Dashboard'])
        <div>
            <h1 class="adm-title">Documents &amp; Citizen's Charter</h1>
            <p class="adm-sub">Configure which documents residents can request and maintain Citizen's Charter requirements (all services are free of charge).</p>
        </div>
    </div>
</div>

<div class="adm-doc-grid">
    @foreach($types as $type)
        <form class="adm-card" method="post" action="{{ route('admin.documents.update', $type) }}">
            @csrf
            <div class="adm-card-head">
                <div>
                    <h2 class="adm-card-title">{{ $type->name }}</h2>
                    <span class="adm-cell-sub">{{ $type->requests_count }} request(s) · Fee: Free of Charge</span>
                </div>
                <span class="pill sm {{ $type->active ? 'ok' : 'no' }}">{{ $type->active ? 'Open to residents' : 'Turned off' }}</span>
            </div>

            <div class="f">
                <label>Requirements to bring upon pickup</label>
                <input name="requirements" value="{{ $type->requirements }}" required>
            </div>

            <div class="adm-form-grid-2" style="margin-bottom:14px">
                <div class="adm-field">
                    <label>Processing days</label>
                    <input type="number" min="1" max="60" name="processing_days" value="{{ $type->processing_days }}" required>
                </div>
                <div class="adm-field">
                    <label>Validity text</label>
                    <input name="validity_text" value="{{ $type->validity_text }}" required>
                </div>
            </div>

            <label class="chk" style="margin-bottom:8px">
                <input type="checkbox" name="active" value="1" @checked($type->active)>
                <span>Open to residents on the online portal</span>
            </label>

            <div class="adm-form-footer">
                <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm">Save {{ $type->name }}</button>
            </div>
        </form>
    @endforeach
</div>
@endsection
