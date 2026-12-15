@extends('layouts.app')

@section('title', 'Requests · iAppsTondo-MIS Staff')

@section('main')
<div class="admin-head">
    <div class="admin-head-main">
        <div class="page-back-row">
            @include('partials.back-button', ['href' => route('admin.index'), 'label' => 'Back to Dashboard'])
        </div>
        <div class="admin-head-title">
            <h1>Resident Requests</h1>
            <p class="sub">Active resident requests. Released and rejected requests are automatically removed from this list and archived in Reports &amp; Audit Log.</p>
        </div>
    </div>
    <div class="admin-head-actions">
        <a href="{{ route('admin.walkin') }}" class="btn sm">+ Walk-In Request</a>
    </div>
</div>

<div class="admin-card filter-card">
    <form method="get" action="{{ route('admin.requests') }}" class="admin-filter-bar">
        <div>
            <label for="search">Find a request</label>
            <input id="search" name="search" value="{{ request('search') }}" placeholder="Name or reference number">
        </div>
        <div>
            <label for="type">Document</label>
            <select id="type" name="type">
                <option value="">All documents</option>
                @foreach($documentTypes as $dt)
                    <option value="{{ $dt->id }}" @selected((string) request('type') === (string) $dt->id)>{{ $dt->name }}</option>
                @endforeach
            </select>
        </div>
        @if(request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
        @if(request()->boolean('flagged'))<input type="hidden" name="flagged" value="1">@endif
        <div class="filter-actions">
            <button type="submit" class="btn sm">Filter</button>
            @if(request()->hasAny(['search', 'type', 'status', 'flagged']))
                <a href="{{ route('admin.requests') }}" class="btn alt sm">Reset</a>
            @endif
        </div>
    </form>
</div>

<div class="status-pills-bar" role="group" aria-label="Filter requests">
    <a href="{{ route('admin.requests') }}" aria-pressed="{{ !request('status') && !request('flagged') ? 'true' : 'false' }}">
        All ({{ $counts->sum() }})
    </a>
    @foreach($queueStatuses as $s)
        <a href="{{ route('admin.requests', ['status' => $s]) }}" aria-pressed="{{ request('status') === $s ? 'true' : 'false' }}">
            {{ $s }} ({{ $counts[$s] ?? 0 }})
        </a>
    @endforeach
    <a href="{{ route('admin.requests', ['flagged' => 1]) }}" aria-pressed="{{ request()->boolean('flagged') ? 'true' : 'false' }}">
        Flagged ({{ $flaggedTotalCount }})
    </a>
</div>

@if($requests->isEmpty())
    <div class="admin-card empty-state">
        <p><b>No requests match this filter.</b></p>
        <p class="sub">Try choosing a different status tab or clearing your search.</p>
    </div>
@else
    <div class="admin-card admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Reference</th>
                    <th>Applicant</th>
                    <th>Document</th>
                    <th>Status &amp; Validity</th>
                    <th class="col-action">Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach($requests as $q)
                    @php($meta = \App\Models\DocRequest::statusMeta($q->status, 'en'))
                    <tr>
                        <td data-label="Reference">
                            <span class="ref-code">{{ $q->reference_no }}</span>
                            <div class="table-meta">
                                {{ $q->created_at->format('M j, Y') }}
                                @if($q->walk_in)
                                    <span class="pill sm status-neutral">Walk-in</span>
                                @endif
                            </div>
                        </td>
                        <td data-label="Applicant">
                            <b>{{ $q->resident->fullName() }}</b>
                            @if($q->is_flagged)
                                <div style="margin-top:4px">
                                    <span class="pill sm {{ $q->flag_status === 'cleared' ? 'ok' : 'new' }}">
                                        {{ strtoupper($q->flag_severity ?? 'FLAG') }} &middot; {{ str_replace('_', ' ', $q->flag_status ?? 'pending') }}
                                    </span>
                                </div>
                            @endif
                        </td>
                        <td data-label="Document">
                            <b>{{ $q->type->name }}</b>
                            <div class="table-meta">Free of Charge</div>
                        </td>
                        <td data-label="Status & Validity">
                            <div class="status-cell-pills">
                                <span class="pill sm {{ $meta['class'] }}">{{ $meta['label'] }}</span>
                                @if($q->validated_at)
                                    <span class="pill sm status-ready">Validated</span>
                                @endif
                                @if($q->overdue())
                                    <span class="pill sm status-returned">Overdue</span>
                                @endif
                            </div>
                            <div class="table-meta">{{ $q->timeFrameLabel() }}</div>
                        </td>
                        <td data-label="Action" class="col-action">
                            <a href="{{ route('admin.show', $q) }}" class="btn sm mobile-primary-btn">See details &amp; validate</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="admin-pagination-wrap">
        {{ $requests->links() }}
    </div>
@endif
@endsection
