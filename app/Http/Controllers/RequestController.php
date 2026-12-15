<?php

namespace App\Http\Controllers;

use App\Models\DocRequest;
use App\Models\DocumentType;
use App\Models\Resident;
use App\Services\CaptchaService;
use App\Services\QrCodeService;
use App\Services\SecurityGuardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RequestController extends Controller
{
    public function home(): View
    {
        return view('public.home');
    }

    public function requestPage(Request $r, CaptchaService $captcha, SecurityGuardService $guard): View
    {
        $types = $this->activeDocumentTypes();
        $selectedType = null;

        if ($r->filled('doc')) {
            $selectedType = $types->firstWhere('slug', (string) $r->query('doc'));
        }

        return view('public.request', [
            'type' => $selectedType,
            'selectedType' => $selectedType,
            'types' => $types,
            'captchaSvg' => $captcha->usesTurnstile() ? null : $captcha->generateSvg(),
            'usesTurnstile' => $captcha->usesTurnstile(),
            'formToken' => $guard->formTimestampToken(),
        ]);
    }

    public function create(DocumentType $type, CaptchaService $captcha, SecurityGuardService $guard): View
    {
        abort_unless($type->active, 404);

        return view('public.request', [
            'type' => $type,
            'selectedType' => $type,
            'types' => $this->activeDocumentTypes(),
            'captchaSvg' => $captcha->usesTurnstile() ? null : $captcha->generateSvg(),
            'usesTurnstile' => $captcha->usesTurnstile(),
            'formToken' => $guard->formTimestampToken(),
        ]);
    }

    public function storeUnified(
        Request $r,
        CaptchaService $captcha,
        SecurityGuardService $guard
    ): Response|RedirectResponse {
        $slug = (string) $r->input('document_slug', '');
        $type = DocumentType::where('slug', $slug)->where('active', true)->first();

        if (! $type) {
            return back()
                ->withErrors(['document_slug' => __('ui.choose_doc_err')])
                ->withInput($r->except(['captcha_code']));
        }

        return $this->store($r, $type, $captcha, $guard);
    }

    public function store(
        Request $r,
        DocumentType $type,
        CaptchaService $captcha,
        SecurityGuardService $guard
    ): Response|RedirectResponse {
        abort_unless($type->active, 404);

        $ip = $r->ip();
        $ua = $r->userAgent();

        $this->normalizeInputs($r);

        // Assemble birthdate from Month/Day/Year dropdowns if direct birthdate wasn't sent
        if (! $r->filled('birthdate') && $r->filled(['birth_year', 'birth_month', 'birth_day'])) {
            $y = (int) $r->input('birth_year');
            $m = (int) $r->input('birth_month');
            $d = (int) $r->input('birth_day');
            if (checkdate($m, $d, $y)) {
                $r->merge(['birthdate' => sprintf('%04d-%02d-%02d', $y, $m, $d)]);
            } else {
                $r->merge(['birthdate' => 'invalid-date']);
            }
        }

        // 1. Honeypot check (bots fill hidden fields)
        if (filled($r->input('website_hp'))) {
            $guard->logSecurityEvent(
                'honeypot_triggered',
                'high',
                'Automated bot triggered hidden honeypot field on request form.',
                ['document_type' => $type->slug],
                $ip,
                $ua
            );

            return $this->blockedResponse($type, $captcha, $guard, 'Submission rejected by automated bot protection. Please try again.');
        }

        // 2. Minimum form completion time check (< 2s indicates scripted submission)
        if ($guard->isTooFast($r->input('_form_token'), 2)) {
            $guard->logSecurityEvent(
                'fast_submission',
                'high',
                'Form submitted too quickly or with invalid timing token (< 2 seconds).',
                ['document_type' => $type->slug],
                $ip,
                $ua
            );

            return $this->blockedResponse($type, $captcha, $guard, 'Your form was submitted too quickly. Please review your details and complete the security check.');
        }

        // 3. Scan for malicious XSS / SQLi payloads before DB work
        $payloadHits = $guard->detectMaliciousPayload($r->except(['_token', '_form_token', 'captcha_code', 'cf-turnstile-response']));
        if ($payloadHits !== []) {
            $guard->logSecurityEvent(
                'suspicious_payload',
                'high',
                'Suspicious script or SQL injection pattern detected in form input.',
                ['hits' => $payloadHits, 'document_type' => $type->slug],
                $ip,
                $ua
            );

            return $this->blockedResponse($type, $captcha, $guard, 'Invalid or potentially unsafe characters were detected in your input. Please remove special scripts or SQL characters.');
        }

        // 4. Verify CAPTCHA
        if (! $captcha->verify($r->input('captcha_code'), $r->input('cf-turnstile-response'), $ip)) {
            $guard->logSecurityEvent(
                'captcha_failed',
                'low',
                'Incorrect or expired CAPTCHA verification during document request.',
                ['document_type' => $type->slug],
                $ip,
                $ua
            );

            return back()
                ->withErrors(['captcha_code' => app()->getLocale() === 'tl' ? 'Mali o nagpaso na ang kodigo ng seguridad. Subukan muli.' : 'Incorrect or expired security verification code. Please try again.'])
                ->withInput($r->except(['captcha_code']));
        }

        // 5. Strict template-tailored server-side field validation
        $tpl = $type->template;
        $rules = [
            'first_name' => ['required', 'string', 'min:2', 'max:50', 'regex:/^\pL[\pL\s\.\-\']*$/u', 'not_regex:/[<>]/'],
            'middle_name' => ['nullable', 'string', 'max:50', 'regex:/^\pL[\pL\s\.\-\']*$/u', 'not_regex:/[<>]/'],
            'last_name' => ['required', 'string', 'min:2', 'max:50', 'regex:/^\pL[\pL\s\.\-\']*$/u', 'not_regex:/[<>]/'],
            'suffix' => ['nullable', 'string', 'max:15', 'in:Jr.,Sr.,I,II,III,IV,V'],
            'sex' => [$tpl === 'business' ? 'nullable' : 'required', 'in:Male,Female'],
            'birthdate' => [$tpl === 'jobseeker' ? 'required' : 'nullable', 'date', 'after:1900-01-01', 'before:today'],
            'address' => [in_array($tpl, ['clearance', 'certificate', 'indigency', 'jobseeker'], true) ? 'required' : 'nullable', 'string', 'min:6', 'max:255', 'regex:/^[\pL\pN]/u', 'not_regex:/[<>]/'],
            'purpose' => [in_array($tpl, ['jobseeker', 'business'], true) ? 'nullable' : 'required', 'string', 'min:3', 'max:200', 'regex:/^[\pL\pN]/u', 'not_regex:/[<>]/'],
            'email' => ['nullable', 'email', 'max:150', 'regex:/^[A-Za-z0-9][A-Za-z0-9._%+\-]*@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}$/', 'required_without:phone'],
            'phone' => ['nullable', 'digits:11', 'regex:/^09\d{9}$/'],
            'consent' => ['accepted'],
        ];

        if ($tpl === 'jobseeker') {
            $rules['years_of_residency'] = ['required', 'integer', 'min:1', 'max:120'];
            $rules['oath_accepted'] = ['accepted'];
        } elseif ($tpl === 'business') {
            $rules['business_name'] = ['required', 'string', 'min:2', 'max:160', 'regex:/^[\pL\pN]/u', 'not_regex:/[<>]/'];
            $rules['business_address'] = ['required', 'string', 'min:6', 'max:255', 'regex:/^[\pL\pN]/u', 'not_regex:/[<>]/'];
            $rules['owner_or_entity'] = ['nullable', 'string', 'max:160', 'regex:/^[\pL\pN]/u', 'not_regex:/[<>]/'];
        } elseif ($tpl === 'building') {
            $rules['building_description'] = ['required', 'string', 'min:3', 'max:200', 'regex:/^[\pL\pN]/u', 'not_regex:/[<>]/'];
            $rules['building_location'] = ['required', 'string', 'min:6', 'max:255', 'regex:/^[\pL\pN]/u', 'not_regex:/[<>]/'];
        } elseif ($tpl === 'closure') {
            $rules['business_name'] = ['required', 'string', 'min:2', 'max:160', 'regex:/^[\pL\pN]/u', 'not_regex:/[<>]/'];
            $rules['business_address'] = ['required', 'string', 'min:6', 'max:255', 'regex:/^[\pL\pN]/u', 'not_regex:/[<>]/'];
            $rules['closure_date'] = ['required', 'date', 'after:1950-01-01', 'before_or_equal:today'];
        }

        $d = $r->validate($rules, [
            'first_name.regex' => 'First name must start with a letter and contain alphabetical letters only (cannot start with special characters).',
            'middle_name.regex' => 'Middle name must start with a letter and contain alphabetical letters only (cannot start with special characters).',
            'last_name.regex' => 'Last name must start with a letter and contain alphabetical letters only (cannot start with special characters).',
            'suffix.in' => 'Please select a valid suffix.',
            'address.regex' => 'Home address cannot start with a special character (must start with a letter or number).',
            'purpose.regex' => 'Purpose cannot start with a special character (must start with a letter or number).',
            'email.regex' => 'Email address cannot start with a special character and must have a valid domain.',
            'business_name.regex' => 'Business name cannot start with a special character (must start with a letter or number).',
            'business_address.regex' => 'Business address cannot start with a special character (must start with a letter or number).',
            'building_description.regex' => 'Building description cannot start with a special character (must start with a letter or number).',
            'building_location.regex' => 'Building location cannot start with a special character (must start with a letter or number).',
            'owner_or_entity.regex' => 'Owner / Corporation name cannot start with a special character.',
            'closure_date.before_or_equal' => 'Business closure date cannot be in the future.',
            'phone.digits' => 'Mobile number must be exactly 11 digits (e.g., 09171234567).',
            'phone.regex' => 'Mobile number must be an 11-digit Philippine number starting with 09 (e.g., 09171234567).',
            'email.required_without' => __('ui.js.val_contact_one'),
            'birthdate.date' => 'Please choose a valid month, day, and year of birth.',
            'years_of_residency.integer' => 'Years of residency must be numbers only (1 to 120).',
            'oath_accepted.accepted' => 'You must confirm the RA 11261 Oath of Undertaking.',
            'consent.accepted' => 'You must agree to the Data Privacy Act of 2012 notice.',
        ]);

        // Cross-field check: years of residency cannot exceed age when birthdate is provided
        if ($tpl === 'jobseeker' && ! empty($d['birthdate']) && isset($d['years_of_residency'])) {
            $age = \Carbon\Carbon::parse($d['birthdate'])->age;
            if ((int) $d['years_of_residency'] > max(1, $age)) {
                return back()
                    ->withErrors(['years_of_residency' => 'Years of residency cannot exceed the applicant\'s age.'])
                    ->withInput($r->except(['captcha_code']));
            }
        }

        $pin = (string) random_int(100000, 999999);
        $ipHash = $guard->hashIp($ip);

        $extraData = match ($tpl) {
            'jobseeker' => [
                'years_of_residency' => (int) $d['years_of_residency'],
                'oath_accepted' => true,
            ],
            'business' => [
                'business_name' => trim($d['business_name']),
                'business_address' => trim($d['business_address']),
                'owner_or_entity' => filled($d['owner_or_entity'] ?? null) ? trim($d['owner_or_entity']) : null,
            ],
            'building' => [
                'building_description' => trim($d['building_description']),
                'building_location' => trim($d['building_location']),
            ],
            'closure' => [
                'business_name' => trim($d['business_name']),
                'business_address' => trim($d['business_address']),
                'closure_date' => $d['closure_date'],
            ],
            default => null,
        };

        $resolvedAddress = trim((string) ($d['address'] ?? ($d['business_address'] ?? ($d['building_location'] ?? ''))));
        $resolvedPurpose = filled($d['purpose'] ?? null)
            ? trim((string) $d['purpose'])
            : ($tpl === 'jobseeker' ? 'First Time Job Seeker Assistance (RA 11261)' : 'Business Permit');

        $req = DB::transaction(function () use ($d, $type, $pin, $ipHash, $ua, $extraData, $resolvedAddress, $resolvedPurpose) {
            $res = Resident::create([
                'first_name' => trim($d['first_name']),
                'middle_name' => filled($d['middle_name'] ?? null) ? trim($d['middle_name']) : null,
                'last_name' => trim($d['last_name']),
                'suffix' => filled($d['suffix'] ?? null) ? trim($d['suffix']) : null,
                'sex' => $d['sex'] ?? null,
                'birthdate' => $d['birthdate'] ?? null,
                'address' => $resolvedAddress,
                'years_of_residency' => isset($d['years_of_residency']) ? (int) $d['years_of_residency'] : null,
                'email' => filled($d['email'] ?? null) ? strtolower(trim($d['email'])) : null,
                'phone' => filled($d['phone'] ?? null) ? trim($d['phone']) : null,
            ]);

            $refNo = 'B138-' . now()->format('ymd') . '-' . Str::upper(Str::random(5));
            $qrToken = bin2hex(random_bytes(24));
            $controlNo = null;
            if ($type->template === 'business') {
                $seq = str_pad((string) (DocRequest::whereNotNull('control_no')->count() + 1), 4, '0', STR_PAD_LEFT);
                $controlNo = '138-12-' . $seq . '-' . Str::upper(Str::random(2));
            }

            $req = DocRequest::create([
                'reference_no' => $refNo,
                'qr_token' => $qrToken,
                'control_no' => $controlNo,
                'pin_hash' => Hash::make($pin),
                'resident_id' => $res->id,
                'document_type_id' => $type->id,
                'purpose' => $resolvedPurpose,
                'extra_data' => $extraData,
                'status' => 'Submitted',
                'expires_at' => now()->addDays(DocRequest::VALIDITY_DAYS),
                'ip_hash' => $ipHash,
                'user_agent' => $ua ? substr($ua, 0, 250) : null,
            ]);

            $req->logs()->create([
                'status' => 'Submitted',
                'action' => 'Request submitted online (Valid for ' . DocRequest::VALIDITY_DAYS . ' days)',
                'ip_hash' => $ipHash,
            ]);

            return $req;
        });

        $guard->evaluateRequestRisk($req, $ipHash, $ua);

        session()->flash('submitted_request_id', $req->id);
        session()->flash('submitted_pin', $pin);
        session()->put('satisfaction_allowed_req_id', $req->id);

        return redirect()->route('request.submitted');
    }

    public function submitted(QrCodeService $qr): View|RedirectResponse
    {
        $reqId = session('submitted_request_id');
        $pin = session('submitted_pin');

        if (! $reqId || ! $pin) {
            return redirect()->route('home');
        }

        $req = DocRequest::with(['type', 'resident', 'satisfaction'])->findOrFail($reqId);
        $trackQrUrl = $req->qr_token ? route('track.qr', $req->qr_token) : route('track');

        return view('public.submitted', [
            'req' => $req,
            'pin' => $pin,
            'trackQrUrl' => $trackQrUrl,
            'requestQrSvg' => $qr->makeSvg($trackQrUrl, 220),
            'showSatisfactionPopup' => $req->satisfaction === null,
        ]);
    }

    private function blockedResponse(
        DocumentType $type,
        CaptchaService $captcha,
        SecurityGuardService $guard,
        string $message
    ): Response {
        return response()->view('public.request', [
            'type' => $type,
            'selectedType' => $type,
            'types' => $this->activeDocumentTypes(),
            'captchaSvg' => $captcha->usesTurnstile() ? null : $captcha->generateSvg(),
            'usesTurnstile' => $captcha->usesTurnstile(),
            'formToken' => $guard->formTimestampToken(),
            'securityError' => $message,
        ], 422);
    }

    private function activeDocumentTypes()
    {
        return Cache::remember('docu138:active_types_v2', 300, fn () => DocumentType::where('active', true)->orderBy('id')->get());
    }

    private function normalizeInputs(Request $r): void
    {
        $clean = [];
        foreach (['first_name', 'middle_name', 'last_name', 'suffix', 'address', 'purpose', 'business_name', 'business_address', 'owner_or_entity', 'building_description', 'building_location'] as $field) {
            if ($r->filled($field) && is_string($r->input($field))) {
                $clean[$field] = preg_replace('/\s+/u', ' ', trim($r->input($field)));
            }
        }

        if ($r->filled('email') && is_string($r->input('email'))) {
            $clean['email'] = strtolower(trim($r->input('email')));
        }

        if ($r->filled('phone') && is_string($r->input('phone'))) {
            $digits = preg_replace('/[\s\-\(\)\.]+/', '', trim($r->input('phone')));
            if (str_starts_with($digits, '+639')) {
                $digits = '0' . substr($digits, 3);
            } elseif (str_starts_with($digits, '639') && strlen($digits) === 12) {
                $digits = '0' . substr($digits, 2);
            }
            $clean['phone'] = $digits;
        }

        if ($clean !== []) {
            $r->merge($clean);
        }
    }
}
