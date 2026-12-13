@extends('layouts.app')

@section('title', 'Requests · DOCU-138 Staff')

@section('main')
<div class="adm-page-head">
    <div class="adm-head-left">
        @include('partials.back-button', ['href' => route('admin.index'), 'label' => 'Back to Dashboard'])
        <div>
            <h1 class="adm-title">Resident Requests</h1>
            <p class="adm-sub">Search, filter by status, verify applicant records, and issue certificates.</p>
        </div>
    </div>
    <div class="adm-head-actions">
        <a href="{{ route('admin.walkin') }}" class="adm-btn adm-btn-primary">+ Walk-In Request</a>
    </div>
</div>

<div class="adm-card adm-card-compact">
    <form method="get" action="{{ route('admin.requests') }}" class="adm-filter-grid">
        <div class="adm-field">
            <label for="search">Find a request</label>
            <input id="search" name="search" value="{{ request('search') }}" placeholder="Applicant name or reference number">
        </div>
        <div class="adm-field">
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
            <button type="submit" class="adm-btn adm-btn-primary">Filter</button>
            @if(request()->hasAny(['search', 'type', 'status', 'flagged']))
                <a href="{{ route('admin.requests') }}" class="adm-btn adm-btn-secondary">Reset</a>
            @endif
        </div>
    </form>
</div>

<div class="adm-pills" role="group" aria-label="Filter requests by status">
    <a href="{{ route('admin.requests') }}" class="adm-pill-tab" aria-pressed="{{ !request('status') && !request('flagged') ? 'true' : 'false' }}">
        All ({{ $counts->sum() }})
    </a>
    @foreach(\App\Models\DocRequest::STATUSES as $s)
        <a href="{{ route('admin.requests', ['status' => $s]) }}" class="adm-pill-tab" aria-pressed="{{ request('status') === $s ? 'true' : 'false' }}">
            {{ $s }} ({{ $counts[$s] ?? 0 }})
        </a>
    @endforeach
    <a href="{{ route('admin.requests', ['flagged' => 1]) }}" class="adm-pill-tab" aria-pressed="{{ request()->boolean('flagged') ? 'true' : 'false' }}">
        Flagged ({{ $flaggedTotalCount }})
    </a>
</div>

<div class="adm-card adm-card-table">
    @if($requests->isNotEmpty())
        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead>
                    <tr>
                        <th>Reference &amp; Applicant</th>
                        <th>Document</th>
                        <th>Status &amp; Verification</th>
                        <th>Filed &amp; Validity</th>
                        <th style="text-align:right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($requests as $q)
                        @php($meta = \App\Models\DocRequest::statusMeta($q->status))
                        <tr>
                            <td>
                                <span class="adm-code">{{ $q->reference_no }}</span>
                                <span class="adm-cell-main" style="margin-top:4px">{{ $q->resident->fullName() }}</span>
                                @if($q->walk_in)
                                    <span class="adm-cell-sub">Walk-in application</span>
                                @endif
                            </td>
                            <td>
                                <span class="adm-cell-main">{{ $q->type->name }}</span>
                                <span class="adm-cell-sub">Free of charge</span>
                            </td>
                            <td>
                                <div class="adm-badge-row">
                                    <span class="pill sm {{ $meta['class'] }}">{{ $meta['label'] }}</span>
                                    @if($q->validated_at)
                                        <span class="pill sm status-ready">Validated</span>
                                    @endif
                                    @if($q->overdue())
                                        <span class="pill sm status-returned">Overdue</span>
                                    @endif
                                    @if($q->is_flagged)
                                        <span class="pill sm {{ $q->flag_status === 'cleared' ? 'ok' : 'new' }}">
                                            {{ strtoupper($q->flag_severity ?? 'FLAG') }} · {{ str_replace('_', ' ', $q->flag_status ?? 'pending') }}
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <span class="adm-cell-main">{{ $q->created_at->format('M j, Y') }}</span>
                                <span class="adm-cell-sub">{{ $q->timeFrameLabel() }}</span>
                            </td>
                            <td>
                                <div class="adm-table-actions">
                                    <a href="{{ route('admin.show', $q) }}" class="adm-btn adm-btn-secondary adm-btn-sm">See details &amp; validate</a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="adm-empty">
            <b>No requests match this filter.</b>
            <p class="sub" style="margin:0">Try choosing a different status tab or clearing your search.</p>
        </div>
    @endif
</div>

{{ $requests->links() }}
@endsection
