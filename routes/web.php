<?php

use App\Http\Controllers\Admin\AdminController as A;
use App\Http\Controllers\Admin\SuperAdminController as S;
use App\Http\Controllers\CaptchaController;
use App\Http\Controllers\RequestController;
use App\Http\Controllers\TrackController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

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
        'app' => 'DOCU - 138',
        'database' => $dbOk ? 'ok' : 'degraded',
        'timestamp' => now()->toIso8601String(),
    ], $dbOk ? 200 : 503);
})->name('health');

// Public routes
Route::get('/', [RequestController::class, 'home'])->name('home');
Route::post('/request', [RequestController::class, 'storeUnified'])
    ->name('request.store.unified')
    ->middleware('throttle:12,1');
Route::get('/request/{type}', [RequestController::class, 'create'])->name('request.create');
Route::post('/request/{type}', [RequestController::class, 'store'])
    ->name('request.store')
    ->middleware('throttle:12,1');
Route::get('/request-submitted', [RequestController::class, 'submitted'])->name('request.submitted');

Route::get('/track', [TrackController::class, 'form'])->name('track');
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

    Route::middleware(['auth', 'role:staff,super_admin'])->group(function () {
        Route::post('logout', [A::class, 'logout'])->name('logout');
        Route::get('/', [A::class, 'index'])->name('index');
        Route::get('walk-in', [A::class, 'walkInForm'])->name('walkin');
        Route::post('walk-in', [A::class, 'walkInStore'])->name('walkin.store');
        Route::get('security', [A::class, 'securityIndex'])->name('security');
        Route::post('security/{flag}/review', [A::class, 'reviewFlag'])->name('security.review');

        Route::get('requests/{req}', [A::class, 'show'])->name('show');
        Route::get('attachments/{att}', [A::class, 'attachment'])->name('attachment');
        Route::post('requests/{req}/review', [A::class, 'review'])->name('review');
        Route::post('requests/{req}/verify', [A::class, 'verify'])->name('verify');
        Route::post('requests/{req}/payment', [A::class, 'payment'])->name('payment');
        Route::get('requests/{req}/generate', [A::class, 'generate'])->name('generate');
        Route::post('requests/{req}/release', [A::class, 'release'])->name('release');

        // Super Admin only
        Route::middleware('role:super_admin')->group(function () {
            Route::get('documents', [S::class, 'documents'])->name('documents');
            Route::post('documents/{type}', [S::class, 'updateDocument'])->name('documents.update');
            Route::get('users', [S::class, 'users'])->name('users');
            Route::post('users', [S::class, 'storeUser'])->name('users.store');
            Route::post('users/{user}/toggle', [S::class, 'toggleUser'])->name('users.toggle');
            Route::get('audit', [S::class, 'audit'])->name('audit');
            Route::get('audit/export', [S::class, 'exportCsv'])->name('audit.export');
        });
    });
});

Route::get('login', fn () => redirect()->route('admin.login'))->name('login');
