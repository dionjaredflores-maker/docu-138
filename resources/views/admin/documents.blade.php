@extends('layouts.app')

@section('title', 'Documents · DOCU-138')

@section('main')
<h2 style="margin-bottom:4px">Documents &amp; Citizen's Charter</h2>
<p class="sub" style="margin-bottom:18px">Choose which documents residents can request and update Citizen's Charter requirements (all services are free of charge).</p>

@foreach($types as $type)
    <form class="card" style="margin-bottom:16px" method="post" action="{{ route('admin.documents.update', $type) }}">
        @csrf
        <div class="rt" style="margin-bottom:12px;align-items:center">
            <div>
                <h3>{{ $type->name }}</h3>
                <p class="sub" style="margin:2px 0 0">{{ $type->requests_count }} request(s) · Fee: Free of Charge</p>
            </div>
            <span class="pill {{ $type->active ? 'ok' : 'no' }}">{{ $type->active ? 'Open to residents' : 'Turned off' }}</span>
        </div>

        <div class="f">
            <label>Requirements to bring upon pickup</label>
            <input name="requirements" value="{{ $type->requirements }}" required>
        </div>

        <div class="form-grid-2">
            <div class="f">
                <label>Processing days</label>
                <input type="number" min="1" max="60" name="processing_days" value="{{ $type->processing_days }}" required>
            </div>
            <div class="f">
                <label>Validity text</label>
                <input name="validity_text" value="{{ $type->validity_text }}" required>
            </div>
        </div>

        <label class="chk">
            <input type="checkbox" name="active" value="1" @checked($type->active)>
            <span>Open to residents on the online portal</span>
        </label>

        <button type="submit" class="btn sm">Save {{ $type->name }}</button>
    </form>
@endforeach
@endsection
