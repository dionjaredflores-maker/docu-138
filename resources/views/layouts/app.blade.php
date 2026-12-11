<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="light">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'DOCU-138 · Barangay 138 document requests')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/docu138-icon.png') }}?v=2">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/docu138.css') }}?v=4">
</head>
<body @yield('body_attrs')>
<a class="skip-link" href="#main-content">Skip to main content</a>
<div id="offlineBar" class="offline-bar" role="alert" hidden>
    You appear to be offline. Your answers are saved on this device until your connection returns.
</div>

@auth
    <div class="dtop">
        <div class="wrap">
            <button type="button" id="staffBurger" class="burger dm" aria-expanded="false" aria-controls="staffSide">
                <span class="lines" aria-hidden="true"><i></i><i></i><i></i></span>
                <span id="staffBurgerText">Menu</span>
            </button>
            <div class="dwho">
                <a href="{{ route('home') }}" style="text-decoration:none;font-family:Poppins,sans-serif;font-weight:700;color:var(--blue)">
                    DOCU-<b style="color:var(--red)">138</b>
                </a>
                <span>·</span>
                <b>{{ auth()->user()->name }}</b>
                <span class="role {{ auth()->user()->isSuperAdmin() ? 'sa' : '' }}">
                    {{ auth()->user()->isSuperAdmin() ? 'Super Admin' : 'Admin' }}
                </span>
            </div>
            <form method="post" action="{{ route('admin.logout') }}" style="margin:0">
                @csrf
                <button type="submit" class="btn alt sm">Log out</button>
            </form>
        </div>
    </div>

    <div class="wrap dbody">
        <nav id="staffSide" class="dside" aria-label="Staff menu">
            <a href="{{ route('admin.index') }}" aria-current="{{ request()->routeIs('admin.index', 'admin.show') ? 'page' : 'false' }}">
                <span class="dnav-lbl">
                    <svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V3h6v1"/><path d="M9 11h6M9 15h6"/></svg>
                    <span>Requests</span>
                </span>
            </a>
            <a href="{{ route('admin.walkin') }}" aria-current="{{ request()->routeIs('admin.walkin*') ? 'page' : 'false' }}">
                <span class="dnav-lbl">
                    <svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    <span>Walk-In</span>
                </span>
            </a>
            <a href="{{ route('admin.security') }}" aria-current="{{ request()->routeIs('admin.security*') ? 'page' : 'false' }}">
                <span class="dnav-lbl">
                    <svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                    <span>Security</span>
                </span>
                @php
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
                @if($openFlags > 0)
                    <span class="pill new">{{ $openFlags }}</span>
                @endif
            </a>
            @if(auth()->user()->isSuperAdmin())
                <a href="{{ route('admin.documents') }}" aria-current="{{ request()->routeIs('admin.documents*') ? 'page' : 'false' }}">
                    <span class="dnav-lbl">
                        <svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>
                        <span>Documents</span>
                    </span>
                </a>
                <a href="{{ route('admin.users') }}" aria-current="{{ request()->routeIs('admin.users*') ? 'page' : 'false' }}">
                    <span class="dnav-lbl">
                        <svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.6 2.9-6 6.5-6s6.5 2.4 6.5 6"/><path d="M16 4.6a3.5 3.5 0 0 1 0 6.8"/><path d="M18 14.3c2 .7 3.5 2.6 3.5 5.7"/></svg>
                        <span>Staff</span>
                    </span>
                </a>
                <a href="{{ route('admin.audit') }}" aria-current="{{ request()->routeIs('admin.audit*') ? 'page' : 'false' }}">
                    <span class="dnav-lbl">
                        <svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 20V4"/><path d="M4 20h16"/><path d="M8 16v-5M12 16V7M16 16v-3"/></svg>
                        <span>Reports &amp; Audit</span>
                    </span>
                </a>
            @endif
        </nav>

        <div id="dmain" tabindex="-1">
            <span id="main-content"></span>
            @if(session('ok'))
                <div class="alert alert-ok" role="status">{{ session('ok') }}</div>
            @endif
            @yield('main')
        </div>
    </div>
@else
    <header>
        <div class="wrap bar">
            <a class="brand" href="{{ route('home') }}" aria-label="DOCU-138 home">
                <img class="mark" src="{{ asset('images/docu138-icon.png') }}?v=2" alt="DOCU-138">
                <span>DOCU-<b>138</b></span>
            </a>

            <button class="burger" id="burger" type="button" aria-expanded="false" aria-controls="menu">
                <span class="lines" aria-hidden="true"><i></i><i></i><i></i></span>
                <span id="burgerText">Menu</span>
            </button>

            <nav id="menu" aria-label="Main menu">
                <ul>
                    <li><a href="{{ route('home') }}#apply">Request a document</a></li>
                    <li><a href="{{ route('track') }}">Check my request</a></li>
                    <li><a href="{{ route('home') }}#charter">Citizen's Charter</a></li>
                    <li><a href="{{ route('home') }}#how">How it works</a></li>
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

    <footer>
        <div class="wrap">
            <div>
                <b id="secret" style="color:var(--ink);-webkit-user-select:none;user-select:none;cursor:default">DOCU - 138</b><br>
                Barangay 138 · Zone 12, District 1 · Balut, Tondo, Manila
            </div>
            <div style="text-align:right">
                <span>All barangay documents are free of charge.</span><br>
                <a href="{{ route('admin.login') }}" style="font-weight:600">Barangay Staff Login</a>
            </div>
        </div>
    </footer>
@endauth

<script src="{{ asset('js/docu138.js') }}?v=3"></script>
@stack('scripts')
</body>
</html>
