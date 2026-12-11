@extends('layouts.app')

@section('title', 'Reports & Audit · DOCU-138')

@section('main')
<div class="rt" style="margin-bottom:16px">
    <div>
        <h2>Reports &amp; Audit History</h2>
        <p class="sub" style="margin:4px 0 0">Total requests: {{ $totalRequests }} · Picked up: {{ $releasedCount }}</p>
    </div>
    <a href="{{ route('admin.audit.export') }}" class="btn sm">Export CSV</a>
</div>

@php($maxCount = max(1, (int) $byType->max('requests_count')))
<div class="card" style="margin-bottom:18px">
    <h3 style="margin-bottom:14px">Requests per document</h3>
    @foreach($byType as $dt)
        <div class="bl"><span>{{ $dt->name }}</span><b>{{ $dt->requests_count }}</b></div>
        <div class="track2"><i style="width:{{ ($dt->requests_count / $maxCount) * 100 }}%"></i></div>
    @endforeach
</div>

<div class="card">
    <h3 style="margin-bottom:12px">Activity history</h3>
    @forelse($logs as $log)
        <div class="srow">
            <div>
                <b>{{ $log->status }} · {{ $log->action }}</b>
                @if($log->note)<p class="sub">{{ $log->note }}</p>@endif
                <p class="sub">
                    by {{ $log->user->name ?? 'Resident' }}
                    @if($log->docRequest)
                        · <a href="{{ route('admin.show', $log->docRequest) }}">{{ $log->docRequest->reference_no }}</a> ({{ $log->docRequest->type?->name }})
                    @endif
                </p>
            </div>
            <span class="sub" style="white-space:nowrap;margin:0">{{ $log->created_at->format('M j, g:i A') }}</span>
        </div>
    @empty
        <p class="sub">No activity recorded yet.</p>
    @endforelse
</div>

<div style="margin-top:16px">
    {{ $logs->links() }}
</div>
@endsection
