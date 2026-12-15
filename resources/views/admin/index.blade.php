@extends('layouts.app')

@section('title', 'Dashboard · iAppsTondo-MIS Staff')

@section('main')
@php($isSuper = auth()->user()->isSuperAdmin())

@if(!auth()->user()->hasTotpEnabled())
    <div class="alert alert-info admin-tip-banner" role="region" aria-label="Security recommendation">
        <div>
            <strong>Security tip:</strong> Enable Google Authenticator (2FA) to protect your Barangay 138 account.
        </div>
        <a href="{{ route('admin.2fa.setup') }}" class="btn sm">Set up 2FA</a>
    </div>
@endif

<div class="admin-head">
    <div class="admin-head-title">
        <h1>Hello, {{ explode(' ', auth()->user()->name)[0] }}.</h1>
        <p class="sub">Select any status card below to jump directly to filtered resident requests.</p>
    </div>
    <div class="admin-head-actions">
        <a href="{{ route('admin.requests') }}" class="btn alt sm">View All Requests</a>
        <a href="{{ route('admin.walkin') }}" class="btn sm">+ Walk-In Request</a>
    </div>
</div>

<div class="kpi-grid">
    <a href="{{ route('admin.requests', ['status' => 'Submitted']) }}" class="admin-card kpi-card kpi-blue">
        <div class="kpi-top">
            <span class="kpi-ic">
                <img src="{{ asset('images/icons/nav-requests.svg') }}" alt="" width="20" height="20" aria-hidden="true">
            </span>
            <span class="kpi-cue">View queue &rarr;</span>
        </div>
        <span class="kpi-num">{{ $counts['Submitted'] ?? 0 }}</span>
        <b>New requests</b>
        <small>Waiting to be checked</small>
    </a>

    <a href="{{ route('admin.requests', ['status' => 'Under Verification']) }}" class="admin-card kpi-card kpi-amber">
        <div class="kpi-top">
            <span class="kpi-ic">
                <img src="{{ asset('images/icons/clock.svg') }}" alt="" width="20" height="20" aria-hidden="true">
            </span>
            <span class="kpi-cue">View queue &rarr;</span>
        </div>
        <span class="kpi-num">{{ ($counts['Under Verification'] ?? 0) + ($counts['Approved'] ?? 0) }}</span>
        <b>In progress</b>
        <small>Checking or preparing PDF</small>
    </a>

    <a href="{{ route('admin.requests', ['status' => 'Ready for Release']) }}" class="admin-card kpi-card kpi-green">
        <div class="kpi-top">
            <span class="kpi-ic">
                <img src="{{ asset('images/icons/shield-check.svg') }}" alt="" width="20" height="20" aria-hidden="true">
            </span>
            <span class="kpi-cue">View queue &rarr;</span>
        </div>
        <span class="kpi-num kpi-num-ok">{{ $counts['Ready for Release'] ?? 0 }}</span>
        <b>Ready for pickup</b>
        <small>Waiting for resident</small>
    </a>

    <a href="{{ route('admin.requests', ['flagged' => 1]) }}" class="admin-card kpi-card {{ $flaggedPendingCount > 0 ? 'kpi-red' : 'kpi-slate' }}">
        <div class="kpi-top">
            <span class="kpi-ic">
                <img src="{{ asset('images/icons/nav-security.svg') }}" alt="" width="20" height="20" aria-hidden="true">
            </span>
            <span class="kpi-cue">Review &rarr;</span>
        </div>
        <span class="kpi-num {{ $flaggedPendingCount > 0 ? 'kpi-num-red' : '' }}">{{ $flaggedPendingCount }}</span>
        <b>Flagged</b>
        <small>Security review needed</small>
    </a>
</div>

<section class="admin-section" aria-labelledby="quickActionsHeading">
    <div class="admin-section-head">
        <h2 id="quickActionsHeading">Quick Actions</h2>
        <p class="sub">Jump to everyday Barangay 138 workflows and controls.</p>
    </div>

    <div class="quick-grid">
        <a href="{{ route('admin.walkin') }}" class="admin-card quick-card">
            <span class="quick-ic">
                <img src="{{ asset('images/icons/nav-walkin.svg') }}" alt="" width="20" height="20" aria-hidden="true">
            </span>
            <div>
                <b>Encode Walk-In</b>
                <small>Log in-person requests at the hall desk</small>
            </div>
        </a>

        <a href="{{ route('admin.security') }}" class="admin-card quick-card">
            <span class="quick-ic">
                <img src="{{ asset('images/icons/nav-security.svg') }}" alt="" width="20" height="20" aria-hidden="true">
            </span>
            <div>
                <b>Security Monitor</b>
                <small>Inspect bot blocks and duplicate flags</small>
            </div>
        </a>

        <a href="{{ route('admin.2fa.setup') }}" class="admin-card quick-card">
            <span class="quick-ic">
                <img src="{{ asset('images/icons/nav-2fa.svg') }}" alt="" width="20" height="20" aria-hidden="true">
            </span>
            <div>
                <b>Authenticator 2FA</b>
                <small>Manage Google Authenticator &amp; recovery</small>
            </div>
        </a>

        @if($isSuper)
            <a href="{{ route('admin.documents') }}" class="admin-card quick-card">
                <span class="quick-ic">
                    <img src="{{ asset('images/icons/nav-documents.svg') }}" alt="" width="20" height="20" aria-hidden="true">
                </span>
                <div>
                    <b>Documents &amp; Charter</b>
                    <small>Update requirements and portal visibility</small>
                </div>
            </a>

            <a href="{{ route('admin.users') }}" class="admin-card quick-card">
                <span class="quick-ic">
                    <img src="{{ asset('images/icons/nav-staff.svg') }}" alt="" width="20" height="20" aria-hidden="true">
                </span>
                <div>
                    <b>Staff Accounts</b>
                    <small>Add staff, edit emails, or reset 2FA</small>
                </div>
            </a>

            <a href="{{ route('admin.reports') }}" class="admin-card quick-card">
                <span class="quick-ic">
                    <img src="{{ asset('images/icons/nav-reports.svg') }}" alt="" width="20" height="20" aria-hidden="true">
                </span>
                <div>
                    <b>Reports &amp; CSV</b>
                    <small>View volume trends and export data</small>
                </div>
            </a>

            <a href="{{ route('admin.audit') }}" class="admin-card quick-card">
                <span class="quick-ic">
                    <img src="{{ asset('images/icons/nav-audit.svg') }}" alt="" width="20" height="20" aria-hidden="true">
                </span>
                <div>
                    <b>Audit Log</b>
                    <small>Search and filter complete request history</small>
                </div>
            </a>
        @endif
    </div>
</section>
@endsection
