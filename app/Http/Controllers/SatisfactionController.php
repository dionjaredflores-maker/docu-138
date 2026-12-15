<?php

namespace App\Http\Controllers;

use App\Models\ClientSatisfaction;
use App\Models\DocRequest;
use App\Services\SecurityGuardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SatisfactionController extends Controller
{
    public function store(Request $r, SecurityGuardService $guard): JsonResponse|RedirectResponse
    {
        $allowedReqId = (int) session('satisfaction_allowed_req_id', 0);

        $d = $r->validate([
            'doc_request_id' => ['required', 'integer', 'exists:doc_requests,id'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:300', 'regex:/^[\pL\pN]/u', 'not_regex:/[<>]/'],
        ], [
            'rating.required' => __('ui.sat_err_star'),
            'rating.min' => __('ui.sat_err_star'),
            'rating.max' => __('ui.sat_err_star'),
            'comment.regex' => app()->getLocale() === 'tl'
                ? 'Hindi maaaring magsimula sa simbolo ang puna.'
                : 'Feedback cannot start with a special character.',
            'comment.not_regex' => app()->getLocale() === 'tl'
                ? 'Hindi pinapayagan ang mga karakter na < o > sa puna.'
                : 'HTML characters (< or >) are not allowed in feedback.',
        ]);

        if ($allowedReqId !== (int) $d['doc_request_id']) {
            abort(403, 'Unauthorized rating submission.');
        }

        if (filled($d['comment'] ?? null)) {
            $hits = $guard->detectMaliciousPayload(['comment' => $d['comment']]);
            if ($hits !== []) {
                $guard->logSecurityEvent(
                    'suspicious_payload',
                    'medium',
                    'Suspicious input detected in client satisfaction comment.',
                    ['hits' => $hits],
                    $r->ip(),
                    $r->userAgent()
                );

                if ($r->expectsJson()) {
                    return response()->json(['message' => 'Unsafe input detected.'], 422);
                }

                return back()->withErrors(['comment' => 'Unsafe input detected.']);
            }
        }

        $docReq = DocRequest::with('type')->findOrFail($d['doc_request_id']);

        $satisfaction = ClientSatisfaction::updateOrCreate(
            ['doc_request_id' => $docReq->id],
            [
                'document_name' => $docReq->type?->name ?: 'Barangay Document',
                'rating' => (int) $d['rating'],
                'comment' => filled($d['comment'] ?? null) ? trim((string) $d['comment']) : null,
                'locale' => app()->getLocale(),
            ]
        );

        session()->forget('satisfaction_allowed_req_id');

        if ($r->expectsJson()) {
            return response()->json([
                'ok' => true,
                'document_name' => $satisfaction->document_name,
                'rating' => $satisfaction->rating,
                'message' => __('ui.sat_thanks'),
            ]);
        }

        return back()->with('ok', __('ui.sat_thanks'));
    }
}
