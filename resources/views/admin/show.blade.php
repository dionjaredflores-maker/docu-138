@extends('layouts.app')

@section('title', "{$req->reference_no} · DOCU-138")

@section('main')
@php($res = $req->resident)
@php($meta = \App\Models\DocRequest::statusMeta($req->status))

<div class="adm-page-head">
    <div class="adm-head-left">
        @include('partials.back-button', ['href' => route('admin.requests'), 'label' => 'Back to Requests'])
        <div>
            <h1 class="adm-title">
                {{ $req->reference_no }}
                @if($req->control_no)
                    <span class="adm-code" style="vertical-align:middle;margin-left:6px">Control No: {{ $req->control_no }}</span>
                @endif
            </h1>
            <p class="adm-sub">{{ $req->type->name }} (Free of Charge) · Filed {{ $req->created_at->format('M j, Y g:i A') }}</p>
        </div>
    </div>
    <div class="adm-head-actions">
        <span class="pill {{ $meta['class'] }}">{{ $meta['label'] }}</span>
        @if($req->validated_at)
            <span class="pill status-ready">Validated {{ $req->validated_at->format('M j, Y') }}</span>
        @else
            <span class="pill status-verifying">Pending Validation</span>
        @endif
    </div>
</div>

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

<div class="adm-validity-bar">
    <div>
        <b style="display:block">Request Time Frame (14-Day Validity)</b>
        <span class="adm-cell-sub" style="margin-top:2px">{{ $req->timeFrameLabel() }} · Filed {{ $req->created_at->format('M j, Y g:i A') }}</span>
    </div>
    @if(!in_array($req->status, ['Released', 'Rejected'], true))
        <form method="post" action="{{ route('admin.extend', $req) }}" style="margin:0">
            @csrf
            <button type="submit" class="adm-btn adm-btn-secondary adm-btn-sm">Extend Validity (+14 Days)</button>
        </form>
    @endif
</div>

