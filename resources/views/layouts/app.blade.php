<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="light">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('ui.home_title'))</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/docu138-icon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/docu138.css') }}?v=31">
</head>
<body @auth class="is-admin" @endauth @yield('body_attrs')>
<a class="skip-link" href="#main-content">{{ __('ui.skip_to_content') }}</a>
<div id="offlineBar" class="offline-bar" role="alert" hidden>
    {{ __('ui.offline_bar') }}
</div>

@auth
    @php
        $authUser = auth()->user();
        $isSuper = $authUser->isSuperAdmin();
        $roleLabel = $isSuper ? 'Super Admin' : 'Admin';
        $displayName = trim((string) $authUser->name);
        $nameMatchesRole = strtolower($displayName) === strtolower($roleLabel);
        $nameParts = preg_split('/\s+/', $displayName, -1, PREG_SPLIT_NO_EMPTY) ?: ['B'];
        $initials = count($nameParts) >= 2
            ? strtoupper(substr($nameParts[0], 0, 1) . substr($nameParts[count($nameParts) - 1], 0, 1))
            : strtoupper(substr($nameParts[0], 0, 2));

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

    <div class="admin-shell">
        <div id="staffBackdrop" class="admin-backdrop" hidden></div>

        <aside id="staffSide" class="dside" aria-label="Staff navigation">
            <div class="dside-brand">
                <div>
                    <a class="brand" href="{{ route('admin.index') }}" aria-label="iAppsTondo-MIS Dashboard">
                        <img class="mark" src="{{ asset('images/docu138-icon.svg') }}" alt="" width="34" height="34" decoding="async">
                        <span>iAppsTondo-<b>MIS</b></span>
                    </a>
                    <small>Barangay 138, Balut, Tondo</small>
                </div>
                <button type="button" id="staffClose" class="dside-close" aria-label="Close menu">&times;</button>
            </div>

            <nav class="dside-nav" aria-label="Staff menu">
                <div class="dside-group">
                    <div class="dside-group-lbl">Operations</div>
                    <a href="{{ route('admin.index') }}" aria-current="{{ request()->routeIs('admin.index') ? 'page' : 'false' }}">
                        <span class="dnav-lbl">
                            <img class="ic" src="{{ asset('images/icons/nav-dashboard.svg') }}" alt="" width="20" height="20" decoding="async" aria-hidden="true">
                            <span>Dashboard</span>
                        </span>
                    </a>
                    <a href="{{ route('admin.requests') }}" aria-current="{{ request()->routeIs('admin.requests', 'admin.show') ? 'page' : 'false' }}">
                        <span class="dnav-lbl">
                            <img class="ic" src="{{ asset('images/icons/nav-requests.svg') }}" alt="" width="20" height="20" decoding="async" aria-hidden="true">
                            <span>Requests</span>
                        </span>
                    </a>
                    <a href="{{ route('admin.walkin') }}" aria-current="{{ request()->routeIs('admin.walkin*') ? 'page' : 'false' }}">
                        <span class="dnav-lbl">
                            <img class="ic" src="{{ asset('images/icons/nav-walkin.svg') }}" alt="" width="20" height="20" decoding="async" aria-hidden="true">
                            <span>Walk-In</span>
                        </span>
                    </a>
                </div>

                <div class="dside-group">
                    <div class="dside-group-lbl">Security &amp; Account</div>
                    <a href="{{ route('admin.security') }}" aria-current="{{ request()->routeIs('admin.security*') ? 'page' : 'false' }}">
                        <span class="dnav-lbl">
                            <img class="ic" src="{{ asset('images/icons/nav-security.svg') }}" alt="" width="20" height="20" decoding="async" aria-hidden="true">
                            <span>Security</span>
                        </span>
                        @if($openFlags > 0)
                            <span class="pill new sm">{{ $openFlags }}</span>
                        @endif
                    </a>
                    <a href="{{ route('admin.2fa.setup') }}" aria-current="{{ request()->routeIs('admin.2fa.*') ? 'page' : 'false' }}">
                        <span class="dnav-lbl">
                            <img class="ic" src="{{ asset('images/icons/nav-2fa.svg') }}" alt="" width="20" height="20" decoding="async" aria-hidden="true">
                            <span>Authenticator 2FA</span>
                        </span>
                        @if($authUser->hasTotpEnabled())
                            <span class="pill ok sm">On</span>
                        @endif
                    </a>
                </div>

                @if($isSuper)
                    <div class="dside-group">
                        <div class="dside-group-lbl">Administration</div>
                        <a href="{{ route('admin.documents') }}" aria-current="{{ request()->routeIs('admin.documents*') ? 'page' : 'false' }}">
                            <span class="dnav-lbl">
                                <img class="ic" src="{{ asset('images/icons/nav-documents.svg') }}" alt="" width="20" height="20" decoding="async" aria-hidden="true">
                                <span>Documents</span>
                            </span>
                        </a>
                        <a href="{{ route('admin.users') }}" aria-current="{{ request()->routeIs('admin.users*') ? 'page' : 'false' }}">
                            <span class="dnav-lbl">
                                <img class="ic" src="{{ asset('images/icons/nav-staff.svg') }}" alt="" width="20" height="20" decoding="async" aria-hidden="true">
                                <span>Staff</span>
                            </span>
                        </a>
                        <a href="{{ route('admin.reports') }}" aria-current="{{ request()->routeIs('admin.reports*') ? 'page' : 'false' }}">
                            <span class="dnav-lbl">
                                <img class="ic" src="{{ asset('images/icons/nav-reports.svg') }}" alt="" width="20" height="20" decoding="async" aria-hidden="true">
                                <span>Reports</span>
                            </span>
                        </a>
                        <a href="{{ route('admin.audit') }}" aria-current="{{ request()->routeIs('admin.audit*') ? 'page' : 'false' }}">
                            <span class="dnav-lbl">
                                <img class="ic" src="{{ asset('images/icons/nav-audit.svg') }}" alt="" width="20" height="20" decoding="async" aria-hidden="true">
                                <span>Audit Log</span>
                            </span>
                        </a>
                    </div>
                @endif
            </nav>

            <div class="dside-mobile-footer">
                <div class="dwho-pill dside-profile">
                    <span class="dwho-avatar" aria-hidden="true">{{ $initials }}</span>
                    <div class="dwho-meta">
                        <b>{{ $displayName }}</b>
                        <small>{{ $authUser->email }}</small>
                    </div>
                    <span class="role {{ $isSuper ? 'sa' : '' }}">{{ $roleLabel }}</span>
                </div>
                <a href="{{ route('home') }}" target="_blank" rel="noopener" class="btn alt sm" style="width:100%">View Public Portal &#8599;</a>
                <form method="post" action="{{ route('admin.logout') }}" style="margin:0">
                    @csrf
                    <button type="submit" class="btn alt red sm" style="width:100%">Log out</button>
                </form>
            </div>
        </aside>

        <div class="admin-workspace">
            <header class="dtop">
                <div class="dtop-inner">
                    <div class="dtop-left">
                        <button type="button" id="staffBurger" class="burger dm" aria-expanded="false" aria-controls="staffSide">
                            <span class="lines" aria-hidden="true"><i></i><i></i><i></i></span>
                            <span id="staffBurgerText">Menu</span>
                        </button>
                        <a class="brand dtop-mobile-brand" href="{{ route('admin.index') }}" aria-label="iAppsTondo-MIS Dashboard">
                            <img class="mark" src="{{ asset('images/docu138-icon.svg') }}" alt="" width="26" height="26" decoding="async">
                            <span>iAppsTondo-<b>MIS</b></span>
                        </a>
                        <span class="dtop-title">Barangay 138, Balut, Tondo &middot; {{ $isSuper ? 'Super Admin Portal' : 'Staff Portal' }}</span>
                        <a href="{{ route('home') }}" target="_blank" rel="noopener" class="dtop-portal-link">View Portal &#8599;</a>
                    </div>

                    <div class="dtop-right">
                        <div class="dwho-pill">
                            <span class="dwho-avatar" aria-hidden="true">{{ $initials }}</span>
                            <div class="dwho-meta">
                                <b>{{ $displayName }}</b>
                                @if($nameMatchesRole)
                                    <small>{{ $authUser->email }}</small>
                                @endif
                            </div>
                            <span class="role {{ $isSuper ? 'sa' : '' }}">{{ $roleLabel }}</span>
                        </div>
                        <form method="post" action="{{ route('admin.logout') }}" style="margin:0">
                            @csrf
                            <button type="submit" class="btn alt sm">Log out</button>
                        </form>
                    </div>
                </div>
            </header>

            <main id="dmain" class="admin-main" tabindex="-1">
                <div class="admin-container">
                    <span id="main-content"></span>
                    @if(session('ok'))
                        <div class="alert alert-ok" role="status">{{ session('ok') }}</div>
                    @endif
                    @yield('main')
                </div>
            </main>
        </div>
    </div>

    <div id="adminConfirmModal" class="doc-modal-backdrop" hidden role="dialog" aria-modal="true" aria-labelledby="adminConfirmTitle">
        <div class="doc-modal">
            <h3 id="adminConfirmTitle">Confirm action</h3>
            <p id="adminConfirmText" class="sub" style="margin:8px 0 0"></p>
            <div class="doc-modal-actions">
                <button type="button" class="btn alt" id="adminConfirmCancel">Cancel</button>
                <button type="button" class="btn red" id="adminConfirmOk">Confirm</button>
            </div>
        </div>
    </div>
