@extends('layouts.app')

@section('title', 'Security Flags · iAppsTondo-MIS')

@section('main')
<div class="admin-head">
    <div class="admin-head-main">
        <div class="page-back-row">
            @include('partials.back-button', ['href' => route('admin.index'), 'label' => 'Back to Dashboard'])
        </div>
        <div class="admin-head-title">
            <h1>Security &amp; Malicious Activity Monitor</h1>
            <p class="sub">Bot blocks, suspicious inputs, burst submissions, and duplicate flags.</p>
        </div>
    </div>
</div>

<div class="kpi-grid">
    <div class="admin-card kpi-card kpi-red">
        <span class="kpi-num kpi-num-red">{{ $stats['pending'] }}</span>
        <b>Pending Review</b>
        <small>Needs staff check</small>
    </div>
    <div class="admin-card kpi-card kpi-amber">
        <span class="kpi-num">{{ $stats['high'] }}</span>
        <b>High Severity</b>
        <small>Blocked or burst bots</small>
    </div>
    <div class="admin-card kpi-card kpi-green">
        <span class="kpi-num kpi-num-ok">{{ $stats['cleared'] }}</span>
        <b>Cleared</b>
        <small>Verified legitimate</small>
    </div>
    <div class="admin-card kpi-card kpi-slate">
        <span class="kpi-num">{{ $stats['confirmed'] }}</span>
        <b>Confirmed</b>
        <small>Malicious / abusive</small>
    </div>
</div>

<div class="admin-card filter-card">
    <form method="get" action="{{ route('admin.security') }}" class="admin-filter-bar">
        <div>
            <label for="severity">Severity</label>
            <select id="severity" name="severity">
                <option value="">All severities</option>
                <option value="high" @selected(request('severity') === 'high')>High</option>
                <option value="medium" @selected(request('severity') === 'medium')>Medium</option>
                <option value="low" @selected(request('severity') === 'low')>Low</option>
            </select>
        </div>
        <div>
            <label for="flag_status">Review Status</label>
            <select id="flag_status" name="status">
                <option value="">All statuses</option>
                <option value="pending_review" @selected(request('status') === 'pending_review')>Pending Review</option>
                <option value="cleared" @selected(request('status') === 'cleared')>Cleared</option>
                <option value="confirmed_malicious" @selected(request('status') === 'confirmed_malicious')>Confirmed Malicious</option>
            </select>
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn sm">Filter</button>
            @if(request()->hasAny(['severity', 'status', 'event_type']))
                <a href="{{ route('admin.security') }}" class="btn alt sm">Reset</a>
            @endif
        </div>
    </form>
</div>

@if($flags->isEmpty())
    <div class="admin-card empty-state">
        <p><b>No security flags recorded.</b></p>
        <p class="sub">Suspicious attempts and duplicate bursts will appear here for staff triage.</p>
    </div>
@else
    <div class="admin-card admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Event &amp; Reason</th>
                    <th>Linked Request</th>
                    <th>Severity &amp; Status</th>
                    <th class="col-action">Review</th>
                </tr>
            </thead>
            <tbody>
                @foreach($flags as $flag)
                    <tr>
                        <td data-label="Event & Reason">
                            <code>{{ $flag->event_type }}</code>
                            <p style="margin:4px 0 2px">{{ $flag->reason }}</p>
                            <div class="table-meta">{{ $flag->created_at->format('M j, Y g:i A') }}</div>
                        </td>
                        <td data-label="Linked Request">
                            @if($flag->docRequest)
                                <a href="{{ route('admin.show', $flag->docRequest) }}" class="ref-code">{{ $flag->docRequest->reference_no }}</a>
                                <div class="table-meta">{{ $flag->docRequest->type?->name }}</div>
                            @else
                                <span class="sub">Blocked before submission</span>
                            @endif
                        </td>
                        <td data-label="Severity & Status">
                            <div class="status-cell-pills">
                                <span class="pill sm {{ $flag->severity === 'high' ? 'new' : ($flag->severity === 'medium' ? 'medium' : '') }}">{{ strtoupper($flag->severity) }}</span>
                                <span class="pill sm {{ $flag->status === 'cleared' ? 'ok' : ($flag->status === 'confirmed_malicious' ? 'new' : '') }}">
                                    {{ str_replace('_', ' ', ucfirst($flag->status)) }}
                                </span>
                            </div>
                        </td>
                        <td data-label="Review" class="col-action">
                            @if($flag->status === 'pending_review')
                                <form method="post" action="{{ route('admin.security.review', $flag) }}" class="inline-actions">
                                    @csrf
                                    <button type="submit" name="decision" value="cleared" class="btn alt sm">Clear</button>
                                    <button type="submit" name="decision" value="confirmed_malicious" class="btn red sm" data-confirm="Confirm this event as malicious or abusive?">Confirm malicious</button>
                                </form>
                            @else
                                <span class="table-meta">Reviewed</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="admin-pagination-wrap">
        {{ $flags->links() }}
    </div>
@endif
@endsection
