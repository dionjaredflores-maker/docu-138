@extends('layouts.app')

@section('title', 'Security Flags · DOCU-138')

@section('main')
<div class="adm-page-head">
    <div class="adm-head-left">
        @include('partials.back-button', ['href' => route('admin.index'), 'label' => 'Back to Dashboard'])
        <div>
            <h1 class="adm-title">Security &amp; Malicious Activity Monitor</h1>
            <p class="adm-sub">Bot blocks, suspicious inputs, burst submissions, and duplicate alerts across public endpoints.</p>
        </div>
    </div>
</div>

<div class="adm-kpi-grid">
    <div class="adm-kpi accent-red">
        <span class="adm-kpi-val">{{ $stats['pending'] }}</span>
        <span class="adm-kpi-label">Pending Review</span>
        <span class="adm-kpi-note">Needs staff check</span>
    </div>
    <div class="adm-kpi accent-amber">
        <span class="adm-kpi-val">{{ $stats['high'] }}</span>
        <span class="adm-kpi-label">High Severity</span>
        <span class="adm-kpi-note">Blocked or burst bots</span>
    </div>
    <div class="adm-kpi accent-green">
        <span class="adm-kpi-val">{{ $stats['cleared'] }}</span>
        <span class="adm-kpi-label">Cleared</span>
        <span class="adm-kpi-note">Verified legitimate</span>
    </div>
    <div class="adm-kpi">
        <span class="adm-kpi-val">{{ $stats['confirmed'] }}</span>
        <span class="adm-kpi-label">Confirmed</span>
        <span class="adm-kpi-note">Malicious / abusive</span>
    </div>
</div>

<div class="adm-card adm-card-compact">
    <form method="get" action="{{ route('admin.security') }}" class="adm-filter-grid">
        <div class="adm-field">
            <label for="severity">Severity</label>
            <select id="severity" name="severity">
                <option value="">All severities</option>
                <option value="high" @selected(request('severity') === 'high')>High</option>
                <option value="medium" @selected(request('severity') === 'medium')>Medium</option>
                <option value="low" @selected(request('severity') === 'low')>Low</option>
            </select>
        </div>
        <div class="adm-field">
            <label for="status">Review Status</label>
            <select id="status" name="status">
                <option value="">All statuses</option>
                <option value="pending_review" @selected(request('status') === 'pending_review')>Pending Review</option>
                <option value="cleared" @selected(request('status') === 'cleared')>Cleared</option>
                <option value="confirmed_malicious" @selected(request('status') === 'confirmed_malicious')>Confirmed Malicious</option>
            </select>
        </div>
        <div class="filter-actions">
            <button type="submit" class="adm-btn adm-btn-primary">Filter</button>
            @if(request()->hasAny(['severity', 'status', 'event_type']))
                <a href="{{ route('admin.security') }}" class="adm-btn adm-btn-secondary">Reset</a>
            @endif
        </div>
    </form>
</div>

<div class="adm-card adm-card-table">
    @if($flags->isNotEmpty())
        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead>
                    <tr>
                        <th>Event &amp; Reason</th>
                        <th>Request</th>
                        <th>Severity &amp; Status</th>
                        <th>Recorded</th>
                        <th style="text-align:right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($flags as $flag)
                        <tr>
                            <td>
                                <code class="adm-code">{{ $flag->event_type }}</code>
                                <span class="adm-cell-sub" style="margin-top:4px;color:var(--ink)">{{ $flag->reason }}</span>
                            </td>
                            <td>
                                @if($flag->docRequest)
                                    <a href="{{ route('admin.show', $flag->docRequest) }}" style="font-weight:700;text-decoration:none">{{ $flag->docRequest->reference_no }}</a>
                                    <span class="adm-cell-sub">{{ $flag->docRequest->type?->name }}</span>
                                @else
                                    <span class="adm-cell-sub">Blocked before submission</span>
                                @endif
                            </td>
                            <td>
                                <div class="adm-badge-row">
                                    <span class="pill sm {{ $flag->severity === 'high' ? 'new' : ($flag->severity === 'medium' ? 'medium' : '') }}">{{ strtoupper($flag->severity) }}</span>
                                    <span class="pill sm {{ $flag->status === 'cleared' ? 'ok' : ($flag->status === 'confirmed_malicious' ? 'new' : '') }}">
                                        {{ str_replace('_', ' ', ucfirst($flag->status)) }}
                                    </span>
                                </div>
                            </td>
                            <td>
                                <span class="adm-cell-main">{{ $flag->created_at->format('M j, Y') }}</span>
                                <span class="adm-cell-sub">{{ $flag->created_at->format('g:i A') }}</span>
                            </td>
                            <td>
                                @if($flag->status === 'pending_review')
                                    <form method="post" action="{{ route('admin.security.review', $flag) }}" class="adm-table-actions">
                                        @csrf
                                        <button type="submit" name="decision" value="cleared" class="adm-btn adm-btn-secondary adm-btn-sm">Clear</button>
                                        <button type="submit" name="decision" value="confirmed_malicious" class="adm-btn adm-btn-danger adm-btn-sm" data-confirm="Confirm this event as malicious or abusive?">Confirm malicious</button>
                                    </form>
                                @else
                                    <div class="adm-table-actions">
                                        <span class="adm-cell-sub">Reviewed</span>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="adm-empty">
            <b>No security flags recorded.</b>
            <p class="sub" style="margin:0">Suspicious activity and bot blocks will appear here when detected.</p>
        </div>
    @endif
</div>

{{ $flags->links() }}
@endsection
