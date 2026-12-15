@extends('layouts.app')

@section('title', 'Documents · iAppsTondo-MIS')

@section('main')
<div class="admin-head">
    <div class="admin-head-main">
        <div class="page-back-row">
            @include('partials.back-button', ['href' => route('admin.index'), 'label' => 'Back to Dashboard'])
        </div>
        <div class="admin-head-title">
            <h1>Documents &amp; Citizen's Charter</h1>
            <p class="sub">Choose which documents residents can request and update Citizen's Charter requirements (all services are free of charge).</p>
        </div>
    </div>
</div>

<div class="doc-config-grid">
    @foreach($types as $type)
        <form class="admin-card doc-config-card" method="post" action="{{ route('admin.documents.update', $type) }}">
            @csrf
            <div class="card-head-row">
                <div>
                    <h3>{{ $type->name }}</h3>
                    <p class="sub" style="margin:2px 0 0">{{ $type->requests_count }} request(s) &middot; Free of Charge</p>
                </div>
                <span class="pill sm {{ $type->active ? 'ok' : 'no' }}">{{ $type->active ? 'Open to residents' : 'Turned off' }}</span>
            </div>

            <div class="f">
                <label for="req_{{ $type->id }}">Requirements to bring upon pickup</label>
                <input id="req_{{ $type->id }}" name="requirements" value="{{ $type->requirements }}" required>
            </div>

            <div class="form-grid-2">
                <div class="f">
                    <label for="days_{{ $type->id }}">Processing days</label>
                    <input id="days_{{ $type->id }}" type="number" min="1" max="60" name="processing_days" value="{{ $type->processing_days }}" required>
                </div>
                <div class="f">
                    <label for="val_{{ $type->id }}">Validity text</label>
                    <input id="val_{{ $type->id }}" name="validity_text" value="{{ $type->validity_text }}" required>
                </div>
            </div>

            <div class="doc-config-foot">
                <label class="chk" style="margin:0">
                    <input type="checkbox" name="active" value="1" @checked($type->active)>
                    <span>Open on portal</span>
                </label>
                <button type="submit" class="btn sm">Save {{ $type->name }}</button>
            </div>
        </form>
    @endforeach
</div>
@endsection
