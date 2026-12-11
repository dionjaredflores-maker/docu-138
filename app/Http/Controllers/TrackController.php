<?php

namespace App\Http\Controllers;

use App\Models\DocRequest;
use App\Services\CaptchaService;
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

        return view('public.track', [
            'requireCaptcha' => $requireCaptcha,
            'usesTurnstile' => $captcha->usesTurnstile(),
            'captchaSvg' => ($requireCaptcha && ! $captcha->usesTurnstile()) ? $captcha->generateSvg() : null,
        ]);
    }

    public function show(Request $r, CaptchaService $captcha, SecurityGuardService $guard): View|RedirectResponse
    {
        $failures = (int) session('track_failures', 0);
        $requireCaptcha = $failures >= 2;

        // Clean accidental spaces in reference number and PIN
        $r->merge([
            'reference_no' => strtoupper(preg_replace('/\s+/', '', (string) $r->input('reference_no', ''))),
            'pin' => preg_replace('/\s+/', '', (string) $r->input('pin', '')),
        ]);

        $d = $r->validate([
            'reference_no' => ['required', 'string', 'max:32'],
            'pin' => ['required', 'digits:6'],
        ]);

        if ($requireCaptcha) {
            if (! $captcha->verify($r->input('captcha_code'), $r->input('cf-turnstile-response'), $r->ip())) {
                return back()
                    ->withErrors(['captcha_code' => 'Please complete the security verification code before retrying.'])
                    ->withInput($r->only('reference_no'));
            }
        }

        $ref = strtoupper(trim($d['reference_no']));
        $req = DocRequest::with(['type', 'resident', 'logs.user'])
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
                ->withErrors(['pin' => 'The reference number and PIN do not match any request.'])
                ->withInput($r->only('reference_no'));
        }

        session()->forget('track_failures');

        if ($req->status === 'Returned for Correction') {
            session(['resubmit_authorized_req_id' => $req->id]);
        } else {
            session()->forget('resubmit_authorized_req_id');
        }

        return view('public.track', [
            'req' => $req,
            'requireCaptcha' => false,
            'usesTurnstile' => $captcha->usesTurnstile(),
            'captchaSvg' => null,
        ]);
    }

    public function resubmit(
        Request $r,
        DocRequest $req,
        SecurityGuardService $guard
    ): RedirectResponse {
        abort_unless((int) session('resubmit_authorized_req_id') === $req->id, 403);
        abort_unless($req->status === 'Returned for Correction', 422);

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
            'address' => ['required', 'string', 'min:6', 'max:255'],
            'purpose' => ['required', 'string', 'min:3', 'max:200'],
        ]);

        $req->resident->update(['address' => trim($d['address'])]);
        $req->update([
            'purpose' => trim($d['purpose']),
            'remarks' => null,
        ]);

        $req->setStatus('Submitted', 'Resubmitted by resident after correction', null, $guard->hashIp($r->ip()));
        session()->forget('resubmit_authorized_req_id');

        return redirect()->route('track')->with('ok', "Your corrected request ({$req->reference_no}) has been resubmitted for verification.");
    }
}
