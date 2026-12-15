<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\SecurityGuardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class GoogleAuthController extends Controller
{
    public function redirect(Request $r): RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('admin.index');
        }

        $clientId = trim((string) config('services.google.client_id'));
        $clientSecret = trim((string) config('services.google.client_secret'));

        if ($clientId === '' || $clientSecret === '') {
            return redirect()->route('admin.login')
                ->withErrors(['email' => 'Sign in with Google is not yet configured on this server. Please add GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET in environment settings or sign in with email and password.']);
        }

        $state = Str::random(40);
        session(['google_oauth_state' => $state]);

        $redirectUri = trim((string) config('services.google.redirect')) ?: route('admin.google.callback');

        $query = http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
            'access_type' => 'online',
        ]);

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?' . $query);
    }

    public function callback(Request $r, SecurityGuardService $guard): RedirectResponse
    {
        $expectedState = (string) session()->pull('google_oauth_state', '');
        $givenState = (string) $r->query('state', '');

        if ($expectedState === '' || ! hash_equals($expectedState, $givenState)) {
            return redirect()->route('admin.login')
                ->withErrors(['email' => 'Google sign-in session expired or failed verification. Please try again.']);
        }

        if ($r->filled('error')) {
            return redirect()->route('admin.login')
                ->withErrors(['email' => 'Google sign-in was cancelled or denied.']);
        }

        $code = (string) $r->query('code', '');
        if ($code === '') {
            return redirect()->route('admin.login')
                ->withErrors(['email' => 'Missing authorization code from Google. Please try again.']);
        }

        $clientId = trim((string) config('services.google.client_id'));
        $clientSecret = trim((string) config('services.google.client_secret'));
        $redirectUri = trim((string) config('services.google.redirect')) ?: route('admin.google.callback');

        try {
            $tokenRes = Http::asForm()
                ->timeout(10)
                ->post('https://oauth2.googleapis.com/token', [
                    'code' => $code,
                    'client_id' => $clientId,
                    'client_secret' => $clientSecret,
                    'redirect_uri' => $redirectUri,
                    'grant_type' => 'authorization_code',
                ]);

            if (! $tokenRes->successful() || ! $tokenRes->json('access_token')) {
                return redirect()->route('admin.login')
                    ->withErrors(['email' => 'Could not verify your Google account token. Please try again.']);
            }

            $userInfoRes = Http::withToken((string) $tokenRes->json('access_token'))
                ->timeout(10)
                ->get('https://openidconnect.googleapis.com/v1/userinfo');

            if (! $userInfoRes->successful()) {
                return redirect()->route('admin.login')
                    ->withErrors(['email' => 'Unable to retrieve your Google account profile.']);
            }

            $googleEmail = strtolower(trim((string) $userInfoRes->json('email', '')));
            $emailVerified = (bool) $userInfoRes->json('email_verified', false);

            if ($googleEmail === '' || ! $emailVerified) {
                return redirect()->route('admin.login')
                    ->withErrors(['email' => 'Your Google account email must be verified before signing in.']);
            }
        } catch (\Throwable) {
            return redirect()->route('admin.login')
                ->withErrors(['email' => 'Unable to reach Google sign-in right now. Please try email and password login.']);
        }

        $user = User::whereRaw('LOWER(email) = ?', [$googleEmail])
            ->where('is_active', true)
            ->first();

        if (! $user) {
            $guard->logSecurityEvent(
                'admin_google_unauthorized',
                'medium',
                "Unauthorized Google sign-in attempt by {$googleEmail}.",
                ['email' => $googleEmail],
                $r->ip(),
                $r->userAgent()
            );

            return redirect()->route('admin.login')
                ->withErrors(['email' => 'This Google account is not authorized as an active Barangay 138 Staff or Super Admin account.']);
        }

        if ($user->hasTotpEnabled()) {
            $r->session()->regenerate(true);
            session([
                '2fa_pending_user_id' => $user->id,
                '2fa_pending_remember' => true,
                '2fa_pending_expires' => now()->addMinutes(10)->timestamp,
                '2fa_attempts' => 0,
            ]);

            return redirect()->route('admin.2fa');
        }

        Auth::login($user, true);
        $r->session()->regenerate();

        return redirect()->intended(route('admin.index'));
    }
}
