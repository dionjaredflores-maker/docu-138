<?php

namespace App\Http\Controllers;

use App\Models\DocRequest;
use App\Services\CaptchaService;
use App\Services\QrCodeService;
use App\Services\SecurityGuardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class TrackController extends Controller
{
    public function form(CaptchaService $captcha): View
    {
        $requireCaptcha = (int) session('track_failures', 0) >= 2;
        $activeTab = session('track_tab', 'qr');

        return view('public.track', [
            'requireCaptcha' => $requireCaptcha,
            'usesTurnstile' => $captcha->usesTurnstile(),
            'captchaSvg' => ($requireCaptcha && ! $captcha->usesTurnstile()) ? $captcha->generateSvg() : null,
            'activeTab' => $activeTab,
        ]);
    }

    public function showByQr(string $token, CaptchaService $captcha, QrCodeService $qr): View|RedirectResponse
    {
        $cleanToken = preg_replace('/[^a-fA-F0-9]/', '', $token);
        if (strlen($cleanToken) < 16) {
            return redirect()->route('track')
                ->withErrors(['qr' => 'Hindi valid ang QR Code. Pakisubukan muli o gamitin ang optional Reference Number.']);
        }

        $req = DocRequest::with(['type', 'resident', 'logs.user', 'verifier'])
            ->where('qr_token', $cleanToken)
            ->first();

        if (! $req) {
            return redirect()->route('track')
                ->withErrors(['qr' => 'Walang nahanap na request para sa QR Code na ito.']);
        }

        $req->syncExpiration();
        $req->load(['logs.user', 'verifier']);

        if ($req->status === 'Returned for Correction' && ! $req->isExpired()) {
            session(['resubmit_authorized_req_id' => $req->id]);
        } else {
            session()->forget('resubmit_authorized_req_id');
        }

        return view('public.track', [
            'req' => $req,
            'viaQr' => true,
            'activeTab' => 'qr',
            'requireCaptcha' => false,
            'usesTurnstile' => $captcha->usesTurnstile(),
            'captchaSvg' => null,
            'requestQrSvg' => $qr->makeSvg(route('track.qr', $req->qr_token), 180),
        ]);
    }

    public function show(Request $r, CaptchaService $captcha, SecurityGuardService $guard, QrCodeService $qr): View|RedirectResponse
    {
        $failures = (int) session('track_failures', 0);
        $requireCaptcha = $failures >= 2;

        $r->merge([
            'reference_no' => strtoupper(preg_replace('/\s+/', '', (string) $r->input('reference_no', ''))),
            'pin' => preg_replace('/\s+/', '', (string) $r->input('pin', '')),
        ]);

        if ($r->fails ?? false) {
            session()->flash('track_tab', 'manual');
        }

        $d = $r->validate([
            'reference_no' => ['required', 'string', 'max:32', 'regex:/^B138-\d{6}-[A-Z0-9]{4,8}$/'],
            'pin' => ['required', 'digits:6'],
        ], [
            'reference_no.regex' => app()->getLocale() === 'tl'
                ? 'Hindi wasto ang format ng Bilang ng Sanggunian (hal. B138-261215-ABCDE).'
                : 'Invalid Reference Number format (e.g., B138-261215-ABCDE).',
            'pin.digits' => app()->getLocale() === 'tl'
                ? 'Ang PIN ay dapat eksaktong 6 na bilang.'
                : 'PIN must be exactly 6 digits.',
        ]);

        if ($requireCaptcha) {
            if (! $captcha->verify($r->input('captcha_code'), $r->input('cf-turnstile-response'), $r->ip())) {
                return back()
                    ->with('track_tab', 'manual')
                    ->withErrors(['captcha_code' => 'Pakisagutan ang security verification code bago magpatuloy.'])
                    ->withInput($r->only('reference_no'));
            }
        }

        $ref = strtoupper(trim($d['reference_no']));
        $req = DocRequest::with(['type', 'resident', 'logs.user', 'verifier'])
            ->where('reference_no', $ref)
            ->first();

        if (! $req || ! Hash::check($d['pin'], $req->pin_hash)) {
            $failures++;
            session(['track_failures' => $failures]);

            if ($failures >= 3) {
                $guard->logSecurityEvent(
                    'track_bruteforce',
                    'medium',
                    "Repeated failed tracking lookup attempts ({$failures} failed tries in session).",
                    ['reference_no' => $ref, 'attempts' => $failures],
                    $r->ip(),
                    $r->userAgent(),
                    $req
                );
            }

            return back()
                ->with('track_tab', 'manual')
                ->withErrors(['pin' => 'Hindi tugma ang Reference Number at 6-Digit PIN.'])
                ->withInput($r->only('reference_no'));
        }

        session()->forget('track_failures');
        $req->syncExpiration();
        $req->load(['logs.user', 'verifier']);

        if ($req->status === 'Returned for Correction' && ! $req->isExpired()) {
            session(['resubmit_authorized_req_id' => $req->id]);
        } else {
            session()->forget('resubmit_authorized_req_id');
        }

        return view('public.track', [
            'req' => $req,
            'viaQr' => false,
            'activeTab' => 'manual',
            'requireCaptcha' => false,
            'usesTurnstile' => $captcha->usesTurnstile(),
            'captchaSvg' => null,
            'requestQrSvg' => $req->qr_token ? $qr->makeSvg(route('track.qr', $req->qr_token), 180) : null,
        ]);
    }

    public function resubmit(
        Request $r,
        DocRequest $req,
        SecurityGuardService $guard
    ): RedirectResponse {
        abort_unless((int) session('resubmit_authorized_req_id') === $req->id, 403);
        abort_unless($req->status === 'Returned for Correction', 422);
        abort_if($req->isExpired(), 422, 'This request has expired.');

        $hits = $guard->detectMaliciousPayload($r->except(['_token']));
        if ($hits !== []) {
            $guard->logSecurityEvent(
                'suspicious_payload',
                'high',
                'Suspicious input detected during resident resubmission.',
                ['hits' => $hits, 'reference_no' => $req->reference_no],
                $r->ip(),
                $r->userAgent(),
                $req
            );

            return back()->withErrors(['purpose' => 'Unsafe input detected. Please remove invalid script characters.']);
        }

        $d = $r->validate([
            'address' => ['required', 'string', 'min:6', 'max:255', 'regex:/^[\pL\pN]/u', 'not_regex:/[<>]/'],
            'purpose' => ['required', 'string', 'min:3', 'max:200', 'regex:/^[\pL\pN]/u', 'not_regex:/[<>]/'],
        ], [
            'address.regex' => 'Home address cannot start with a special character (must start with a letter or number).',
            'purpose.regex' => 'Purpose cannot start with a special character (must start with a letter or number).',
        ]);

        $req->resident->update(['address' => trim($d['address'])]);
        $req->update([
            'purpose' => trim($d['purpose']),
            'remarks' => null,
            'expires_at' => now()->addDays(DocRequest::VALIDITY_DAYS),
        ]);

        $req->setStatus('Submitted', 'Resubmitted by resident after correction', null, $guard->hashIp($r->ip()));
        session()->forget('resubmit_authorized_req_id');

        if ($req->qr_token) {
            return redirect()->route('track.qr', $req->qr_token)
                ->with('ok', "Salamat Kabarangay! Naipadala na muli ang iyong request ({$req->reference_no}) para sa validation.");
        }

        return redirect()->route('track')
            ->with('ok', "Your corrected request ({$req->reference_no}) has been resubmitted for verification.");
    }
}
