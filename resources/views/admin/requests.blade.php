@extends('layouts.app')

@section('title', 'Requests · DOCU-138 Staff')

@section('main')
<div class="rt" style="margin-bottom:18px;align-items:center">
    <div>
        <h2>Resident Requests</h2>
        <p class="sub" style="margin:4px 0 0">Search, filter by color-coded status, and review resident document requests.</p>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap">
        <a href="{{ route('admin.walkin') }}" class="btn sm">+ Walk-In Request</a>
    </div>
</div>

<div class="card" style="margin-bottom:16px">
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

<div class="tabs" role="group" aria-label="Filter requests">
    <a href="{{ route('admin.requests') }}" aria-pressed="{{ !request('status') && !request('flagged') ? 'true' : 'false' }}">
        All ({{ $counts->sum() }})
    </a>
    @foreach(\App\Models\DocRequest::STATUSES as $s)
        <a href="{{ route('admin.requests', ['status' => $s]) }}" aria-pressed="{{ request('status') === $s ? 'true' : 'false' }}">
            {{ $s }} ({{ $counts[$s] ?? 0 }})
        </a>
    @endforeach
    <a href="{{ route('admin.requests', ['flagged' => 1]) }}" aria-pressed="{{ request()->boolean('flagged') ? 'true' : 'false' }}">
        Flagged ({{ $flaggedTotalCount }})
    </a>
</div>

@forelse($requests as $q)
    @php($meta = \App\Models\DocRequest::statusMeta($q->status))
    <article class="card rc">
        <div class="rt">
            <div>
                <h3>{{ $q->resident->fullName() }}</h3>
                <p>{{ $q->type->name }} <span class="sub">(Free)</span></p>
                <p class="sub" style="margin:2px 0 0">
                    {{ $q->reference_no }} · {{ $q->created_at->format('M j, Y') }}
                    · <b>{{ $q->timeFrameLabel() }}</b>
                    @if($q->walk_in) · Walk-in @endif
                </p>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap">
                <span class="pill {{ $meta['class'] }}">{{ $meta['label'] }}</span>
                @if($q->validated_at)<span class="pill status-ready">Validated</span>@endif
                @if($q->overdue())<span class="pill status-returned">Overdue</span>@endif
                @if($q->is_flagged)
                    <span class="pill {{ $q->flag_status === 'cleared' ? 'ok' : 'new' }}">
                        {{ strtoupper($q->flag_severity ?? 'FLAG') }} · {{ str_replace('_', ' ', $q->flag_status ?? 'pending') }}
                    </span>
                @endif
            </div>
        </div>
        <div class="ra">
            <a href="{{ route('admin.show', $q) }}" class="btn sm">See details &amp; validate</a>
        </div>
    </article>
@empty
    <div class="card empty">
        <p><b>No requests match this filter.</b></p>
        <p class="sub" style="margin-top:4px">Try choosing a different status tab or clearing your search.</p>
    </div>
@endforelse

<div style="margin-top:16px">
    {{ $requests->links() }}
</div>
@endsection
