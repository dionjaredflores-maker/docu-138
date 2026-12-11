@extends('layouts.app')

@section('title', 'Audit Log · DOCU-138')

@section('main')
<div class="rt" style="margin-bottom:16px;align-items:center">
    <div>
        <h2>System Audit Log</h2>
        <p class="sub" style="margin:4px 0 0">Search and filter every resident submission, validation, status change, and release.</p>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap">
        <a href="{{ route('admin.reports') }}" class="btn alt sm">Open Reports</a>
        <a href="{{ route('admin.audit.export') }}" class="btn sm">Export CSV</a>
    </div>
</div>

<div class="card" style="margin-bottom:16px">
    <form method="get" action="{{ route('admin.audit') }}" class="audit-filter-grid">
        <div>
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
        <div>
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
        <div style="display:flex;gap:8px;align-items:end">
            <button type="submit" class="btn sm">Filter</button>
            @if(request()->hasAny(['search', 'status', 'actor', 'document_type_id', 'date_from', 'date_to']))
                <a href="{{ route('admin.audit') }}" class="btn alt sm">Reset</a>
            @endif
        </div>
    </form>
</div>

<div class="card">
    @forelse($logs as $log)
        @php($meta = \App\Models\DocRequest::statusMeta($log->status))
        <div class="srow">
            <div>
                <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-bottom:4px">
                    <span class="pill sm {{ $meta['class'] }}">{{ $meta['label'] }}</span>
                    <b>{{ $log->action }}</b>
                </div>
                @if($log->note)<p class="sub">{{ $log->note }}</p>@endif
                <p class="sub">
                    by <b>{{ $log->user->name ?? 'Resident / System' }}</b>
                    @if($log->docRequest)
                        · <a href="{{ route('admin.show', $log->docRequest) }}">{{ $log->docRequest->reference_no }}</a>
                        @if($log->docRequest->resident)
                            ({{ $log->docRequest->resident->fullName() }} — {{ $log->docRequest->type?->name }})
                        @endif
                    @endif
                </p>
            </div>
            <span class="sub" style="white-space:nowrap;margin:0">{{ $log->created_at?->format('M j, Y g:i A') }}</span>
        </div>
    @empty
        <p class="sub">No activity matches this filter.</p>
    @endforelse
</div>

<div style="margin-top:16px">
    {{ $logs->links() }}
</div>
@endsection
