<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="light">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'DOCU-138 · Barangay 138 document requests')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/docu138-icon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/docu138.css') }}?v=25">
</head>
<body @auth class="admin-shell" @endauth @yield('body_attrs')>
<a class="skip-link" href="#main-content">Skip to main content</a>
<div id="offlineBar" class="offline-bar" role="alert" hidden>
    Nawalan ka ng internet — naka-save sa device mo ang form mo hanggang bumalik ang signal.
</div>

@auth
    @php
        $authUser = auth()->user();
        $isSuper = $authUser->isSuperAdmin();
        $initial = strtoupper(mb_substr(trim($authUser->name), 0, 1)) ?: 'A';
        try {
            $openFlags = \Illuminate\Support\Facades\Cache::remember(
                'docu138:open_flags_count',
                60,
                fn () => \App\Models\SecurityFlag::where('status', 'pending_review')->count()
            );
        } catch (\Throwable) {
            $openFlags = 0;
        }
    @endphp

    <header class="adm-topbar">
        <div class="adm-topbar-inner">
            <div class="adm-topbar-left">
                <button type="button" id="staffBurger" class="adm-burger" aria-expanded="false" aria-controls="staffSide">
                    <span class="lines" aria-hidden="true"><i></i><i></i><i></i></span>
                    <span id="staffBurgerText">Menu</span>
                </button>
                <a href="{{ route('admin.index') }}" class="adm-brand" aria-label="DOCU-138 Dashboard">
                    <img src="{{ asset('images/docu138-icon.svg') }}" alt="" width="28" height="28" decoding="async">
                    <span>DOCU-<b>138</b></span>
                </a>
                <span class="adm-brand-divider" aria-hidden="true"></span>
                <span class="adm-portal-name">{{ $isSuper ? 'Super Admin Portal' : 'Barangay Staff Portal' }}</span>
            </div>

            <div class="adm-topbar-right">
                <div class="adm-user">
                    <span class="adm-avatar {{ $isSuper ? 'sa' : '' }}" aria-hidden="true">{{ $initial }}</span>
                    <div class="adm-user-meta">
                        <span class="adm-user-name">{{ $authUser->name }}</span>
                        <span class="adm-role {{ $isSuper ? 'adm-role-sa' : '' }}">
                            {{ $isSuper ? 'Super Admin' : 'Admin' }}
                        </span>
                    </div>
                </div>
                <form method="post" action="{{ route('admin.logout') }}" style="margin:0">
                    @csrf
                    <button type="submit" class="adm-btn adm-btn-ghost adm-btn-sm">Log out</button>
                </form>
            </div>
        </div>
    </header>

    <div class="adm-layout">
        <div id="staffBackdrop" class="adm-backdrop" aria-hidden="true"></div>
        <nav id="staffSide" class="adm-sidebar" aria-label="Staff navigation">
            <div class="adm-nav-group">
                <div class="adm-nav-label">Operations</div>
                <a href="{{ route('admin.index') }}" class="adm-nav-link" aria-current="{{ request()->routeIs('admin.index') ? 'page' : 'false' }}">
                    <span class="adm-nav-lbl">
                        <img class="ic" src="{{ asset('images/icons/nav-dashboard.svg') }}" alt="" width="18" height="18" decoding="async" aria-hidden="true">
                        <span>Dashboard</span>
                    </span>
                </a>
                <a href="{{ route('admin.requests') }}" class="adm-nav-link" aria-current="{{ request()->routeIs('admin.requests', 'admin.show') ? 'page' : 'false' }}">
                    <span class="adm-nav-lbl">
                        <img class="ic" src="{{ asset('images/icons/nav-requests.svg') }}" alt="" width="18" height="18" decoding="async" aria-hidden="true">
                        <span>Requests</span>
                    </span>
                </a>
                <a href="{{ route('admin.walkin') }}" class="adm-nav-link" aria-current="{{ request()->routeIs('admin.walkin*') ? 'page' : 'false' }}">
                    <span class="adm-nav-lbl">
                        <img class="ic" src="{{ asset('images/icons/nav-walkin.svg') }}" alt="" width="18" height="18" decoding="async" aria-hidden="true">
                        <span>Walk-In</span>
                    </span>
                </a>
            </div>

            <div class="adm-nav-group">
                <div class="adm-nav-label">Security</div>
                <a href="{{ route('admin.security') }}" class="adm-nav-link" aria-current="{{ request()->routeIs('admin.security*') ? 'page' : 'false' }}">
                    <span class="adm-nav-lbl">
                        <img class="ic" src="{{ asset('images/icons/nav-security.svg') }}" alt="" width="18" height="18" decoding="async" aria-hidden="true">
                        <span>Security</span>
                    </span>
                    @if($openFlags > 0)
                        <span class="adm-nav-badge danger">{{ $openFlags }}</span>
                    @endif
                </a>
                <a href="{{ route('admin.2fa.setup') }}" class="adm-nav-link" aria-current="{{ request()->routeIs('admin.2fa.*') ? 'page' : 'false' }}">
                    <span class="adm-nav-lbl">
                        <img class="ic" src="{{ asset('images/icons/nav-2fa.svg') }}" alt="" width="18" height="18" decoding="async" aria-hidden="true">
                        <span>Authenticator 2FA</span>
                    </span>
                    @if($authUser->hasTotpEnabled())
                        <span class="adm-nav-badge ok">On</span>
                    @endif
                </a>
            </div>

            @if($isSuper)
                <div class="adm-nav-group">
                    <div class="adm-nav-label">Administration</div>
                    <a href="{{ route('admin.documents') }}" class="adm-nav-link" aria-current="{{ request()->routeIs('admin.documents*') ? 'page' : 'false' }}">
                        <span class="adm-nav-lbl">
                            <img class="ic" src="{{ asset('images/icons/nav-documents.svg') }}" alt="" width="18" height="18" decoding="async" aria-hidden="true">
                            <span>Documents</span>
                        </span>
                    </a>
                    <a href="{{ route('admin.users') }}" class="adm-nav-link" aria-current="{{ request()->routeIs('admin.users*') ? 'page' : 'false' }}">
                        <span class="adm-nav-lbl">
                            <img class="ic" src="{{ asset('images/icons/nav-staff.svg') }}" alt="" width="18" height="18" decoding="async" aria-hidden="true">
                            <span>Staff</span>
                        </span>
                    </a>
                    <a href="{{ route('admin.reports') }}" class="adm-nav-link" aria-current="{{ request()->routeIs('admin.reports*') ? 'page' : 'false' }}">
                        <span class="adm-nav-lbl">
                            <img class="ic" src="{{ asset('images/icons/nav-reports.svg') }}" alt="" width="18" height="18" decoding="async" aria-hidden="true">
                            <span>Reports</span>
                        </span>
                    </a>
                    <a href="{{ route('admin.audit') }}" class="adm-nav-link" aria-current="{{ request()->routeIs('admin.audit*') ? 'page' : 'false' }}">
                        <span class="adm-nav-lbl">
                            <img class="ic" src="{{ asset('images/icons/nav-audit.svg') }}" alt="" width="18" height="18" decoding="async" aria-hidden="true">
                            <span>Audit Log</span>
                        </span>
                    </a>
                </div>
            @endif
        </nav>

        <main id="dmain" class="adm-main" tabindex="-1">
            <div class="adm-container">
                <span id="main-content"></span>
                @if(session('ok'))
                    <div class="alert alert-ok" role="status">{{ session('ok') }}</div>
                @endif
                @yield('main')
            </div>
        </main>
    </div>

    <div id="admConfirmModal" class="doc-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="admConfirmTitle" hidden>
        <div class="doc-modal">
            <div class="doc-modal-icon">
                <img src="{{ asset('images/icons/shield-check.svg') }}" alt="" width="28" height="28" aria-hidden="true">
            </div>
            <h3 id="admConfirmTitle">Confirm action</h3>
            <p id="admConfirmMsg" class="sub" style="margin:8px 0 0"></p>
            <div class="doc-modal-actions">
                <button type="button" id="admConfirmCancel" class="adm-btn adm-btn-secondary">Cancel</button>
                <button type="button" id="admConfirmOk" class="adm-btn adm-btn-primary">Confirm</button>
            </div>
        </div>
    </div>
