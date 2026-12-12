@extends('layouts.app')

@section('title', 'Security Flags · DOCU-138')

@section('main')
<div class="rt" style="margin-bottom:16px;align-items:center">
    <div>
        <h2>Security &amp; Malicious Activity Monitor</h2>
        <p class="sub" style="margin:4px 0 0">Bot blocks, suspicious inputs, burst submissions, and duplicate flags.</p>
    </div>
    <a href="{{ route('admin.requests') }}" class="btn alt sm">Back to requests</a>
</div>

<div class="counts">
    <div class="card cnt"><span class="num" style="color:var(--red)">{{ $stats['pending'] }}</span><b>Pending Review</b><small>Needs staff check</small></div>
    <div class="card cnt"><span class="num">{{ $stats['high'] }}</span><b>High Severity</b><small>Blocked or burst bots</small></div>
    <div class="card cnt"><span class="num">{{ $stats['cleared'] }}</span><b>Cleared</b><small>Verified legitimate</small></div>
    <div class="card cnt"><span class="num">{{ $stats['confirmed'] }}</span><b>Confirmed</b><small>Malicious / abusive</small></div>
</div>

<div class="card" style="margin-bottom:16px">
    <form method="get" action="{{ route('admin.security') }}" class="admin-filter-bar">
        <div>
            <label for="severity">Severity</label>
            <select id="severity" name="severity">
                <option value="">All severities</option>
                <option value="high" @selected(request('severity') === 'high')>High</option>
                <option value="medium" @selected(request('severity') === 'medium')>Medium</option>
                <option value="low" @selected(request('severity') === 'low')>Low</option>
            </select>
        </div>
        <div>
            <label for="status">Review Status</label>
            <select id="status" name="status">
                <option value="">All statuses</option>
                <option value="pending_review" @selected(request('status') === 'pending_review')>Pending Review</option>
                <option value="cleared" @selected(request('status') === 'cleared')>Cleared</option>
                <option value="confirmed_malicious" @selected(request('status') === 'confirmed_malicious')>Confirmed Malicious</option>
            </select>
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn sm">Filter</button>
            @if(request()->hasAny(['severity', 'status', 'event_type']))
                <a href="{{ route('admin.security') }}" class="btn alt sm">Reset</a>
            @endif
        </div>
    </form>
</div>

@forelse($flags as $flag)
    <article class="card rc">
        <div class="rt">
            <div>
                <h3><code>{{ $flag->event_type }}</code></h3>
                <p style="margin-top:4px">{{ $flag->reason }}</p>
                <p class="sub" style="margin-top:4px">
                    {{ $flag->created_at->format('M j, Y g:i A') }}
                    @if($flag->docRequest)
                        · <a href="{{ route('admin.show', $flag->docRequest) }}">{{ $flag->docRequest->reference_no }}</a> ({{ $flag->docRequest->type?->name }})
                    @else
                        · Blocked before submission
                    @endif
                </p>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap">
                <span class="pill {{ $flag->severity === 'high' ? 'new' : ($flag->severity === 'medium' ? 'medium' : '') }}">{{ strtoupper($flag->severity) }}</span>
                <span class="pill {{ $flag->status === 'cleared' ? 'ok' : ($flag->status === 'confirmed_malicious' ? 'new' : '') }}">
                    {{ str_replace('_', ' ', ucfirst($flag->status)) }}
                </span>
            </div>
        </div>
        @if($flag->status === 'pending_review')
            <form method="post" action="{{ route('admin.security.review', $flag) }}" class="ra">
                @csrf
                <button type="submit" name="decision" value="cleared" class="btn alt sm">Clear</button>
                <button type="submit" name="decision" value="confirmed_malicious" class="btn red sm" data-confirm="Confirm this event as malicious or abusive?">Confirm malicious</button>
            </form>
        @endif
    </article>
@empty
    <div class="card empty">
        <p><b>No security flags recorded.</b></p>
    </div>
@endforelse

<div style="margin-top:16px">
    {{ $flags->links() }}
</div>
@endsection