@else
    @php
        $curLoc = app()->getLocale();
    @endphp
    <header>
        <div class="wrap bar">
            <a class="brand" href="{{ route('home') }}" aria-label="iAppsTondo-MIS">
                <img class="mark" src="{{ asset('images/docu138-icon.svg') }}" alt="iAppsTondo-MIS" width="38" height="38" decoding="async">
                <span>iAppsTondo-<b>MIS</b></span>
            </a>

            <button class="burger" id="burger" type="button" aria-expanded="false" aria-controls="menu">
                <span class="lines" aria-hidden="true"><i></i><i></i><i></i></span>
                <span id="burgerText">{{ __('ui.nav_menu') }}</span>
            </button>

            <nav id="menu" aria-label="Main menu">
                <ul>
                    <li><a href="{{ route('request.index') }}" class="{{ request()->routeIs('request.*') ? 'active' : '' }}">{{ __('ui.nav_request') }}</a></li>
                    <li><a href="{{ route('track') }}" class="{{ request()->routeIs('track*') ? 'active' : '' }}">{{ __('ui.nav_track') }}</a></li>
                    <li><a href="{{ route('home') }}#how">{{ __('ui.nav_how') }}</a></li>
                    <li class="nav-lang-item">
                        <span class="nav-lang-label">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="10"/>
                                <line x1="2" y1="12" x2="22" y2="12"/>
                                <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>
                            </svg>
                            <span>{{ __('ui.lang_label') }}</span>
                        </span>
                        <div class="lang-switch" role="group" aria-label="{{ __('ui.lang_label') }}">
                            <a href="{{ route('lang.switch', 'tl') }}" class="lang-opt {{ $curLoc === 'tl' ? 'is-active' : '' }}" aria-current="{{ $curLoc === 'tl' ? 'true' : 'false' }}">{{ __('ui.lang_tl') }}</a>
                            <a href="{{ route('lang.switch', 'en') }}" class="lang-opt {{ $curLoc === 'en' ? 'is-active' : '' }}" aria-current="{{ $curLoc === 'en' ? 'true' : 'false' }}">{{ __('ui.lang_en') }}</a>
                        </div>
                    </li>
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
                <div class="alert alert-err" role="alert"><strong>{{ __('ui.check_first') }}</strong> {{ $securityError }}</div>
            </div>
        @endif

        @yield('main')
    </main>

    <footer class="site-footer">
        <div class="wrap footer-grid">
            <div class="footer-brand">
                <div class="footer-logo">
                    <img class="mark" src="{{ asset('images/docu138-icon.svg') }}" alt="" width="30" height="30" decoding="async" aria-hidden="true">
                    <b id="secret">iAppsTondo-<span>MIS</span></b>
                </div>
                <p>{{ __('ui.footer_desc') }}</p>
            </div>

            <div class="footer-col">
                <h4>{{ __('ui.footer_quick_links') }}</h4>
                <ul>
                    <li><a href="{{ route('request.index') }}">{{ __('ui.footer_link_request') }}</a></li>
                    <li><a href="{{ route('track') }}">{{ __('ui.footer_link_track') }}</a></li>
                    <li><a href="{{ route('home') }}#how">{{ __('ui.footer_link_how') }}</a></li>
                </ul>
            </div>

            <div class="footer-col">
                <h4>{{ __('ui.footer_hall') }}</h4>
                <p>{{ __('ui.footer_hours') }}</p>
                <p>{{ __('ui.footer_free') }}</p>
                <p class="footer-staff"><a href="{{ route('admin.login') }}">{{ __('ui.footer_staff_login') }}</a></p>
            </div>
        </div>
        <div class="footer-bottom">
            <div class="wrap footer-bottom-inner">
                <span>&copy; {{ date('Y') }} {{ __('ui.barangay_full') }} &middot; iAppsTondo-MIS</span>
                <span>{{ __('ui.footer_privacy') }}</span>
            </div>
        </div>
    </footer>