@else
    <header>
        <div class="wrap bar">
            <a class="brand" href="{{ route('home') }}" aria-label="DOCU-138 home">
                <img class="mark" src="{{ asset('images/docu138-icon.svg') }}" alt="DOCU-138" width="38" height="38" decoding="async">
                <span>DOCU-<b>138</b></span>
            </a>

            <button class="burger" id="burger" type="button" aria-expanded="false" aria-controls="menu">
                <span class="lines" aria-hidden="true"><i></i><i></i><i></i></span>
                <span id="burgerText">Menu</span>
            </button>

            <nav id="menu" aria-label="Main menu">
                <ul>
                    <li><a href="{{ route('request.index') }}" class="{{ request()->routeIs('request.*') ? 'active' : '' }}">Mag-request</a></li>
                    <li><a href="{{ route('track') }}" class="{{ request()->routeIs('track*') ? 'active' : '' }}">Track Request</a></li>
                    <li><a href="{{ route('home') }}#how">Paano Gamitin</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main id="main-content" tabindex="-1">
        @if(session('ok') && !request()->routeIs('home'))
            <div class="wrap" style="padding-top:20px">
                <div class="alert alert-ok" role="status">{{ session('ok') }}</div>
            </div>
        @endif

        @if(!empty($securityError) && !request()->routeIs('home'))
            <div class="wrap" style="padding-top:20px">
                <div class="alert alert-err" role="alert"><strong>Please check this first:</strong> {{ $securityError }}</div>
            </div>
        @endif

        @yield('main')
    </main>

    <footer class="site-footer">
        <div class="wrap footer-grid">
            <div class="footer-brand">
                <div class="footer-logo">
                    <img class="mark" src="{{ asset('images/docu138-icon.svg') }}" alt="" width="30" height="30" decoding="async" aria-hidden="true">
                    <b id="secret">DOCU-<span>138</span></b>
                </div>
                <p>Official online document request at QR tracking portal ng Barangay 138, Zone 12, District 1, Balut, Tondo, Manila.</p>
            </div>

            <div class="footer-col">
                <h4>Quick Links</h4>
                <ul>
                    <li><a href="{{ route('request.index') }}">Mag-request ng dokumento</a></li>
                    <li><a href="{{ route('track') }}">I-track ang request (QR / Ref No.)</a></li>
                    <li><a href="{{ route('home') }}#how">Paano gamitin</a></li>
                </ul>
            </div>

            <div class="footer-col">
                <h4>Barangay Hall</h4>
                <p>Mon–Fri, 8:00 AM – 5:00 PM</p>
                <p>Libre lahat ng barangay documents.</p>
                <p class="footer-staff"><a href="{{ route('admin.login') }}">Barangay Staff Login</a></p>
            </div>
        </div>
        <div class="footer-bottom">
            <div class="wrap footer-bottom-inner">
                <span>&copy; {{ date('Y') }} Barangay 138 · DOCU-138</span>
                <span>Libreng Serbisyo · Data Privacy Act (RA 10173)</span>
            </div>
        </div>
    </footer>
@endauth

<script src="{{ asset('js/docu138.js') }}?v=11" defer></script>
@stack('scripts')
</body>
</html>
