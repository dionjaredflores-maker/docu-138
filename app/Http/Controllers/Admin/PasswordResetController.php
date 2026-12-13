<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\PasswordResetCodeMail;
use App\Models\User;
use App\Services\SecurityGuardService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public const CODE_TTL_MINUTES = 10;
    public const MAX_VERIFY_ATTEMPTS = 5;
    public const RESEND_COOLDOWN_SECONDS = 60;
    public const RESET_SESSION_TTL_SECONDS = 600;

    public function requestForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('admin.index');
        }

        return view('admin.forgot-password');
    }

    public function sendCode(Request $r): RedirectResponse
    {
        $d = $r->validate([
            'email' => ['required', 'email', 'max:150', 'regex:/^[A-Za-z0-9]/'],
        ], [
            'email.regex' => 'Email address cannot start with a special character (must start with a letter or number).',
        ]);

        if (app()->environment('production') && config('mail.default') === 'log') {
            return back()
                ->withErrors(['email' => 'Email delivery (SMTP) is not configured yet on the server. Please configure Gmail SMTP settings in Vercel environment variables.'])
                ->withInput();
        }

        $normalizedEmail = strtolower(trim($d['email']));
        $user = $this->findActiveStaffUser($normalizedEmail);

        if ($user) {
            $cooldownKey = $this->cooldownCacheKey($normalizedEmail);
            if (! Cache::has($cooldownKey)) {
                $mailError = $this->issueAndSendCode($user, $normalizedEmail);
                if ($mailError !== null) {
                    return back()->withErrors(['email' => $mailError])->withInput();
                }
            }
        }

        session([
            'pw_reset_email' => $normalizedEmail,
        ]);

        return redirect()->route('admin.password.verify.form')
            ->with('ok', 'If an active staff or Super Admin account exists for that email, a 6-digit verification code has been sent. Check your Gmail inbox or Spam folder.');
    }

    public function resendCode(): RedirectResponse
    {
        $email = (string) session('pw_reset_email', '');
        if ($email === '') {
            return redirect()->route('admin.password.request')
                ->withErrors(['email' => 'Please enter your email address first.']);
        }

        if (app()->environment('production') && config('mail.default') === 'log') {
            return back()->withErrors([
                'code' => 'Email delivery (SMTP) is not configured yet on the server. Please configure Gmail SMTP settings in Vercel environment variables.',
            ]);
        }

        $cooldownKey = $this->cooldownCacheKey($email);
        if (Cache::has($cooldownKey)) {
            return back()->withErrors([
                'code' => 'Please wait a minute before requesting another verification code.',
            ]);
        }

        $user = $this->findActiveStaffUser($email);
        if ($user) {
            $mailError = $this->issueAndSendCode($user, $email);
            if ($mailError !== null) {
                return back()->withErrors(['code' => $mailError]);
            }
        }

        return redirect()->route('admin.password.verify.form')
            ->with('ok', 'If an active account exists for that email, a new 6-digit verification code has been sent.');
    }

    public function verifyForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('admin.index');
        }

        $email = (string) session('pw_reset_email', '');
        if ($email === '') {
            return redirect()->route('admin.password.request');
        }

        return view('admin.verify-reset-code', [
            'maskedEmail' => $this->maskEmail($email),
        ]);
    }

    public function verifyCode(Request $r, SecurityGuardService $guard): RedirectResponse
    {
        $email = (string) session('pw_reset_email', '');
        if ($email === '') {
            return redirect()->route('admin.password.request')
                ->withErrors(['email' => 'Your verification session expired. Please enter your email again.']);
        }

        $d = $r->validate([
            'code' => ['required', 'digits:6'],
        ], [
            'code.required' => 'Enter the 6-digit verification code from your email.',
            'code.digits' => 'The verification code must be exactly 6 numbers.',
        ]);

        $record = DB::table('password_reset_tokens')->where('email', $email)->first();
        if (! $record || ! $record->created_at) {
            return redirect()->route('admin.password.request')
                ->withErrors(['email' => 'No active reset code found for that email. Please request a new verification code.']);
        }

        if (Carbon::parse($record->created_at)->lt(now()->subMinutes(self::CODE_TTL_MINUTES))) {
            DB::table('password_reset_tokens')->where('email', $email)->delete();
            session()->forget('pw_reset_email');

            return redirect()->route('admin.password.request')
                ->withErrors(['email' => 'That verification code has expired. Please request a new code.']);
        }

        $attemptsKey = $this->attemptsCacheKey($email);

        if (! Hash::check($d['code'], $record->token)) {
            $attempts = (int) Cache::get($attemptsKey, 0) + 1;
            Cache::put($attemptsKey, $attempts, now()->addMinutes(self::CODE_TTL_MINUTES));

            if ($attempts >= self::MAX_VERIFY_ATTEMPTS) {
                DB::table('password_reset_tokens')->where('email', $email)->delete();
                Cache::forget($attemptsKey);
                session()->forget('pw_reset_email');

                $guard->logSecurityEvent(
                    'admin_password_reset_failed',
                    'medium',
                    "Too many invalid password reset verification codes for {$email}.",
                    ['email' => $email, 'attempts' => $attempts],
                    $r->ip(),
                    $r->userAgent()
                );

                return redirect()->route('admin.password.request')
                    ->withErrors(['email' => 'Too many incorrect verification codes. Please request a new code.']);
            }

            return back()->withErrors([
                'code' => 'Invalid 6-digit verification code. Please check your email and try again.',
            ]);
        }

        // Single-use token: delete immediately upon verification
        DB::table('password_reset_tokens')->where('email', $email)->delete();
        Cache::forget($attemptsKey);
        Cache::forget($this->cooldownCacheKey($email));

        $r->session()->regenerate(true);
        session()->forget('pw_reset_email');
        session([
            'pw_reset_verified_email' => $email,
            'pw_reset_verified_at' => time(),
        ]);

        return redirect()->route('admin.password.reset.form');
    }

    public function resetForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('admin.index');
        }

        $verifiedEmail = $this->verifiedSessionEmail();
        if ($verifiedEmail === null) {
            session()->forget(['pw_reset_verified_email', 'pw_reset_verified_at']);

            return redirect()->route('admin.password.request')
                ->withErrors(['email' => 'Your password reset session expired. Please verify your email again.']);
        }

        return view('admin.reset-password', [
            'maskedEmail' => $this->maskEmail($verifiedEmail),
        ]);
    }

    public function updatePassword(Request $r): RedirectResponse
    {
        $verifiedEmail = $this->verifiedSessionEmail();
        if ($verifiedEmail === null) {
            session()->forget(['pw_reset_verified_email', 'pw_reset_verified_at']);

            return redirect()->route('admin.password.request')
                ->withErrors(['email' => 'Your password reset session expired. Please verify your email again.']);
        }

        $d = $r->validate([
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed'],
        ]);

        $user = $this->findActiveStaffUser($verifiedEmail);
        if (! $user) {
            session()->forget(['pw_reset_verified_email', 'pw_reset_verified_at']);

            return redirect()->route('admin.password.request')
                ->withErrors(['email' => 'Unable to reset password for this account.']);
        }

        $user->update([
            'password' => Hash::make($d['password']),
            'remember_token' => Str::random(60),
        ]);

        session()->forget(['pw_reset_verified_email', 'pw_reset_verified_at']);
        $r->session()->regenerate(true);

        return redirect()->route('admin.login')
            ->with('ok', 'Password changed successfully. You can now log in with your new password.');
    }

    private function findActiveStaffUser(string $normalizedEmail): ?User
    {
        return User::whereRaw('LOWER(email) = ?', [$normalizedEmail])
            ->where('is_active', true)
            ->whereIn('role', ['staff', 'super_admin'])
            ->first();
    }

    private function issueAndSendCode(User $user, string $normalizedEmail): ?string
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        DB::table('password_reset_tokens')->where('email', $normalizedEmail)->delete();
        DB::table('password_reset_tokens')->insert([
            'email' => $normalizedEmail,
            'token' => Hash::make($code),
            'created_at' => now(),
        ]);

        Cache::forget($this->attemptsCacheKey($normalizedEmail));

        try {
            Mail::to($user->email)->send(new PasswordResetCodeMail(
                $user->name,
                $code,
                self::CODE_TTL_MINUTES
            ));
        } catch (\Throwable $e) {
            DB::table('password_reset_tokens')->where('email', $normalizedEmail)->delete();
            Log::error('DOCU-138 password reset mail failed', [
                'email' => $normalizedEmail,
                'error' => $e->getMessage(),
            ]);

            return 'Unable to send verification email right now. Please check the server mail configuration and try again.';
        }

        Cache::put($this->cooldownCacheKey($normalizedEmail), 1, now()->addSeconds(self::RESEND_COOLDOWN_SECONDS));

        return null;
    }

    private function verifiedSessionEmail(): ?string
    {
        $email = (string) session('pw_reset_verified_email', '');
        $verifiedAt = (int) session('pw_reset_verified_at', 0);

        if ($email === '' || $verifiedAt <= 0 || (time() - $verifiedAt) > self::RESET_SESSION_TTL_SECONDS) {
            return null;
        }

        return $email;
    }

    private function attemptsCacheKey(string $normalizedEmail): string
    {
        return 'pw_reset_attempts:' . hash('sha256', $normalizedEmail);
    }

    private function cooldownCacheKey(string $normalizedEmail): string
    {
        return 'pw_reset_cooldown:' . hash('sha256', $normalizedEmail);
    }

    private function maskEmail(string $email): string
    {
        [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');
        if ($domain === '') {
            return $email;
        }
        $prefix = substr($local, 0, min(2, strlen($local)));

        return $prefix . '***@' . $domain;
    }
}
