@extends('layouts.app')

@section('title', 'Reports · DOCU-138')

@section('main')
<div class="adm-page-head">
    <div class="adm-head-left">
        @include('partials.back-button', ['href' => route('admin.index'), 'label' => 'Back to Dashboard'])
        <div>
            <h1 class="adm-title">Document Requests Report</h1>
            <p class="adm-sub">Summary counts, status distribution, and CSV export across Barangay 138.</p>
        </div>
    </div>
    <div class="adm-head-actions">
        <a href="{{ route('admin.audit') }}" class="adm-btn adm-btn-secondary">View Audit Log</a>
        <a href="{{ route('admin.reports.export') }}" class="adm-btn adm-btn-primary">Export CSV</a>
    </div>
</div>

<div class="adm-pills" role="group" aria-label="Report period">
    @foreach(['all' => 'All Time', 'today' => 'Today', '7d' => 'Last 7 Days', '30d' => 'Last 30 Days'] as $key => $label)
        <a href="{{ route('admin.reports', ['range' => $key]) }}" class="adm-pill-tab" aria-pressed="{{ $range === $key ? 'true' : 'false' }}">{{ $label }}</a>
    @endforeach
</div>

<div class="adm-kpi-grid">
    <div class="adm-kpi">
        <span class="adm-kpi-val">{{ $totalRequests }}</span>
        <span class="adm-kpi-label">Total Requests</span>
        <span class="adm-kpi-note">Filed in selected period</span>
    </div>
    <div class="adm-kpi accent-amber">
        <span class="adm-kpi-val">{{ $activeCount }}</span>
        <span class="adm-kpi-label">Active / In Process</span>
        <span class="adm-kpi-note">Submitted, Checking, Approved</span>
    </div>
    <div class="adm-kpi accent-green">
        <span class="adm-kpi-val">{{ $readyCount + $releasedCount }}</span>
        <span class="adm-kpi-label">Ready / Released</span>
        <span class="adm-kpi-note">{{ $readyCount }} waiting pickup · {{ $releasedCount }} claimed</span>
    </div>
    <div class="adm-kpi accent-red">
        <span class="adm-kpi-val">{{ $expiredCount + $rejectedCount }}</span>
        <span class="adm-kpi-label">Expired / Rejected</span>
        <span class="adm-kpi-note">{{ $expiredCount }} expired (14d) · {{ $rejectedCount }} rejected</span>
    </div>
</div>

<div class="adm-detail-layout adm-detail-equal">
    <div class="adm-card">
        <div class="adm-card-head">
            <h2 class="adm-card-title">Requests by Document Type</h2>
        </div>
        @php($maxCount = max(1, (int) $byType->max('requests_count')))
        @foreach($byType as $dt)
            <div class="adm-bar-row">
                <span>{{ $dt->name }}</span>
                <b>{{ $dt->requests_count }}</b>
            </div>
            <div class="adm-bar-track"><i class="adm-bar-fill" style="width:{{ ($dt->requests_count / $maxCount) * 100 }}%"></i></div>
        @endforeach
    </div>

    <div class="adm-card">
        <div class="adm-card-head">
            <h2 class="adm-card-title">Color-Coded Status Breakdown</h2>
        </div>
        @foreach(\App\Models\DocRequest::STATUSES as $st)
            @php($meta = \App\Models\DocRequest::statusMeta($st))
            <div class="adm-stat-row">
                <span class="pill sm {{ $meta['class'] }}">{{ $meta['label'] }}</span>
                <b>{{ $statusCounts[$st] ?? 0 }}</b>
            </div>
        @endforeach
        <div class="adm-stat-row">
            <span class="pill sm status-returned">Flagged for Review</span>
            <b>{{ $flaggedCount }}</b>
        </div>
    </div>
</div>
@endsection
