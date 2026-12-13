@extends('layouts.app')

@section('title', 'Audit Log · DOCU-138')

@section('main')
<div class="adm-page-head">
    <div class="adm-head-left">
        @include('partials.back-button', ['href' => route('admin.index'), 'label' => 'Back to Dashboard'])
        <div>
            <h1 class="adm-title">System Audit Log</h1>
            <p class="adm-sub">Search and filter every resident submission, validation, status change, and physical release.</p>
        </div>
    </div>
    <div class="adm-head-actions">
        <a href="{{ route('admin.reports') }}" class="adm-btn adm-btn-secondary">Open Reports</a>
        <a href="{{ route('admin.audit.export') }}" class="adm-btn adm-btn-primary">Export CSV</a>
    </div>
</div>

<div class="adm-card adm-card-compact">
    <form method="get" action="{{ route('admin.audit') }}" class="adm-audit-grid">
        <div class="adm-field">
            <label for="audit_search">Search</label>
            <input id="audit_search" name="search" value="{{ request('search') }}" placeholder="Ref No., resident name, action, note...">
        </div>
        <div class="adm-field">
            <label for="audit_status">Status</label>
            <select id="audit_status" name="status">
                <option value="">All statuses</option>
                @foreach(\App\Models\DocRequest::STATUSES as $st)
                    <option value="{{ $st }}" @selected(request('status') === $st)>{{ $st }}</option>
                @endforeach
            </select>
        </div>
        <div class="adm-field">
            <label for="audit_actor">Actor / Staff</label>
            <select id="audit_actor" name="actor">
                <option value="">Everyone</option>
                <option value="resident" @selected(request('actor') === 'resident')>Resident / System</option>
                @foreach($staffUsers as $su)
                    <option value="{{ $su->id }}" @selected((string) request('actor') === (string) $su->id)>{{ $su->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="adm-field">
            <label for="audit_type">Document Type</label>
            <select id="audit_type" name="document_type_id">
                <option value="">All documents</option>
                @foreach($documentTypes as $dt)
                    <option value="{{ $dt->id }}" @selected((string) request('document_type_id') === (string) $dt->id)>{{ $dt->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="adm-field">
            <label for="date_from">From Date</label>
            <input type="date" id="date_from" name="date_from" value="{{ request('date_from') }}">
        </div>
        <div class="adm-field">
            <label for="date_to">To Date</label>
            <input type="date" id="date_to" name="date_to" value="{{ request('date_to') }}">
        </div>
        <div class="adm-audit-actions">
            @if(request()->hasAny(['search', 'status', 'actor', 'document_type_id', 'date_from', 'date_to']))
                <a href="{{ route('admin.audit') }}" class="adm-btn adm-btn-secondary">Reset</a>
            @endif
            <button type="submit" class="adm-btn adm-btn-primary">Filter</button>
        </div>
    </form>
</div>

<div class="adm-card adm-card-table">
    @if($logs->isNotEmpty())
        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead>
                    <tr>
                        <th>Timestamp</th>
                        <th>Status &amp; Action</th>
                        <th>Actor</th>
                        <th>Request &amp; Details</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($logs as $log)
                        @php($meta = \App\Models\DocRequest::statusMeta($log->status))
                        <tr>
                            <td style="white-space:nowrap">
                                <span class="adm-cell-main">{{ $log->created_at?->format('M j, Y') }}</span>
                                <span class="adm-cell-sub">{{ $log->created_at?->format('g:i A') }}</span>
                            </td>
                            <td>
                                <span class="pill sm {{ $meta['class'] }}">{{ $meta['label'] }}</span>
                                <span class="adm-cell-main" style="margin-top:4px">{{ $log->action }}</span>
                                @if($log->note)<span class="adm-cell-sub">{{ $log->note }}</span>@endif
                            </td>
                            <td>
                                <span class="adm-cell-main">{{ $log->user->name ?? 'Resident / System' }}</span>
                            </td>
                            <td>
                                @if($log->docRequest)
                                    <a href="{{ route('admin.show', $log->docRequest) }}" style="font-weight:700;text-decoration:none">{{ $log->docRequest->reference_no }}</a>
                                    @if($log->docRequest->resident)
                                        <span class="adm-cell-sub">{{ $log->docRequest->resident->fullName() }} — {{ $log->docRequest->type?->name }}</span>
                                    @endif
                                @else
                                    <span class="adm-cell-sub">—</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="adm-empty">
            <b>No activity matches this filter.</b>
            <p class="sub" style="margin:0">Adjust your search criteria or date range to view historical audit entries.</p>
        </div>
    @endif
</div>

{{ $logs->links() }}
@endsection
