@extends('layouts.app')

@section('title', 'Reports · iAppsTondo-MIS')

@section('main')
<div class="admin-head">
    <div class="admin-head-main">
        <div class="page-back-row">
            @include('partials.back-button', ['href' => route('admin.index'), 'label' => 'Back to Dashboard'])
        </div>
        <div class="admin-head-title">
            <h1>Document Requests Report</h1>
            <p class="sub">Summary counts, status breakdown, client satisfaction ratings, and CSV export across Barangay 138, Balut, Tondo, Manila.</p>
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
                @php($meta = \App\Models\DocRequest::statusMeta($st, 'en'))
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

<div class="admin-card" style="margin-top:18px">
    <div class="card-head-row" style="margin-bottom:14px">
        <div>
            <h3>Client Satisfaction Ratings</h3>
            <p class="sub" style="margin:2px 0 0">Identified by the requested document name to protect resident privacy.</p>
        </div>
        <div class="sat-summary-pill">
            <strong>{{ number_format($satisfactionAvg ?? 0, 2) }} / 5.00</strong>
            <span>({{ $satisfactionCount ?? 0 }} ratings)</span>
        </div>
    </div>

    @if(empty($satisfactions) || $satisfactions->isEmpty())
        <p class="sub">No client satisfaction ratings submitted in this period yet.</p>
    @else
        <div class="admin-table-wrap" style="border:0;box-shadow:none;padding:0">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Rater (Document Requested)</th>
                        <th>Rating</th>
                        <th>Feedback</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($satisfactions as $sat)
                        <tr>
                            <td data-label="Rater (Document)"><b>{{ $sat->document_name }}</b></td>
                            <td data-label="Rating" class="sat-rating-cell">
                                <span class="sat-stars-inline" aria-label="{{ $sat->rating }} out of 5 stars">
                                    @for($i = 1; $i <= 5; $i++)
                                        <span class="{{ $i <= $sat->rating ? 'on' : '' }}">&#9733;</span>
                                    @endfor
                                </span>
                                <small class="sub" style="margin-left:4px">({{ $sat->rating }}/5)</small>
                            </td>
                            <td data-label="Feedback">{{ $sat->comment ?: 'No comment provided.' }}</td>
                            <td data-label="Date"><span class="table-meta">{{ $sat->created_at->format('M j, Y g:i A') }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