<div class="adm-detail-layout">
    <div>
        <div class="adm-card">
            <div class="adm-card-head">
                <h2 class="adm-card-title">Applicant &amp; Document Details</h2>
                <span class="pill sm ok">PHP 0.00</span>
            </div>

            <dl class="adm-dl-grid">
                <div><dt>Applicant</dt><dd>{{ $res->fullName() }}</dd></div>
                <div><dt>Mobile</dt><dd>{{ $res->phone ?? 'No mobile' }}</dd></div>
                <div><dt>Sex &amp; Birthdate</dt><dd>{{ $res->sex ?? 'Unspecified' }}@if($res->birthdate) · {{ $res->birthdate->format('M j, Y') }} ({{ $res->age() }} yrs)@endif</dd></div>
                <div class="adm-dl-full"><dt>Email</dt><dd style="word-break:break-word">{{ $res->email ?? 'No email' }}</dd></div>
                <div class="adm-dl-full"><dt>Home Address</dt><dd>{{ $res->address }}</dd></div>
                <div class="adm-dl-full"><dt>Validated</dt><dd>{{ $req->validated_at ? $req->validated_at->format('M j, Y g:i A') . ' (' . ($req->verifier->name ?? 'Staff') . ')' : 'Not yet validated' }}</dd></div>
                <div class="adm-dl-full"><dt>Purpose</dt><dd>{{ $req->purpose }}</dd></div>
                @if(!empty($req->extra_data))
                    @foreach($req->extra_data as $k => $v)
                        @if(!is_null($v))
                            <div><dt>{{ ucwords(str_replace('_', ' ', $k)) }}</dt><dd>{{ is_bool($v) ? ($v ? 'Confirmed' : 'No') : $v }}</dd></div>
                        @endif
                    @endforeach
                @endif
            </dl>

            @if(!empty($requestQrSvg))
                <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;margin-top:18px;padding-top:16px;border-top:1px solid var(--line-soft)">
                    <div class="qr-frame-sm">{!! $requestQrSvg !!}</div>
                    <div style="flex:1 1 12rem;min-width:0">
                        <strong style="display:block;font-size:0.9rem">Resident QR Tracker</strong>
                        <p class="adm-sub" style="margin-top:3px">
                            Scanning this QR opens:
                            <code class="adm-code" style="word-break:break-all;display:inline-block;margin:4px 0">{{ route('track.qr', $req->qr_token) }}</code>
                            <span style="display:block">Resident presents original valid ID ({{ $req->type->requirements }}) upon pickup.</span>
                        </p>
                    </div>
                </div>
            @endif
        </div>

        <div class="adm-card">
            <div class="adm-card-head">
                <h2 class="adm-card-title">Request History &amp; Audit Trail</h2>
            </div>
            <ol class="steps">
                @foreach($req->logs as $l)
                    @php($lMeta = \App\Models\DocRequest::statusMeta($l->status))
                    <li class="done">
                        <span class="pill sm {{ $lMeta['class'] }}">{{ $lMeta['label'] }}</span> · <b>{{ $l->action }}</b>
                        @if($l->note)<div class="sub" style="margin:4px 0 0">Note: {{ $l->note }}</div>@endif
                        <div class="sub" style="margin:2px 0 0">{{ $l->user->name ?? 'Resident' }} · {{ $l->created_at->format('M j, Y g:i A') }}</div>
                    </li>
                @endforeach
            </ol>
        </div>
    </div>

    <div class="adm-sticky-col">
        <div class="adm-card">
            <div class="adm-card-head">
                <h2 class="adm-card-title">Staff Validation &amp; Actions</h2>
            </div>

            @if($req->isExpired())
                <div class="alert alert-err" style="margin-bottom:0">
                    This request has expired. Click <b>Extend Validity (+14 Days)</b> above if the resident wants to reactivate it.
                </div>
            @endif

            @if($req->status === 'Submitted' && !$req->isExpired())
                <form method="post" action="{{ route('admin.review', $req) }}" style="margin-bottom:16px">
                    @csrf
                    <button type="submit" class="adm-btn adm-btn-primary" style="width:100%">Start checking</button>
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
                    <div class="adm-action-stack">
                        <button type="submit" name="decision" value="approve" class="adm-btn adm-btn-primary" style="width:100%">Validate &amp; Approve</button>
                        <div class="adm-action-row">
                            <button type="submit" name="decision" value="return" class="adm-btn adm-btn-secondary" style="flex:1">Return for correction</button>
                            <button type="submit" name="decision" value="reject" class="adm-btn adm-btn-danger-outline" style="flex:1" data-confirm="Reject this request? The resident will be notified that it was not approved.">Reject</button>
                        </div>
                    </div>
                </form>
            @endif

            @if(in_array($req->status, ['Approved', 'Ready for Release'], true) && !$req->isExpired())
                <div style="margin-bottom:{{ $req->status === 'Ready for Release' ? '18px' : '0' }}">
                    <a class="adm-btn adm-btn-primary" style="width:100%" target="_blank" href="{{ route('admin.generate', $req) }}">Generate Print-Ready PDF</a>
                </div>
            @endif

            @if($req->status === 'Ready for Release' && !$req->isExpired())
                <form method="post" action="{{ route('admin.release', $req) }}" style="padding-top:16px;border-top:1px solid var(--line-soft)">
                    @csrf
                    <div class="f">
                        <label for="released_to">Released to (claimant full name)</label>
                        <input id="released_to" name="released_to" value="{{ old('released_to', $res->fullName()) }}" data-alpha-only="1" required>
                    </div>
                    <button type="submit" class="adm-btn adm-btn-primary" style="width:100%" data-confirm="Confirm that the physical document has been picked up?">Mark as picked up</button>
                </form>
            @endif

            @if($req->status === 'Released')
                <div class="alert alert-ok" style="margin:0">
                    Picked up by <strong>{{ $req->released_to }}</strong> on {{ $req->released_at->format('M j, Y g:i A') }}.
                </div>
            @endif

            @if($req->status === 'Rejected')
                <div class="alert alert-err" style="margin:0">
                    Request was rejected.@if($req->remarks) Reason: <strong>{{ $req->remarks }}</strong>@endif
                </div>
            @endif
        </div>

        @if($req->securityFlags->isNotEmpty())
            <div class="adm-card">
                <div class="adm-card-head">
                    <h2 class="adm-card-title">Linked Security Flags</h2>
                </div>
                @foreach($req->securityFlags as $flag)
                    <div class="srow" style="padding:12px 0">
                        <div style="width:100%;display:flex;justify-content:space-between;align-items:flex-start;gap:8px;flex-wrap:wrap">
                            <code class="adm-code">{{ $flag->event_type }}</code>
                            <span class="pill sm {{ $flag->status === 'cleared' ? 'ok' : ($flag->severity === 'high' ? 'new' : '') }}">
                                {{ strtoupper($flag->severity) }} · {{ str_replace('_', ' ', $flag->status) }}
                            </span>
                        </div>
                        <p class="adm-sub" style="width:100%;margin-top:6px">{{ $flag->reason }}</p>
                        @if($flag->status === 'pending_review')
                            <form method="post" action="{{ route('admin.security.review', $flag) }}" style="width:100%;margin-top:10px;display:flex;flex-direction:column;gap:8px">
                                @csrf
                                <input name="review_note" placeholder="Optional verification note">
                                <div class="adm-action-row">
                                    <button type="submit" name="decision" value="cleared" class="adm-btn adm-btn-secondary adm-btn-sm" style="flex:1">Clear flag</button>
                                    <button type="submit" name="decision" value="confirmed_malicious" class="adm-btn adm-btn-danger adm-btn-sm" style="flex:1" data-confirm="Confirm this flag as malicious or abusive activity?">Confirm malicious</button>
                                </div>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
