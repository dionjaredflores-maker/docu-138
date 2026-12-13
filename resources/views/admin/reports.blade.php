@extends('layouts.app')

@section('title', 'Reports · DOCU-138')

@section('main')
<div class="admin-head">
    <div class="admin-head-main">
        <div class="page-back-row">
            @include('partials.back-button', ['href' => route('admin.index'), 'label' => 'Back to Dashboard'])
        </div>
        <div class="admin-head-title">
            <h1>Document Requests Report</h1>
            <p class="sub">Summary counts, status breakdown, and CSV export across Barangay 138.</p>
        </div>
    </div>
    <div class="admin-head-actions">
        <a href="{{ route('admin.audit') }}" class="btn alt sm">View Audit Log</a>
        <a href="{{ route('admin.reports.export') }}" class="btn sm">Export CSV</a>
    </div>
</div>

<div class="status-pills-bar" role="group" aria-label="Report period">
    @foreach(['all' => 'All Time', 'today' => 'Today', '7d' => 'Last 7 Days', '30d' => 'Last 30 Days'] as $key => $label)
        <a href="{{ route('admin.reports', ['range' => $key]) }}" aria-pressed="{{ $range === $key ? 'true' : 'false' }}">{{ $label }}</a>
    @endforeach
</div>

<div class="kpi-grid">
    <div class="admin-card kpi-card kpi-blue">
        <span class="kpi-num">{{ $totalRequests }}</span>
        <b>Total Requests</b>
        <small>Filed in selected period</small>
    </div>
    <div class="admin-card kpi-card kpi-amber">
        <span class="kpi-num">{{ $activeCount }}</span>
        <b>Active / In Process</b>
        <small>Submitted, Checking, Approved</small>
    </div>
    <div class="admin-card kpi-card kpi-green">
        <span class="kpi-num kpi-num-ok">{{ $readyCount + $releasedCount }}</span>
        <b>Ready / Released</b>
        <small>{{ $readyCount }} waiting pickup &middot; {{ $releasedCount }} claimed</small>
    </div>
    <div class="admin-card kpi-card kpi-red">
        <span class="kpi-num kpi-num-red">{{ $expiredCount + $rejectedCount }}</span>
        <b>Expired / Rejected</b>
        <small>{{ $expiredCount }} expired (14d) &middot; {{ $rejectedCount }} rejected</small>
    </div>
</div>

<div class="admin-detail-grid">
    <div class="admin-card">
        <h3 style="margin-bottom:14px">Requests by Document Type</h3>
        @php($maxCount = max(1, (int) $byType->max('requests_count')))
        @foreach($byType as $dt)
            <div class="bl"><span>{{ $dt->name }}</span><b>{{ $dt->requests_count }}</b></div>
            <div class="track2"><i style="width:{{ ($dt->requests_count / $maxCount) * 100 }}%"></i></div>
        @endforeach
    </div>

    <div class="admin-card">
        <h3 style="margin-bottom:14px">Color-Coded Status Breakdown</h3>
        <div class="status-breakdown">
            @foreach(\App\Models\DocRequest::STATUSES as $st)
                @php($meta = \App\Models\DocRequest::statusMeta($st))
                <div class="srow">
                    <span class="pill sm {{ $meta['class'] }}">{{ $meta['label'] }}</span>
                    <b>{{ $statusCounts[$st] ?? 0 }}</b>
                </div>
            @endforeach
            <div class="srow">
                <span class="pill sm status-returned">Flagged for Review</span>
                <b>{{ $flaggedCount }}</b>
            </div>
        </div>
    </div>
</div>
@endsection
