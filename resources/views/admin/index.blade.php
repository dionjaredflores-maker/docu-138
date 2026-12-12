@extends('layouts.app')

@section('title', 'Dashboard · DOCU-138 Staff')

@section('main')
@if(!auth()->user()->hasTotpEnabled())
    <div class="alert alert-info" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
        <span><strong>Security tip:</strong> Enable Google Authenticator (2FA) on your staff account.</span>
        <a href="{{ route('admin.2fa.setup') }}" class="btn sm">Set up 2FA</a>
    </div>
@endif

<div class="rt" style="margin-bottom:18px;align-items:center">
    <div>
        <h2>Hello, {{ explode(' ', auth()->user()->name)[0] }}.</h2>
        <p class="sub" style="margin:4px 0 0">Select a status box below to open filtered resident requests.</p>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap">
        <a href="{{ route('admin.requests') }}" class="btn alt sm">View All Requests</a>
        <a href="{{ route('admin.walkin') }}" class="btn sm">+ Walk-In Request</a>
    </div>
</div>

<div class="counts">
    <a href="{{ route('admin.requests', ['status' => 'Submitted']) }}" class="card cnt">
        <span class="num">{{ $counts['Submitted'] ?? 0 }}</span>
        <b>New requests</b>
        <small>Waiting to be checked</small>
    </a>
    <a href="{{ route('admin.requests', ['status' => 'Under Verification']) }}" class="card cnt">
        <span class="num">{{ ($counts['Under Verification'] ?? 0) + ($counts['Approved'] ?? 0) }}</span>
        <b>In progress</b>
        <small>Checking or preparing PDF</small>
    </a>
    <a href="{{ route('admin.requests', ['status' => 'Ready for Release']) }}" class="card cnt">
        <span class="num" style="color:var(--status-ok-fg)">{{ $counts['Ready for Release'] ?? 0 }}</span>
        <b>Ready for pickup</b>
        <small>Waiting for resident</small>
    </a>
    <a href="{{ route('admin.requests', ['flagged' => 1]) }}" class="card cnt">
        <span class="num" style="color:{{ $flaggedPendingCount > 0 ? 'var(--red)' : 'var(--blue)' }}">{{ $flaggedPendingCount }}</span>
        <b>Flagged</b>
        <small>Security review needed</small>
    </a>
</div>
@endsection
