@extends('layouts.app')

@section('title', "{$req->reference_no} · DOCU-138")

@section('main')
@php($res = $req->resident)
@php($meta = \App\Models\DocRequest::statusMeta($req->status))

<div class="rt" style="margin-bottom:16px;align-items:center">
    <a href="{{ route('admin.requests') }}" class="btn alt sm">&larr; Back to requests</a>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        <span class="pill {{ $meta['class'] }}">{{ $meta['label'] }}</span>
        @if($req->validated_at)
            <span class="pill status-ready">Validated {{ $req->validated_at->format('M j, Y') }}</span>
        @else
            <span class="pill status-verifying">Pending Validation</span>
        @endif
    </div>
</div>

<h2 style="margin-bottom:16px">
    {{ $req->reference_no }}
    @if($req->control_no)
        <span class="sub" style="font-size:1rem">· Control No: {{ $req->control_no }}</span>
    @endif
</h2>

@if($errors->any())
    <div class="alert alert-err" role="alert">
        @foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach
    </div>
@endif

@if($req->is_flagged)
    <div class="alert {{ $req->flag_status === 'cleared' ? 'alert-info' : 'alert-err' }}">
        <strong>Security Flag ({{ strtoupper($req->flag_severity ?? 'MEDIUM') }} · {{ str_replace('_', ' ', $req->flag_status ?? 'pending_review') }}):</strong>
        {{ $req->flag_summary }}
    </div>
@endif

<div class="card" style="margin-bottom:18px;display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap">
    <div>
        <b>Request Time Frame (14-Day Validity)</b>
        <p class="sub" style="margin:4px 0 0">{{ $req->timeFrameLabel() }} · Filed {{ $req->created_at->format('M j, Y g:i A') }}</p>
    </div>
    @if(!in_array($req->status, ['Released', 'Rejected'], true))
        <form method="post" action="{{ route('admin.extend', $req) }}" style="margin:0">
            @csrf
            <button type="submit" class="btn alt sm">Extend Validity (+14 Days)</button>
        </form>
    @endif
</div>

