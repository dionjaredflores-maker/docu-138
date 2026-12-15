<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClientSatisfaction;
use App\Models\DocRequest;
use App\Models\DocumentType;
use App\Models\StatusLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SuperAdminController extends Controller
{
    public function documents(): View
    {
        return view('admin.documents', [
            'types' => DocumentType::withCount('requests')->orderBy('id')->get(),
        ]);
    }

    public function updateDocument(Request $r, DocumentType $type): RedirectResponse
    {
        $d = $r->validate([
            'requirements' => ['required', 'string', 'min:5', 'max:500', 'regex:/^[\pL\pN]/u', 'not_regex:/[<>]/'],
            'processing_days' => ['required', 'integer', 'min:1', 'max:60'],
            'validity_text' => ['required', 'string', 'min:3', 'max:120', 'regex:/^[\pL\pN]/u', 'not_regex:/[<>]/'],
            'active' => ['nullable', 'boolean'],
        ]);

        $type->update([
            'requirements' => trim($d['requirements']),
            'fee' => 0.00,
            'processing_days' => $d['processing_days'],
            'validity_text' => trim($d['validity_text']),
            'active' => $r->boolean('active'),
        ]);

        Cache::forget('docu138:active_types');
        Cache::forget('docu138:active_types_v2');

        return back()->with('ok', "Updated {$type->name} settings.");
    }

    public function users(): View
    {
        return view('admin.users', [
            'users' => User::orderBy('id')->get(),
        ]);
    }

    public function storeUser(Request $r): RedirectResponse
    {
        $d = $r->validate([
            'name' => ['required', 'string', 'min:2', 'max:100', 'regex:/^\pL[\pL\s\.\-\']*$/u', 'not_regex:/[<>]/'],
            'email' => ['required', 'email', 'max:150', 'regex:/^[A-Za-z0-9][A-Za-z0-9._%+\-]*@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}$/', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'max:128'],
            'role' => ['required', 'in:staff,super_admin'],
        ], [
            'name.regex' => 'Full name must start with a letter and contain alphabetical letters only.',
            'email.regex' => 'Email address cannot start with a special character (must start with a letter or number).',
        ]);

        User::create([
            'name' => trim($d['name']),
            'email' => strtolower(trim($d['email'])),
            'password' => Hash::make($d['password']),
            'role' => $d['role'],
            'is_active' => true,
        ]);

        return back()->with('ok', 'Staff account created.');
    }

    public function updateUserEmail(Request $r, User $user): RedirectResponse
    {
        $d = $r->validate([
            'email' => [
                'required',
                'email',
                'max:150',
                'regex:/^[A-Za-z0-9][A-Za-z0-9._%+\-]*@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}$/',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
        ], [
            'email.regex' => 'Email address cannot start with a special character (must start with a letter or number).',
        ]);

        $user->update([
            'email' => strtolower(trim($d['email'])),
        ]);

        return back()->with('ok', "Updated email address for {$user->name}.");
    }

    public function toggleUser(User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return back()->withErrors(['user' => 'You cannot deactivate your own account.']);
        }

        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('ok', "Account {$user->email} status updated.");
    }

    public function resetUserTwoFactor(User $user): RedirectResponse
    {
        $user->update([
            'totp_secret' => null,
            'totp_enabled_at' => null,
            'totp_recovery_codes' => null,
        ]);

        return back()->with('ok', "Google Authenticator 2FA has been reset for {$user->email}.");
    }

    public function reports(Request $r): View
    {
        DocRequest::expireOverdueRequests();

        $range = (string) $r->input('range', 'all');
        $since = match ($range) {
            'today' => now()->startOfDay(),
            '7d' => now()->subDays(7),
            '30d' => now()->subDays(30),
            default => null,
        };

        $baseQuery = DocRequest::query();
        if ($since) {
            $baseQuery->where('created_at', '>=', $since);
        }

        $totalRequests = (clone $baseQuery)->count();
        $statusCounts = (clone $baseQuery)
            ->selectRaw('status, count(*) as c')
            ->groupBy('status')
            ->pluck('c', 'status');

        $releasedCount = (int) ($statusCounts['Released'] ?? 0);
        $readyCount = (int) ($statusCounts['Ready for Release'] ?? 0);
        $expiredCount = (int) ($statusCounts['Expired'] ?? 0);
        $rejectedCount = (int) ($statusCounts['Rejected'] ?? 0);
        $activeCount = max(0, $totalRequests - $releasedCount - $rejectedCount - $expiredCount);
        $flaggedCount = (clone $baseQuery)->where('is_flagged', true)->count();

        $byType = DocumentType::withCount(['requests' => function ($q) use ($since) {
            if ($since) {
                $q->where('created_at', '>=', $since);
            }
        }])->orderBy('id')->get();

        $satQuery = ClientSatisfaction::query();
        if ($since) {
            $satQuery->where('created_at', '>=', $since);
        }
        $satisfactionCount = (clone $satQuery)->count();
        $satisfactionAvg = $satisfactionCount > 0 ? round((float) (clone $satQuery)->avg('rating'), 2) : 0.0;
        $satisfactions = (clone $satQuery)->latest('id')->limit(25)->get();

        return view('admin.reports', compact(
            'range',
            'totalRequests',
            'activeCount',
            'readyCount',
            'releasedCount',
            'expiredCount',
            'rejectedCount',
            'flaggedCount',
            'statusCounts',
            'byType',
            'satisfactionCount',
            'satisfactionAvg',
            'satisfactions'
        ));
    }

    public function audit(Request $r): View
    {
        $q = StatusLog::with(['user', 'docRequest.type', 'docRequest.resident'])->latest('id');

        if ($r->filled('status')) {
            $q->where('status', $r->input('status'));
        }

        if ($r->filled('actor')) {
            if ($r->input('actor') === 'resident') {
                $q->whereNull('user_id');
            } else {
                $q->where('user_id', (int) $r->input('actor'));
            }
        }

        if ($r->filled('document_type_id')) {
            $typeId = (int) $r->input('document_type_id');
            $q->whereHas('docRequest', fn ($rq) => $rq->where('document_type_id', $typeId));
        }

        if ($r->filled('date_from')) {
            $q->whereDate('created_at', '>=', $r->input('date_from'));
        }

        if ($r->filled('date_to')) {
            $q->whereDate('created_at', '<=', $r->input('date_to'));
        }

        if ($r->filled('search')) {
            $term = '%' . strtolower(trim((string) $r->input('search'))) . '%';
            $q->where(function ($sub) use ($term) {
                $sub->whereRaw('LOWER(action) LIKE ?', [$term])
                    ->orWhereRaw("LOWER(COALESCE(note, '')) LIKE ?", [$term])
                    ->orWhereHas('user', fn ($uq) => $uq->whereRaw('LOWER(name) LIKE ?', [$term]))
                    ->orWhereHas('docRequest', function ($dq) use ($term) {
                        $dq->whereRaw('LOWER(reference_no) LIKE ?', [$term])
                            ->orWhereHas('resident', function ($rq) use ($term) {
                                $rq->whereRaw('LOWER(first_name) LIKE ?', [$term])
                                    ->orWhereRaw('LOWER(last_name) LIKE ?', [$term]);
                            });
                    });
            });
        }

        $logs = $q->paginate(25)->withQueryString();
        $staffUsers = User::orderBy('name')->get(['id', 'name', 'role']);
        $documentTypes = DocumentType::orderBy('id')->get(['id', 'name']);

        return view('admin.audit', compact('logs', 'staffUsers', 'documentTypes'));
    }

    public function exportCsv(): StreamedResponse
    {
        $filename = 'iappstondo-mis-requests-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Reference No', 'Control No', 'Document Type', 'Resident', 'Status', 'Validated At', 'Expires At', 'Fee', 'Flagged', 'Walk-In', 'Filed At', 'Released At']);

            DocRequest::with(['type', 'resident'])->orderBy('id')->chunk(200, function ($rows) use ($out) {
                foreach ($rows as $row) {
                    fputcsv($out, [
                        $row->reference_no,
                        $row->control_no ?? '',
                        $row->type?->name ?? '',
                        $row->resident?->fullName() ?? '',
                        $row->status,
                        $row->validated_at?->toDateTimeString() ?? '',
                        $row->expires_at?->toDateTimeString() ?? '',
                        'Free of Charge',
                        $row->is_flagged ? 'Yes' : 'No',
                        $row->walk_in ? 'Yes' : 'No',
                        $row->created_at?->toDateTimeString(),
                        $row->released_at?->toDateTimeString(),
                    ]);
                }
            });

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=utf-8',
        ]);
    }
}
