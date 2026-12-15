<?php

use App\Http\Controllers\Admin\AdminController as A;
use App\Http\Controllers\Admin\GoogleAuthController as G;
use App\Http\Controllers\Admin\PasswordResetController as P;
use App\Http\Controllers\Admin\SuperAdminController as S;
use App\Http\Controllers\CaptchaController;
use App\Http\Controllers\RequestController;
use App\Http\Controllers\SatisfactionController;
use App\Http\Controllers\TrackController;
use App\Http\Middleware\SetLocale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

// Language switcher (Pure Tagalog <-> Pure English)
Route::get('/lang/{locale}', function (Request $request, string $locale) {
    if (! in_array($locale, SetLocale::SUPPORTED, true)) {
        $locale = 'tl';
    }
    $request->session()->put('app_locale', $locale);

    return redirect()->back(fallback: route('home'))
        ->withCookie(cookie('app_locale', $locale, 60 * 24 * 365, '/', null, $request->isSecure(), false, false, 'Lax'));
})->whereIn('locale', SetLocale::SUPPORTED)->name('lang.switch');

// Availability & health check endpoint
Route::get('/health', function () {
    $dbOk = true;
    try {
        DB::select('select 1');
    } catch (\Throwable) {
        $dbOk = false;
    }

    return response()->json([
        'status' => $dbOk ? 'ok' : 'degraded',
        'app' => 'iAppsTondo-MIS',
        'database' => $dbOk ? 'ok' : 'degraded',
        'timestamp' => now()->toIso8601String(),
    ], $dbOk ? 200 : 503);
})->name('health');

// Public routes
Route::get('/', [RequestController::class, 'home'])->name('home');
Route::get('/request', [RequestController::class, 'requestPage'])->name('request.index');
Route::post('/request', [RequestController::class, 'storeUnified'])
    ->name('request.store.unified')
    ->middleware('throttle:12,1');
Route::get('/request/{type}', [RequestController::class, 'create'])->name('request.create');
Route::post('/request/{type}', [RequestController::class, 'store'])
    ->name('request.store')
    ->middleware('throttle:12,1');
Route::get('/request-submitted', [RequestController::class, 'submitted'])->name('request.submitted');
Route::post('/satisfaction', [SatisfactionController::class, 'store'])
    ->name('satisfaction.store')
    ->middleware('throttle:10,1');

// Tracking routes (QR primary + optional Reference No. lookup)
Route::get('/track', [TrackController::class, 'form'])->name('track');
Route::get('/track/qr/{token}', [TrackController::class, 'showByQr'])->name('track.qr');
Route::post('/track', [TrackController::class, 'show'])
    ->name('track.show')
    ->middleware('throttle:10,1');
Route::post('/track/{req}/resubmit', [TrackController::class, 'resubmit'])
    ->name('track.resubmit')
    ->middleware('throttle:5,1');

// Security CAPTCHA routes
Route::get('/captcha/image', [CaptchaController::class, 'image'])->name('captcha.image');
Route::get('/captcha/refresh', [CaptchaController::class, 'refresh'])
    ->name('captcha.refresh')
    ->middleware('throttle:30,1');

// Admin & Staff routes
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [A::class, 'loginForm'])->name('login');
    Route::post('login', [A::class, 'login'])->middleware('throttle:8,1');
    Route::get('auth/google', [G::class, 'redirect'])->name('google.redirect');
    Route::get('auth/google/callback', [G::class, 'callback'])->name('google.callback');
    Route::get('2fa', [A::class, 'twoFactorForm'])->name('2fa');
    Route::post('2fa', [A::class, 'twoFactorVerify'])
        ->name('2fa.verify')
        ->middleware('throttle:8,1');

    // Forgot Password via 6-digit email verification code
    Route::get('forgot-password', [P::class, 'requestForm'])->name('password.request');
    Route::post('forgot-password', [P::class, 'sendCode'])
        ->name('password.send')
        ->middleware('throttle:5,1');
    Route::get('forgot-password/verify', [P::class, 'verifyForm'])->name('password.verify.form');
    Route::post('forgot-password/verify', [P::class, 'verifyCode'])
        ->name('password.verify')
        ->middleware('throttle:8,1');
    Route::post('forgot-password/resend', [P::class, 'resendCode'])
        ->name('password.resend')
        ->middleware('throttle:5,1');
    Route::get('forgot-password/reset', [P::class, 'resetForm'])->name('password.reset.form');
    Route::post('forgot-password/reset', [P::class, 'updatePassword'])
        ->name('password.update')
        ->middleware('throttle:8,1');

    Route::middleware(['auth', 'role:staff,super_admin'])->group(function () {
        Route::post('logout', [A::class, 'logout'])->name('logout');
        Route::get('/', [A::class, 'index'])->name('index');
        Route::get('requests', [A::class, 'requests'])->name('requests');
        Route::get('walk-in', [A::class, 'walkInForm'])->name('walkin');
        Route::post('walk-in', [A::class, 'walkInStore'])->name('walkin.store');
        Route::get('security', [A::class, 'securityIndex'])->name('security');
        Route::post('security/{flag}/review', [A::class, 'reviewFlag'])->name('security.review');

        // Google Authenticator 2FA management for signed-in staff
        Route::get('security-2fa', [A::class, 'twoFactorSetup'])->name('2fa.setup');
        Route::post('security-2fa/enable', [A::class, 'twoFactorEnable'])->name('2fa.enable');
        Route::post('security-2fa/disable', [A::class, 'twoFactorDisable'])->name('2fa.disable');

        Route::get('requests/{req}', [A::class, 'show'])->name('show');
        Route::get('attachments/{att}', [A::class, 'attachment'])->name('attachment');
        Route::post('requests/{req}/review', [A::class, 'review'])->name('review');
        Route::post('requests/{req}/verify', [A::class, 'verify'])->name('verify');
        Route::post('requests/{req}/extend', [A::class, 'extendValidity'])->name('extend');
        Route::post('requests/{req}/payment', [A::class, 'payment'])->name('payment');
        Route::get('requests/{req}/generate', [A::class, 'generate'])->name('generate');
        Route::post('requests/{req}/release', [A::class, 'release'])->name('release');

        // Super Admin only
        Route::middleware('role:super_admin')->group(function () {
            Route::get('documents', [S::class, 'documents'])->name('documents');
            Route::post('documents/{type}', [S::class, 'updateDocument'])->name('documents.update');
            Route::get('users', [S::class, 'users'])->name('users');
            Route::post('users', [S::class, 'storeUser'])->name('users.store');
            Route::post('users/{user}/email', [S::class, 'updateUserEmail'])->name('users.email');
            Route::post('users/{user}/toggle', [S::class, 'toggleUser'])->name('users.toggle');
            Route::post('users/{user}/reset-2fa', [S::class, 'resetUserTwoFactor'])->name('users.reset2fa');
            Route::get('reports', [S::class, 'reports'])->name('reports');
            Route::get('reports/export', [S::class, 'exportCsv'])->name('reports.export');
            Route::get('audit', [S::class, 'audit'])->name('audit');
            Route::get('audit/export', [S::class, 'exportCsv'])->name('audit.export');
        });
    });
});

Route::get('login', fn () => redirect()->route('admin.login'))->name('login');