<div class="admin-detail-grid">
    <div class="card">
        <h3 style="margin-bottom:12px">{{ $req->type->name }} (Free of Charge)</h3>
        <dl>
            <div><dt>Applicant</dt><dd>{{ $res->fullName() }}</dd></div>
            <div><dt>Sex &amp; Birthdate</dt><dd>{{ $res->sex ?? 'Unspecified' }}@if($res->birthdate) · {{ $res->birthdate->format('M j, Y') }} ({{ $res->age() }} yrs)@endif</dd></div>
            <div><dt>Home Address</dt><dd>{{ $res->address }}</dd></div>
            <div><dt>Contact</dt><dd>{{ $res->phone ?? 'No mobile' }} · {{ $res->email ?? 'No email' }}</dd></div>
            <div><dt>Purpose</dt><dd>{{ $req->purpose }}</dd></div>
            <div><dt>Validated</dt><dd>{{ $req->validated_at ? $req->validated_at->format('M j, Y g:i A') . ' (' . ($req->verifier->name ?? 'Staff') . ')' : 'Not yet validated' }}</dd></div>
            @if(!empty($req->extra_data))
                @foreach($req->extra_data as $k => $v)
                    @if(!is_null($v))
                        <div><dt>{{ ucwords(str_replace('_', ' ', $k)) }}</dt><dd>{{ is_bool($v) ? ($v ? 'Confirmed' : 'No') : $v }}</dd></div>
                    @endif
                @endforeach
            @endif
        </dl>
        @if(!empty($requestQrSvg))
            <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;margin-top:12px">
                <div class="qr-frame-sm">{!! $requestQrSvg !!}</div>
                <p class="sub" style="margin:0;flex:1 1 12rem">
                    <b>Resident QR Tracker:</b> Scanning this QR opens <code>{{ route('track.qr', $req->qr_token) }}</code>. Resident presents original valid ID ({{ $req->type->requirements }}) upon pickup.
                </p>
            </div>
        @endif
    </div>

    <div class="card">
        <h3 style="margin-bottom:12px">Staff Validation &amp; Actions</h3>

        @if($req->isExpired())
            <div class="alert alert-err">
                This request has expired. Click <b>Extend Validity (+14 Days)</b> above if the resident wants to reactivate it.
            </div>
        @endif

        @if($req->status === 'Submitted' && !$req->isExpired())
            <form method="post" action="{{ route('admin.review', $req) }}" style="margin-bottom:14px">
                @csrf
                <button type="submit" class="btn sm" style="width:100%">Start checking</button>
            </form>
        @endif

        @if(in_array($req->status, ['Submitted', 'Under Verification'], true) && !$req->isExpired())
            <form id="adminVerifyForm" method="post" action="{{ route('admin.verify', $req) }}">
                @csrf
                <div class="f">
                    <label for="proof_type">Proof / record verified (required to validate &amp; approve)</label>
                    <select id="proof_type" name="proof_type">
                        <option value="">Select proof type</option>
                        <option value="Government-issued ID">Government-issued ID</option>
                        <option value="Utility bill">Utility bill</option>
                        <option value="Lease contract / Lot title">Lease contract / Lot title</option>
                        <option value="DTI / SEC Registration">DTI / SEC Registration</option>
                        <option value="Barangay record / In-person ID">Barangay record / In-person ID</option>
                    </select>
                </div>
                <div class="f">
                    <label for="note">Note / Reason (required to return or reject)</label>
                    <textarea id="note" name="note" rows="2" placeholder="Explain clearly if returning or rejecting...">{{ old('note') }}</textarea>
                </div>
                <div class="ra">
                    <button type="submit" name="decision" value="approve" class="btn sm">Validate &amp; Approve</button>
                    <button type="submit" name="decision" value="return" class="btn alt sm">Return for correction</button>
                    <button type="submit" name="decision" value="reject" class="btn alt red sm" data-confirm="Reject this request? The resident will be notified that it was not approved.">Reject</button>
                </div>
            </form>
        @endif

        @if(in_array($req->status, ['Approved', 'Ready for Release'], true) && !$req->isExpired())
            <div class="ra" style="margin-top:0;margin-bottom:16px">
                <a class="btn sm" style="width:100%" target="_blank" href="{{ route('admin.generate', $req) }}">Generate Print-Ready PDF</a>
            </div>
        @endif

        @if($req->status === 'Ready for Release' && !$req->isExpired())
            <form method="post" action="{{ route('admin.release', $req) }}">
                @csrf
                <div class="f">
                    <label for="released_to">Released to (claimant full name)</label>
                    <input id="released_to" name="released_to" value="{{ old('released_to', $res->fullName()) }}" data-alpha-only="1" required>
                </div>
                <button type="submit" class="btn sm" style="width:100%" data-confirm="Confirm that the physical document has been picked up?">Mark as picked up</button>
            </form>
        @endif

        @if($req->status === 'Released')
            <div class="alert alert-ok" style="margin:0">
                Picked up by <strong>{{ $req->released_to }}</strong> on {{ $req->released_at->format('M j, Y g:i A') }}.
            </div>
        @endif
    </div>
</div>

@if($req->securityFlags->isNotEmpty())
    <div class="card" style="margin-bottom:18px">
        <h3 style="margin-bottom:12px">Linked Security Flags</h3>
        @foreach($req->securityFlags as $flag)
            <div class="srow">
                <div>
                    <b>{{ strtoupper($flag->event_type) }}</b>
                    <p class="sub">{{ $flag->reason }}</p>
                </div>
                <div>
                    <span class="pill {{ $flag->status === 'cleared' ? 'ok' : ($flag->severity === 'high' ? 'new' : '') }}">
                        {{ strtoupper($flag->severity) }} · {{ str_replace('_', ' ', $flag->status) }}
                    </span>
                </div>
                @if($flag->status === 'pending_review')
                    <form method="post" action="{{ route('admin.security.review', $flag) }}" class="ra" style="width:100%">
                        @csrf
                        <input name="review_note" placeholder="Optional verification note" style="max-width:300px">
                        <button type="submit" name="decision" value="cleared" class="btn alt sm">Clear flag</button>
                        <button type="submit" name="decision" value="confirmed_malicious" class="btn red sm" data-confirm="Confirm this flag as malicious or abusive activity?">Confirm malicious</button>
                    </form>
                @endif
            </div>
        @endforeach
    </div>
@endif

<div class="card">
    <h3 style="margin-bottom:14px">Request History &amp; Audit Trail</h3>
    <ol class="steps">
        @foreach($req->logs as $l)
            @php($lMeta = \App\Models\DocRequest::statusMeta($l->status))
            <li class="done">
                <span class="pill sm {{ $lMeta['class'] }}">{{ $lMeta['label'] }}</span> · <b>{{ $l->action }}</b>
                @if($l->note)<div class="sub">Note: {{ $l->note }}</div>@endif
                <div class="sub">{{ $l->user->name ?? 'Resident' }} · {{ $l->created_at->format('M j, Y g:i A') }}</div>
            </li>
        @endforeach
    </ol>
</div>
@endsection
