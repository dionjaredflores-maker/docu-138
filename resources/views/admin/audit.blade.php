@extends('layouts.app')

@section('title', 'Audit Log · iAppsTondo-MIS')

@section('main')
<div class="admin-head">
    <div class="admin-head-main">
        <div class="page-back-row">
            @include('partials.back-button', ['href' => route('admin.index'), 'label' => 'Back to Dashboard'])
        </div>
        <div class="admin-head-title">
            <h1>System Audit Log</h1>
            <p class="sub">Search and filter every resident submission, validation, status change, and release.</p>
        </div>
    </div>
    <div class="admin-head-actions">
        <a href="{{ route('admin.reports') }}" class="btn alt sm">Open Reports</a>
        <a href="{{ route('admin.audit.export') }}" class="btn sm">Export CSV</a>
    </div>
</div>

<div class="admin-card filter-card">
    <form method="get" action="{{ route('admin.audit') }}" class="audit-filter-grid">
        <div class="audit-span-full">
            <label for="audit_search">Search</label>
            <input id="audit_search" name="search" value="{{ request('search') }}" placeholder="Ref No., resident name, action, note...">
        </div>
        <div>
            <label for="audit_status">Status</label>
            <select id="audit_status" name="status">
                <option value="">All statuses</option>
                @foreach(\App\Models\DocRequest::STATUSES as $st)
                    <option value="{{ $st }}" @selected(request('status') === $st)>{{ $st }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="audit_actor">Actor / Staff</label>
            <select id="audit_actor" name="actor">
                <option value="">Everyone</option>
                <option value="resident" @selected(request('actor') === 'resident')>Resident / System</option>
                @foreach($staffUsers as $su)
                    <option value="{{ $su->id }}" @selected((string) request('actor') === (string) $su->id)>{{ $su->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="audit-span-full">
            <label for="audit_type">Document Type</label>
            <select id="audit_type" name="document_type_id">
                <option value="">All documents</option>
                @foreach($documentTypes as $dt)
                    <option value="{{ $dt->id }}" @selected((string) request('document_type_id') === (string) $dt->id)>{{ $dt->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="date_from">From Date</label>
            <input type="date" id="date_from" name="date_from" value="{{ request('date_from') }}">
        </div>
        <div>
            <label for="date_to">To Date</label>
            <input type="date" id="date_to" name="date_to" value="{{ request('date_to') }}">
        </div>
        <div class="filter-actions audit-filter-actions">
            <button type="submit" class="btn sm">Filter</button>
            @if(request()->hasAny(['search', 'status', 'actor', 'document_type_id', 'date_from', 'date_to']))
                <a href="{{ route('admin.audit') }}" class="btn alt sm">Reset</a>
            @endif
        </div>
    </form>
</div>

@if($logs->isEmpty())
    <div class="admin-card empty-state">
        <p><b>No activity matches this filter.</b></p>
        <p class="sub">Try adjusting the date range, status, or search keywords.</p>
    </div>
@else
    <div class="admin-card admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Timestamp</th>
                    <th>Status</th>
                    <th>Action &amp; Details</th>
                    <th>Actor</th>
                    <th>Request &amp; Resident</th>
                </tr>
            </thead>
            <tbody>
                @foreach($logs as $log)
                    @php($meta = \App\Models\DocRequest::statusMeta($log->status, 'en'))
                    <tr>
                        <td data-label="Timestamp" class="table-nowrap">
                            {{ $log->created_at?->format('M j, Y') }}
                            <div class="table-meta">{{ $log->created_at?->format('g:i A') }}</div>
                        </td>
                        <td data-label="Status">
                            <span class="pill sm {{ $meta['class'] }}">{{ $meta['label'] }}</span>
                        </td>
                        <td data-label="Action & Details">
                            <b>{{ $log->action }}</b>
                            @if($log->note)<div class="table-meta">{{ $log->note }}</div>@endif
                        </td>
                        <td data-label="Actor">
                            {{ $log->user->name ?? 'Resident / System' }}
                        </td>
                        <td data-label="Request & Resident">
                            @if($log->docRequest)
                                <a href="{{ route('admin.show', $log->docRequest) }}" class="ref-code">{{ $log->docRequest->reference_no }}</a>
                                @if($log->docRequest->resident)
                                    <div class="table-meta">{{ $log->docRequest->resident->fullName() }} &mdash; {{ $log->docRequest->type?->name }}</div>
                                @endif
                            @else
                                <span class="sub">&mdash;</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="admin-pagination-wrap">
        {{ $logs->links() }}
    </div>
@endif
@endsection
