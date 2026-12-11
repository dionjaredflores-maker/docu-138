<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DocRequest;
use App\Models\DocumentType;
use App\Models\StatusLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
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
            'requirements' => ['required', 'string', 'max:500'],
            'processing_days' => ['required', 'integer', 'min:1', 'max:60'],
            'validity_text' => ['required', 'string', 'max:120'],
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
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', 'in:staff,super_admin'],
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

    public function toggleUser(User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return back()->withErrors(['user' => 'You cannot deactivate your own account.']);
        }

        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('ok', "Account {$user->email} status updated.");
    }

    public function audit(): View
    {
        $logs = StatusLog::with(['user', 'docRequest.type'])
            ->latest('id')
            ->paginate(30);

        $byType = DocumentType::withCount('requests')->orderBy('id')->get();
        $totalRequests = DocRequest::count();
        $releasedCount = DocRequest::where('status', 'Released')->count();

        return view('admin.audit', compact('logs', 'byType', 'totalRequests', 'releasedCount'));
    }

    public function exportCsv(): StreamedResponse
    {
        $filename = 'docu138-requests-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Reference No', 'Control No', 'Document Type', 'Resident', 'Status', 'Fee', 'Flagged', 'Walk-In', 'Filed At', 'Released At']);

            DocRequest::with(['type', 'resident'])->orderBy('id')->chunk(200, function ($rows) use ($out) {
                foreach ($rows as $row) {
                    fputcsv($out, [
                        $row->reference_no,
                        $row->control_no ?? '',
                        $row->type?->name ?? '',
                        $row->resident?->fullName() ?? '',
                        $row->status,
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
