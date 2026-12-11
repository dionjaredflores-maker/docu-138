@extends('layouts.app')

@section('title', 'Reports · DOCU-138')

@section('main')
<div class="rt" style="margin-bottom:16px;align-items:center">
    <div>
        <h2>Document Requests Report</h2>
        <p class="sub" style="margin:4px 0 0">Summary counts, status breakdown, and CSV export across Barangay 138.</p>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap">
        <a href="{{ route('admin.audit') }}" class="btn alt sm">View Audit Log</a>
        <a href="{{ route('admin.reports.export') }}" class="btn sm">Export CSV</a>
    </div>
</div>

<div class="tabs" role="group" aria-label="Report period">
    @foreach(['all' => 'All Time', 'today' => 'Today', '7d' => 'Last 7 Days', '30d' => 'Last 30 Days'] as $key => $label)
        <a href="{{ route('admin.reports', ['range' => $key]) }}" aria-pressed="{{ $range === $key ? 'true' : 'false' }}">{{ $label }}</a>
    @endforeach
</div>

<div class="counts">
    <div class="card cnt"><span class="num">{{ $totalRequests }}</span><b>Total Requests</b><small>Filed in selected period</small></div>
    <div class="card cnt"><span class="num">{{ $activeCount }}</span><b>Active / In Process</b><small>Submitted, Checking, Approved</small></div>
    <div class="card cnt"><span class="num" style="color:var(--status-ok-fg)">{{ $readyCount + $releasedCount }}</span><b>Ready / Released</b><small>{{ $readyCount }} waiting pickup · {{ $releasedCount }} claimed</small></div>
    <div class="card cnt"><span class="num" style="color:var(--red)">{{ $expiredCount + $rejectedCount }}</span><b>Expired / Rejected</b><small>{{ $expiredCount }} expired (14d) · {{ $rejectedCount }} rejected</small></div>
</div>

<div class="admin-detail-grid">
    <div class="card">
        <h3 style="margin-bottom:14px">Requests by Document Type</h3>
        @php($maxCount = max(1, (int) $byType->max('requests_count')))
        @foreach($byType as $dt)
            <div class="bl"><span>{{ $dt->name }}</span><b>{{ $dt->requests_count }}</b></div>
            <div class="track2"><i style="width:{{ ($dt->requests_count / $maxCount) * 100 }}%"></i></div>
        @endforeach
    </div>

    <div class="card">
        <h3 style="margin-bottom:14px">Color-Coded Status Breakdown</h3>
        <div class="status-breakdown">
            @foreach(\App\Models\DocRequest::STATUSES as $st)
                @php($meta = \App\Models\DocRequest::statusMeta($st))
                <div class="srow">
                    <span class="pill {{ $meta['class'] }}">{{ $meta['label'] }}</span>
                    <b>{{ $statusCounts[$st] ?? 0 }}</b>
                </div>
            @endforeach
            <div class="srow">
                <span class="pill status-returned">Flagged for Review</span>
                <b>{{ $flaggedCount }}</b>
            </div>
        </div>
    </div>
</div>
@endsection
