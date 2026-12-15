<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attachment;
use App\Models\DocRequest;
use App\Models\DocumentType;
use App\Models\Resident;
use App\Models\SecurityFlag;
use App\Models\User;
use App\Services\DocumentGenerator;
use App\Services\FileStorageService;
use App\Services\QrCodeService;
use App\Services\SecurityGuardService;
use App\Services\TotpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class AdminController extends Controller
{
    private const QUEUE_EXCLUDED_STATUSES = ['Released', 'Rejected'];

    public function loginForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('admin.index');
        }

        return view('admin.login');
    }

    public function login(Request $r): RedirectResponse
    {
        $credentials = $r->validate([
            'email' => ['required', 'email', 'max:150', 'regex:/^[A-Za-z0-9]/'],
            'password' => ['required', 'string', 'min:6', 'max:128'],
        ]);

        if (! Auth::attempt($credentials + ['is_active' => true], $r->boolean('remember'))) {
            return back()
                ->withErrors(['email' => 'Invalid credentials or deactivated account.'])
                ->onlyInput('email');
        }

        /** @var User $user */
        $user = Auth::user();

        if ($user->hasTotpEnabled()) {
            $remember = $r->boolean('remember');
            Auth::logout();
            $r->session()->regenerate(true);
            session([
                '2fa_pending_user_id' => $user->id,
                '2fa_pending_remember' => $remember,
                '2fa_pending_expires' => now()->addMinutes(10)->timestamp,
                '2fa_attempts' => 0,
            ]);

            return redirect()->route('admin.2fa');
        }

        $r->session()->regenerate();

        return redirect()->intended(route('admin.index'));
    }

    public function twoFactorForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('admin.index');
        }

        $userId = session('2fa_pending_user_id');
        $expires = (int) session('2fa_pending_expires', 0);

        if (! $userId || time() > $expires) {
            session()->forget(['2fa_pending_user_id', '2fa_pending_remember', '2fa_pending_expires', '2fa_attempts']);

            return redirect()->route('admin.login')
                ->withErrors(['email' => 'Your 2FA session expired. Please sign in again.']);
        }

        $user = User::find($userId);
        if (! $user || ! $user->is_active || ! $user->hasTotpEnabled()) {
            session()->forget(['2fa_pending_user_id', '2fa_pending_remember', '2fa_pending_expires', '2fa_attempts']);

            return redirect()->route('admin.login');
        }

        return view('admin.two-factor-challenge', [
            'pendingEmail' => $user->email,
        ]);
    }

    public function twoFactorVerify(Request $r, TotpService $totp, SecurityGuardService $guard): RedirectResponse
    {
        $userId = session('2fa_pending_user_id');
        $expires = (int) session('2fa_pending_expires', 0);

        if (! $userId || time() > $expires) {
            session()->forget(['2fa_pending_user_id', '2fa_pending_remember', '2fa_pending_expires', '2fa_attempts']);

            return redirect()->route('admin.login')
                ->withErrors(['email' => 'Your 2FA session expired. Please sign in again.']);
        }

        $r->validate([
            'code' => ['required', 'string', 'max:20'],
        ]);

        /** @var User|null $user */
        $user = User::find($userId);
        if (! $user || ! $user->is_active || ! $user->hasTotpEnabled()) {
            return redirect()->route('admin.login');
        }

        $input = trim((string) $r->input('code'));
        $secret = $user->decryptedTotpSecret();
        $verified = $secret !== null && $totp->verifyCode($secret, $input);

        if (! $verified && is_array($user->totp_recovery_codes)) {
            $codes = $user->totp_recovery_codes;
            if ($totp->consumeRecoveryCode($codes, $input)) {
                $user->update(['totp_recovery_codes' => $codes]);
                $verified = true;
            }
        }

        if (! $verified) {
            $attempts = (int) session('2fa_attempts', 0) + 1;
            session(['2fa_attempts' => $attempts]);

            if ($attempts >= 5) {
                $guard->logSecurityEvent(
                    'admin_2fa_failed',
                    'high',
                    "Repeated failed Google Authenticator verification attempts for {$user->email}.",
                    ['email' => $user->email, 'attempts' => $attempts],
                    $r->ip(),
                    $r->userAgent()
                );
                session()->forget(['2fa_pending_user_id', '2fa_pending_remember', '2fa_pending_expires', '2fa_attempts']);

                return redirect()->route('admin.login')
                    ->withErrors(['email' => 'Too many invalid authenticator codes. Please sign in again.']);
            }

            return back()->withErrors(['code' => 'Invalid Google Authenticator or recovery code.']);
        }

        $remember = (bool) session('2fa_pending_remember', false);
        session()->forget(['2fa_pending_user_id', '2fa_pending_remember', '2fa_pending_expires', '2fa_attempts']);

        Auth::login($user, $remember);
        $r->session()->regenerate();

        return redirect()->intended(route('admin.index'));
    }

    public function twoFactorSetup(TotpService $totp, QrCodeService $qr): View
    {
        /** @var User $user */
        $user = auth()->user();
        $pendingSecret = session('2fa_setup_secret');

        if (! $user->hasTotpEnabled()) {
            if (! $pendingSecret) {
                $pendingSecret = $totp->generateSecret();
                session(['2fa_setup_secret' => $pendingSecret]);
            }
            $uri = $totp->provisioningUri($user->email, $pendingSecret, 'iAppsTondo-MIS');
            $setupQrSvg = $qr->makeSvg($uri, 210);
        } else {
            $setupQrSvg = null;
        }

        return view('admin.two-factor-setup', [
            'user' => $user,
            'secret' => $pendingSecret,
            'setupQrSvg' => $setupQrSvg,
            'recoveryCodes' => session('2fa_fresh_recovery_codes'),
        ]);
    }

    public function twoFactorEnable(Request $r, TotpService $totp): RedirectResponse
    {
        /** @var User $user */
        $user = auth()->user();
        $secret = (string) session('2fa_setup_secret', '');

        if ($secret === '') {
            return back()->withErrors(['code' => 'Setup session expired. Reload the page to generate a new QR code.']);
        }

        $d = $r->validate([
            'code' => ['required', 'digits:6'],
        ]);

        if (! $totp->verifyCode($secret, $d['code'])) {
            return back()->withErrors(['code' => 'The 6-digit Google Authenticator code does not match. Check your phone clock and try again.']);
        }

        $plainRecovery = $totp->generateRecoveryCodes(6);
        $hashedRecovery = $totp->hashRecoveryCodes($plainRecovery);

        $user->update([
            'totp_secret' => Crypt::encryptString($secret),
            'totp_enabled_at' => now(),
            'totp_recovery_codes' => $hashedRecovery,
        ]);

        session()->forget('2fa_setup_secret');

        return redirect()->route('admin.2fa.setup')
            ->with('ok', 'Google Authenticator 2FA is now active on your account.')
            ->with('2fa_fresh_recovery_codes', $plainRecovery);
    }

    public function twoFactorDisable(Request $r): RedirectResponse
    {
        /** @var User $user */
        $user = auth()->user();

        $r->validate([
            'current_password' => ['required', 'string'],
        ]);

        if (! Hash::check((string) $r->input('current_password'), $user->password)) {
            return back()->withErrors(['current_password' => 'Current password is incorrect.']);
        }

        $user->update([
            'totp_secret' => null,
            'totp_enabled_at' => null,
            'totp_recovery_codes' => null,
        ]);

        return redirect()->route('admin.2fa.setup')->with('ok', 'Google Authenticator 2FA has been turned off.');
    }

    public function logout(Request $r): RedirectResponse
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function index(): View
    {
        DocRequest::expireOverdueRequests();

        $counts = DocRequest::selectRaw('status, count(*) as c')
            ->groupBy('status')
            ->pluck('c', 'status');

        $flaggedPendingCount = DocRequest::where('is_flagged', true)
            ->where('flag_status', 'pending_review')
            ->whereNotIn('status', self::QUEUE_EXCLUDED_STATUSES)
            ->count();

        return view('admin.index', [
            'counts' => $counts,
            'flaggedPendingCount' => $flaggedPendingCount,
        ]);
    }

    public function requests(Request $r): View
    {
        DocRequest::expireOverdueRequests();

        $q = DocRequest::with(['resident', 'type'])
            ->whereNotIn('status', self::QUEUE_EXCLUDED_STATUSES)
            ->latest('id');

        if ($r->filled('status')) {
            $q->where('status', $r->input('status'));
        }
        if ($r->filled('type')) {
            $q->where('document_type_id', $r->input('type'));
        }
        if ($r->boolean('flagged')) {
            $q->where('is_flagged', true);
        }
        if ($r->filled('search')) {
            $term = '%' . strtolower(trim($r->input('search'))) . '%';
            $q->where(function ($sub) use ($term) {
                $sub->whereRaw('LOWER(reference_no) LIKE ?', [$term])
                    ->orWhereHas('resident', function ($rq) use ($term) {
                        $rq->whereRaw('LOWER(first_name) LIKE ?', [$term])
                            ->orWhereRaw('LOWER(last_name) LIKE ?', [$term]);
                    });
            });
        }

        $counts = DocRequest::whereNotIn('status', self::QUEUE_EXCLUDED_STATUSES)
            ->selectRaw('status, count(*) as c')
            ->groupBy('status')
            ->pluck('c', 'status');

        $flaggedTotalCount = DocRequest::where('is_flagged', true)
            ->whereNotIn('status', self::QUEUE_EXCLUDED_STATUSES)
            ->count();

        return view('admin.requests', [
            'requests' => $q->paginate(15)->withQueryString(),
            'counts' => $counts,
            'documentTypes' => DocumentType::orderBy('id')->get(),
            'flaggedTotalCount' => $flaggedTotalCount,
            'queueStatuses' => array_values(array_diff(DocRequest::STATUSES, self::QUEUE_EXCLUDED_STATUSES)),
        ]);
    }

    public function show(DocRequest $req, QrCodeService $qr): View
    {
        $req->syncExpiration();
        $req->load(['resident', 'type', 'attachments', 'logs.user', 'verifier', 'flagReviewer', 'securityFlags.reviewer']);
        $requestQrSvg = $req->qr_token ? $qr->makeSvg(route('track.qr', $req->qr_token), 150) : null;

        return view('admin.show', compact('req', 'requestQrSvg'));
    }

    public function attachment(Attachment $att, FileStorageService $storage): Response
    {
        return $storage->streamResponse(
            $att->disk ?: 'local',
            $att->path,
            $att->label,
            $att->mime_type ?: 'application/octet-stream',
            false
        );
    }

    public function review(DocRequest $req): RedirectResponse
    {
        abort_unless($req->status === 'Submitted', 422);
        if ($req->syncExpiration()) {
            return back()->withErrors(['status' => 'Request has expired and cannot be reviewed unless extended.']);
        }

        $req->setStatus('Under Verification', 'Review started by staff');

        return back()->with('ok', 'Request moved to Under Verification.');
    }

    public function verify(Request $r, DocRequest $req): RedirectResponse
    {
        if ($req->syncExpiration() || $req->isExpired()) {
            return back()->withErrors(['status' => 'Request has expired after its 14-day time frame. Extend validity first before acting.']);
        }

        abort_unless(in_array($req->status, ['Submitted', 'Under Verification'], true), 422);

        $d = $r->validate([
            'decision' => ['required', 'in:approve,return,reject'],
            'proof_type' => [
                'required_if:decision,approve',
                'nullable',
                'string',
                'max:100',
                'in:Government-issued ID,Utility bill,Lease contract / Lot title,DTI / SEC Registration,Barangay record / In-person ID',
            ],
            'note' => ['required_unless:decision,approve', 'nullable', 'string', 'min:3', 'max:500', 'not_regex:/[<>]/'],
        ]);

        $updates = [
            'proof_type' => $d['proof_type'] ?? $req->proof_type,
            'verified_by' => auth()->id(),
            'remarks' => $d['note'] ?? null,
        ];

        if ($d['decision'] === 'approve') {
            $updates['validated_at'] = now();
            $updates['expires_at'] = now()->addDays(DocRequest::VALIDITY_DAYS);
        }

        $req->update($updates);

        [$status, $action] = match ($d['decision']) {
            'approve' => ['Approved', "Request validated & approved ({$d['proof_type']})"],
            'return' => ['Returned for Correction', 'Returned to resident for correction'],
            'reject' => ['Rejected', 'Request rejected'],
        };

        $req->setStatus($status, $action, $d['note'] ?? null);

        if ($d['decision'] === 'reject') {
            return redirect()->route('admin.requests')
                ->with('ok', "Request {$req->reference_no} rejected and removed from the active requests list.");
        }

        return back()->with('ok', "Status updated to {$status}.");
    }

    public function extendValidity(DocRequest $req): RedirectResponse
    {
        abort_if(in_array($req->status, ['Released', 'Rejected'], true), 422, 'Final requests cannot be extended.');

        $newExpiry = now()->addDays(DocRequest::VALIDITY_DAYS);
        $req->update(['expires_at' => $newExpiry]);

        $targetStatus = $req->status;
        if ($req->status === 'Expired') {
            $targetStatus = $req->generated_pdf ? 'Ready for Release' : ($req->validated_at ? 'Approved' : 'Submitted');
        }

        $req->setStatus(
            $targetStatus,
            'Request validity extended by ' . DocRequest::VALIDITY_DAYS . ' days (valid until ' . $newExpiry->format('M j, Y') . ')'
        );

        return back()->with('ok', 'Validity extended until ' . $newExpiry->format('M j, Y') . '.');
    }

    public function payment(Request $r, DocRequest $req): RedirectResponse
    {
        abort_unless(in_array($req->status, ['Approved', 'Ready for Release'], true), 422);

        $d = $r->validate([
            'or_number' => ['required', 'string', 'max:40'],
            'amount_paid' => ['required', 'numeric', 'min:0'],
        ]);

        $req->update($d);
        $req->logs()->create([
            'status' => $req->status,
            'action' => "Payment recorded (OR {$d['or_number']}, PHP " . number_format((float) $d['amount_paid'], 2) . ')',
            'user_id' => auth()->id(),
        ]);

        return back()->with('ok', 'Payment recorded.');
    }

    public function generate(DocRequest $req, DocumentGenerator $gen, FileStorageService $storage): Response
    {
        abort_unless(in_array($req->status, ['Approved', 'Ready for Release'], true), 422, 'Only approved requests can be generated.');

        $stored = $gen->make($req);
        $req->update([
            'generated_pdf' => $stored['path'],
            'generated_disk' => $stored['disk'],
            'expires_at' => now()->addDays(DocRequest::VALIDITY_DAYS),
        ]);

        if ($req->status === 'Approved') {
            $req->setStatus('Ready for Release', 'Document generated; awaiting signature and dry seal');
        }

        return $storage->streamResponse(
            $stored['disk'],
            $stored['path'],
            "{$req->reference_no}.pdf",
            'application/pdf',
            false
        );
    }

    public function release(Request $r, DocRequest $req): RedirectResponse
    {
        abort_unless($req->status === 'Ready for Release', 422);

        $d = $r->validate([
            'released_to' => ['required', 'string', 'min:2', 'max:150', 'regex:/^\pL[\pL\s\.\-\']*$/u', 'not_regex:/[<>]/'],
        ], [
            'released_to.regex' => 'Claimant name must start with a letter and contain alphabetical letters only.',
        ]);

        $req->update([
            'released_to' => trim($d['released_to']),
            'released_at' => now(),
        ]);
        $req->setStatus('Released', "Physical copy released in person to {$req->released_to}");

        return redirect()->route('admin.requests')
            ->with('ok', "Document {$req->reference_no} released and removed from the active requests list.");
    }

    public function walkInForm(): View
    {
        return view('admin.walkin', [
            'types' => DocumentType::where('active', true)->orderBy('id')->get(),
        ]);
    }

    public function walkInStore(Request $r, SecurityGuardService $guard): RedirectResponse
    {
        $type = DocumentType::findOrFail($r->input('document_type_id'));

        $tpl = $type->template;
        $rules = [
            'document_type_id' => ['required', 'exists:document_types,id'],
            'first_name' => ['required', 'string', 'min:2', 'max:50', 'regex:/^\pL[\pL\s\.\-\']*$/u', 'not_regex:/[<>]/'],
            'middle_name' => ['nullable', 'string', 'max:50', 'regex:/^\pL[\pL\s\.\-\']*$/u', 'not_regex:/[<>]/'],
            'last_name' => ['required', 'string', 'min:2', 'max:50', 'regex:/^\pL[\pL\s\.\-\']*$/u', 'not_regex:/[<>]/'],
            'suffix' => ['nullable', 'string', 'max:15', 'regex:/^\pL[\pL\s\.\-]*$/u', 'not_regex:/[<>]/'],
            'sex' => [$tpl === 'business' ? 'nullable' : 'required', 'in:Male,Female'],
            'birthdate' => [$tpl === 'jobseeker' ? 'required' : 'nullable', 'date', 'after:1900-01-01', 'before:today'],
            'address' => [in_array($tpl, ['clearance', 'certificate', 'indigency', 'jobseeker'], true) ? 'required' : 'nullable', 'string', 'min:6', 'max:255', 'regex:/^[\pL\pN]/u', 'not_regex:/[<>]/'],
            'purpose' => [in_array($tpl, ['jobseeker', 'business'], true) ? 'nullable' : 'required', 'string', 'min:3', 'max:200', 'regex:/^[\pL\pN]/u', 'not_regex:/[<>]/'],
            'email' => ['nullable', 'email', 'max:150', 'regex:/^[A-Za-z0-9][A-Za-z0-9._%+\-]*@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}$/'],
            'phone' => ['nullable', 'digits:11', 'regex:/^09\d{9}$/'],
            'proof_type' => ['required', 'string', 'max:100', 'not_regex:/[<>]/'],
        ];

        if ($tpl === 'jobseeker') {
            $rules['years_of_residency'] = ['required', 'integer', 'min:1', 'max:120'];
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
            'suffix.regex' => 'Suffix must start with a letter and contain valid characters only.',
            'address.regex' => 'Home address cannot start with a special character (must start with a letter or number).',
            'email.regex' => 'Email address cannot start with a special character (must start with a letter or number).',
            'business_name.regex' => 'Business name cannot start with a special character (must start with a letter or number).',
            'business_address.regex' => 'Business address cannot start with a special character (must start with a letter or number).',
            'building_location.regex' => 'Building location cannot start with a special character (must start with a letter or number).',
            'owner_or_entity.regex' => 'Owner / Corporation name cannot start with a special character.',
        ]);
        $pin = (string) random_int(100000, 999999);

        $extraData = match ($tpl) {
            'jobseeker' => ['years_of_residency' => (int) $d['years_of_residency'], 'oath_accepted' => true],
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

        $req = DB::transaction(function () use ($d, $type, $pin, $extraData, $r, $guard, $resolvedAddress, $resolvedPurpose) {
            $res = Resident::create([
                'first_name' => trim($d['first_name']),
                'middle_name' => filled($d['middle_name'] ?? null) ? trim($d['middle_name']) : null,
                'last_name' => trim($d['last_name']),
                'suffix' => filled($d['suffix'] ?? null) ? trim($d['suffix']) : null,
                'sex' => $d['sex'] ?? null,
                'birthdate' => $d['birthdate'] ?? null,
                'address' => $resolvedAddress,
                'years_of_residency' => isset($d['years_of_residency']) ? (int) $d['years_of_residency'] : null,
                'email' => $d['email'] ?? null,
                'phone' => $d['phone'] ?? null,
            ]);

            $controlNo = null;
            if ($type->template === 'business') {
                $seq = str_pad((string) (DocRequest::whereNotNull('control_no')->count() + 1), 4, '0', STR_PAD_LEFT);
                $controlNo = '138-12-' . $seq . '-' . Str::upper(Str::random(2));
            }

            $req = DocRequest::create([
                'reference_no' => 'B138-' . now()->format('ymd') . '-' . Str::upper(Str::random(5)),
                'qr_token' => bin2hex(random_bytes(24)),
                'control_no' => $controlNo,
                'pin_hash' => Hash::make($pin),
                'resident_id' => $res->id,
                'document_type_id' => $type->id,
                'purpose' => $resolvedPurpose,
                'extra_data' => $extraData,
                'status' => 'Under Verification',
                'proof_type' => $d['proof_type'],
                'verified_by' => auth()->id(),
                'validated_at' => now(),
                'expires_at' => now()->addDays(DocRequest::VALIDITY_DAYS),
                'walk_in' => true,
                'ip_hash' => $guard->hashIp($r->ip()),
            ]);

            $req->logs()->create([
                'status' => 'Under Verification',
                'action' => 'Walk-in request encoded by staff',
                'user_id' => auth()->id(),
            ]);

            return $req;
        });

        return redirect()->route('admin.show', $req)
            ->with('ok', "Walk-in request {$req->reference_no} encoded (Resident Tracking PIN: {$pin}).");
    }

    public function securityIndex(Request $r): View
    {
        $q = SecurityFlag::with(['docRequest.type', 'reviewer'])->latest('id');

        if ($r->filled('severity')) {
            $q->where('severity', $r->input('severity'));
        }
        if ($r->filled('status')) {
            $q->where('status', $r->input('status'));
        }
        if ($r->filled('event_type')) {
            $q->where('event_type', $r->input('event_type'));
        }

        $stats = [
            'pending' => SecurityFlag::where('status', 'pending_review')->count(),
            'high' => SecurityFlag::where('severity', 'high')->count(),
            'cleared' => SecurityFlag::where('status', 'cleared')->count(),
            'confirmed' => SecurityFlag::where('status', 'confirmed_malicious')->count(),
        ];

        return view('admin.security', [
            'flags' => $q->paginate(20)->withQueryString(),
            'stats' => $stats,
        ]);
    }

    public function reviewFlag(Request $r, SecurityFlag $flag): RedirectResponse
    {
        $d = $r->validate([
            'decision' => ['required', 'in:cleared,confirmed_malicious'],
            'review_note' => ['nullable', 'string', 'max:300', 'not_regex:/[<>]/'],
        ]);

        $flag->update([
            'status' => $d['decision'],
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
            'review_note' => filled($d['review_note'] ?? null) ? trim($d['review_note']) : null,
        ]);

        if ($flag->docRequest) {
            $stillPending = $flag->docRequest->securityFlags()->where('status', 'pending_review')->exists();
            $hasConfirmed = $flag->docRequest->securityFlags()->where('status', 'confirmed_malicious')->exists();

            $flag->docRequest->update([
                'flag_status' => $hasConfirmed ? 'confirmed_malicious' : ($stillPending ? 'pending_review' : 'cleared'),
                'flag_reviewed_by' => auth()->id(),
                'flag_reviewed_at' => now(),
            ]);
        }

        Cache::forget('docu138:open_flags_count');

        return back()->with('ok', 'Security flag updated.');
    }
}
