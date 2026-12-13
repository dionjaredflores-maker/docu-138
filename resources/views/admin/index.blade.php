@extends('layouts.app')

@section('title', 'Dashboard · DOCU-138 Staff')

@section('main')
@if(!auth()->user()->hasTotpEnabled())
    <div class="adm-banner">
        <span><strong>Security recommendation:</strong> Enable Google Authenticator (2FA) to protect your Barangay 138 account.</span>
        <a href="{{ route('admin.2fa.setup') }}" class="adm-btn adm-btn-primary adm-btn-sm">Set up 2FA</a>
    </div>
@endif

<div class="adm-page-head">
    <div>
        <h1 class="adm-title">Hello, {{ explode(' ', auth()->user()->name)[0] }}.</h1>
        <p class="adm-sub">Overview of document request queues and security alerts. Select any status card to open the filtered queue.</p>
    </div>
    <div class="adm-head-actions">
        <a href="{{ route('admin.requests') }}" class="adm-btn adm-btn-secondary">View All Requests</a>
        <a href="{{ route('admin.walkin') }}" class="adm-btn adm-btn-primary">+ Walk-In Request</a>
    </div>
</div>

<div class="adm-kpi-grid">
    <a href="{{ route('admin.requests', ['status' => 'Submitted']) }}" class="adm-kpi">
        <span class="adm-kpi-val">{{ $counts['Submitted'] ?? 0 }}</span>
        <span class="adm-kpi-label">New requests</span>
        <span class="adm-kpi-note">Waiting to be checked</span>
        <span class="adm-kpi-link">Open queue &rsaquo;</span>
    </a>

    <a href="{{ route('admin.requests', ['status' => 'Under Verification']) }}" class="adm-kpi accent-amber">
        <span class="adm-kpi-val">{{ ($counts['Under Verification'] ?? 0) + ($counts['Approved'] ?? 0) }}</span>
        <span class="adm-kpi-label">In progress</span>
        <span class="adm-kpi-note">Checking or preparing PDF</span>
        <span class="adm-kpi-link">Open queue &rsaquo;</span>
    </a>

    <a href="{{ route('admin.requests', ['status' => 'Ready for Release']) }}" class="adm-kpi accent-green">
        <span class="adm-kpi-val">{{ $counts['Ready for Release'] ?? 0 }}</span>
        <span class="adm-kpi-label">Ready for pickup</span>
        <span class="adm-kpi-note">Waiting for resident claim</span>
        <span class="adm-kpi-link">Open queue &rsaquo;</span>
    </a>

    <a href="{{ route('admin.requests', ['flagged' => 1]) }}" class="adm-kpi {{ $flaggedPendingCount > 0 ? 'accent-red' : '' }}">
        <span class="adm-kpi-val">{{ $flaggedPendingCount }}</span>
        <span class="adm-kpi-label">Flagged</span>
        <span class="adm-kpi-note">Security review needed</span>
        <span class="adm-kpi-link">Review flagged &rsaquo;</span>
    </a>
</div>

<div class="adm-card">
    <div class="adm-card-head">
        <h2 class="adm-card-title">Quick Actions</h2>
    </div>
    <div class="adm-quick-grid">
        <a href="{{ route('admin.requests') }}" class="adm-quick-card">
            <span class="adm-quick-icon">
                <img src="{{ asset('images/icons/nav-requests.svg') }}" alt="" width="20" height="20" aria-hidden="true">
            </span>
            <div>
                <strong>Manage Requests</strong>
                <small>Validate IDs, generate PDFs, and release</small>
            </div>
        </a>
        <a href="{{ route('admin.walkin') }}" class="adm-quick-card">
            <span class="adm-quick-icon">
                <img src="{{ asset('images/icons/nav-walkin.svg') }}" alt="" width="20" height="20" aria-hidden="true">
            </span>
            <div>
                <strong>Encode Walk-In</strong>
                <small>Register an in-person Barangay Hall request</small>
            </div>
        </a>
        <a href="{{ route('admin.security') }}" class="adm-quick-card">
            <span class="adm-quick-icon">
                <img src="{{ asset('images/icons/nav-security.svg') }}" alt="" width="20" height="20" aria-hidden="true">
            </span>
            <div>
                <strong>Security Monitor</strong>
                <small>Inspect blocked bots and anomaly alerts</small>
            </div>
        </a>
        @if(auth()->user()->isSuperAdmin())
            <a href="{{ route('admin.reports') }}" class="adm-quick-card">
                <span class="adm-quick-icon">
                    <img src="{{ asset('images/icons/nav-reports.svg') }}" alt="" width="20" height="20" aria-hidden="true">
                </span>
                <div>
                    <strong>Reports &amp; Exports</strong>
                    <small>View volume breakdown and download CSV</small>
                </div>
            </a>
        @endif
    </div>
</div>
@endsection
