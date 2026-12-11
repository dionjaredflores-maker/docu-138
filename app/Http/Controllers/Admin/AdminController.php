<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attachment;
use App\Models\DocRequest;
use App\Models\DocumentType;
use App\Models\Resident;
use App\Models\SecurityFlag;
use App\Services\DocumentGenerator;
use App\Services\FileStorageService;
use App\Services\SecurityGuardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class AdminController extends Controller
{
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
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (Auth::attempt($credentials + ['is_active' => true], $r->boolean('remember'))) {
            $r->session()->regenerate();

            return redirect()->intended(route('admin.index'));
        }

        return back()
            ->withErrors(['email' => 'Invalid credentials or deactivated account.'])
            ->onlyInput('email');
    }

    public function logout(Request $r): RedirectResponse
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function index(Request $r): View
    {
        $q = DocRequest::with(['resident', 'type'])->latest('id');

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

        $counts = DocRequest::selectRaw('status, count(*) as c')
            ->groupBy('status')
            ->pluck('c', 'status');

        $flaggedPendingCount = DocRequest::where('is_flagged', true)
            ->where('flag_status', 'pending_review')
            ->count();

        $openFlagsCount = SecurityFlag::where('status', 'pending_review')->count();

        return view('admin.index', [
            'requests' => $q->paginate(15)->withQueryString(),
            'counts' => $counts,
            'documentTypes' => DocumentType::orderBy('id')->get(),
            'flaggedPendingCount' => $flaggedPendingCount,
            'openFlagsCount' => $openFlagsCount,
        ]);
    }

    public function show(DocRequest $req): View
    {
        $req->load(['resident', 'type', 'attachments', 'logs.user', 'verifier', 'flagReviewer', 'securityFlags.reviewer']);

        return view('admin.show', compact('req'));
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
        $req->setStatus('Under Verification', 'Review started by staff');

        return back()->with('ok', 'Request moved to Under Verification.');
    }

    public function verify(Request $r, DocRequest $req): RedirectResponse
    {
        abort_unless(in_array($req->status, ['Submitted', 'Under Verification'], true), 422);

        $d = $r->validate([
            'decision' => ['required', 'in:approve,return,reject'],
            'proof_type' => ['required_if:decision,approve', 'nullable', 'string', 'max:100'],
            'note' => ['required_unless:decision,approve', 'nullable', 'string', 'max:500'],
        ]);

        $req->update([
            'proof_type' => $d['proof_type'] ?? $req->proof_type,
            'verified_by' => auth()->id(),
            'remarks' => $d['note'] ?? null,
        ]);

        [$status, $action] = match ($d['decision']) {
            'approve' => ['Approved', "Identity and residency verified ({$d['proof_type']})"],
            'return' => ['Returned for Correction', 'Returned to resident for correction'],
            'reject' => ['Rejected', 'Request rejected'],
        };

        $req->setStatus($status, $action, $d['note'] ?? null);

        return back()->with('ok', "Status updated to {$status}.");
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
            'released_to' => ['required', 'string', 'max:150'],
        ]);

        $req->update([
            'released_to' => trim($d['released_to']),
            'released_at' => now(),
        ]);
        $req->setStatus('Released', "Physical copy released in person to {$req->released_to}");

        return back()->with('ok', 'Release recorded.');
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

        $rules = [
            'document_type_id' => ['required', 'exists:document_types,id'],
            'first_name' => ['required', 'string', 'max:60'],
            'middle_name' => ['nullable', 'string', 'max:60'],
            'last_name' => ['required', 'string', 'max:60'],
            'suffix' => ['nullable', 'string', 'max:20'],
            'sex' => ['required', 'in:Male,Female'],
            'birthdate' => ['required', 'date', 'before:today'],
            'address' => ['required', 'string', 'min:6', 'max:255'],
            'purpose' => ['required', 'string', 'min:3', 'max:200'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'regex:/^09\d{9}$/'],
            'proof_type' => ['required', 'string', 'max:100'],
        ];

        if ($type->template === 'jobseeker') {
            $rules['years_of_residency'] = ['required', 'integer', 'min:1', 'max:120'];
        } elseif ($type->template === 'business') {
            $rules['business_name'] = ['required', 'string', 'max:160'];
            $rules['business_address'] = ['required', 'string', 'max:255'];
            $rules['owner_or_entity'] = ['nullable', 'string', 'max:160'];
        } elseif ($type->template === 'building') {
            $rules['building_description'] = ['required', 'string', 'max:200'];
            $rules['building_location'] = ['required', 'string', 'max:255'];
        }

        $d = $r->validate($rules);
        $pin = (string) random_int(100000, 999999);

        $extraData = match ($type->template) {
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
            default => null,
        };

        $req = DB::transaction(function () use ($d, $type, $pin, $extraData, $r, $guard) {
            $res = Resident::create([
                'first_name' => trim($d['first_name']),
                'middle_name' => filled($d['middle_name'] ?? null) ? trim($d['middle_name']) : null,
                'last_name' => trim($d['last_name']),
                'suffix' => filled($d['suffix'] ?? null) ? trim($d['suffix']) : null,
                'sex' => $d['sex'],
                'birthdate' => $d['birthdate'],
                'address' => trim($d['address']),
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
                'control_no' => $controlNo,
                'pin_hash' => Hash::make($pin),
                'resident_id' => $res->id,
                'document_type_id' => $type->id,
                'purpose' => trim($d['purpose']),
                'extra_data' => $extraData,
                'status' => 'Under Verification',
                'proof_type' => $d['proof_type'],
                'verified_by' => auth()->id(),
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
            'review_note' => ['nullable', 'string', 'max:400'],
        ]);

        $flag->update([
            'status' => $d['decision'],
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
            'review_note' => $d['review_note'] ?? null,
        ]);

        Cache::forget('docu138:open_flags_count');

        if ($flag->docRequest) {
            $req = $flag->docRequest;
            $req->update([
                'flag_status' => $d['decision'],
                'flag_reviewed_by' => auth()->id(),
                'flag_reviewed_at' => now(),
            ]);

            $label = $d['decision'] === 'cleared'
                ? 'Security flag cleared after staff review'
                : 'Security flag confirmed as malicious/abusive';

            $req->logs()->create([
                'status' => $req->status,
                'action' => $label,
                'note' => $d['review_note'] ?? null,
                'user_id' => auth()->id(),
            ]);
        }

        return back()->with('ok', 'Security flag review saved.');
    }
}