@endauth

@php
    $jsI18n = array_merge(__('ui.js'), [
        'locale' => app()->getLocale(),
        'nav_menu' => __('ui.nav_menu'),
        'nav_close' => __('ui.nav_close'),
        'digits_label' => __('ui.digits_label'),
        'captcha_loading' => __('ui.captcha_loading'),
        'copied' => __('ui.copied'),
        'open_camera' => __('ui.open_camera'),
        'close_camera' => __('ui.close_camera'),
        'step_labels' => [
            __('ui.step_label_1'),
            __('ui.step_label_2'),
            __('ui.step_label_3'),
        ],
        'sex_legend' => __('ui.sex_legend'),
        'bday_sex_legend' => __('ui.bday_sex_legend'),
        'full_name_legend' => __('ui.full_name_legend'),
        'owner_name_legend' => __('ui.owner_name_legend'),
        'rep_name_legend' => __('ui.rep_name_legend'),
        'sec_purpose' => __('ui.sec_purpose'),
        'sec_business' => __('ui.sec_business'),
        'sec_building' => __('ui.sec_building'),
        'sec_closure' => __('ui.sec_closure'),
        'sec_jobseeker' => __('ui.sec_jobseeker'),
        'btn_sending' => __('ui.btn_sending'),
        'none' => __('ui.none'),
        'sat_labels' => __('ui.sat_labels'),
        'sat_err_star' => __('ui.sat_err_star'),
        'sat_thanks' => __('ui.sat_thanks'),
    ]);
@endphp
<script>window.IAPPSTONDO_I18N = @json($jsI18n);</script>
<script src="{{ asset('js/docu138.js') }}?v=15" defer></script>
@stack('scripts')
</body>
</html>
