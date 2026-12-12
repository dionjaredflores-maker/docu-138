<?php

namespace App\Services;

use App\Models\DocRequest;
use App\Models\SecurityFlag;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;

class SecurityGuardService
{
    public function hashIp(?string $ip): string
    {
        return hash_hmac('sha256', (string) ($ip ?: '0.0.0.0'), (string) config('app.key'));
    }

    public function formTimestampToken(): string
    {
        $ts = (string) now()->timestamp;
        $sig = hash_hmac('sha256', $ts, (string) config('app.key'));

        return "{$ts}.{$sig}";
    }

    public function isTooFast(?string $token, int $minSeconds = 2): bool
    {
        if (! $token || ! str_contains($token, '.')) {
            return true;
        }

        [$ts, $sig] = explode('.', $token, 2);
        if (! ctype_digit($ts)) {
            return true;
        }

        $expectedSig = hash_hmac('sha256', $ts, (string) config('app.key'));
        if (! hash_equals($expectedSig, $sig)) {
            return true;
        }

        $elapsed = now()->timestamp - (int) $ts;

        return $elapsed < $minSeconds || $elapsed > 7200;
    }

    /**
     * Scans string inputs for XSS, SQL injection, or null-byte patterns.
     *
     * @return array<int, string>
     */
    public function detectMaliciousPayload(array $inputs): array
    {
        $patterns = [
            'null_byte' => '/\x00/',
            'xss_script' => '/<\s*script\b|<\s*\/\s*script\s*>|javascript\s*:|<\s*iframe\b|<\s*svg\b[^>]*on\w+/i',
            'xss_handler' => '/\bon(?:load|error|click|mouseover|focus|submit)\s*=/i',
            'sqli_union' => '/\bunion\s+(?:all\s+)?select\b/i',
            'sqli_ddl' => '/;\s*(?:drop|truncate|alter|delete|insert|update)\s+(?:table|from|into)\b/i',
            'sqli_tautology' => '/(?:\'|\")\s*(?:or|and)\s+(?:\'1\'\s*=\s*\'1\'|1\s*=\s*1)/i',
            'sqli_sleep' => '/\b(?:sleep|pg_sleep|benchmark)\s*\(/i',
        ];

        $hits = [];
        foreach ($inputs as $field => $value) {
            if (is_array($value)) {
                foreach ($this->detectMaliciousPayload($value) as $subHit) {
                    $hits[] = "{$field}.{$subHit}";
                }
                continue;
            }
            if (! is_string($value) || $value === '') {
                continue;
            }
            foreach ($patterns as $name => $regex) {
                if (preg_match($regex, $value) === 1) {
                    $hits[] = "{$field}:{$name}";
                }
            }
        }

        return $hits;
    }

    public function verifyFileMagicBytes(UploadedFile $file): bool
    {
        $originalName = strtolower($file->getClientOriginalName());

        // Reject dangerous double extensions such as shell.php.jpg
        if (preg_match('/\.(php\d*|phtml|phar|exe|bat|cmd|sh|js|html|htm|svg)\./i', $originalName) === 1) {
            return false;
        }

        $realPath = $file->getRealPath() ?: $file->getPathname();
        $header = '';
        if ($realPath && is_file($realPath) && is_readable($realPath)) {
            $fh = @fopen($realPath, 'rb');
            if ($fh) {
                $header = (string) fread($fh, 16);
                fclose($fh);
            }
        }
        if ($header === '') {
            try {
                $header = substr($file->getContent(), 0, 16);
            } catch (\Throwable) {
                return false;
            }
        }

        if (strlen($header) < 4) {
            return false;
        }

        $ext = strtolower($file->getClientOriginalExtension());

        if ($ext === 'pdf') {
            return str_starts_with($header, '%PDF-');
        }
        if (in_array($ext, ['jpg', 'jpeg'], true)) {
            return str_starts_with($header, "\xFF\xD8\xFF");
        }
        if ($ext === 'png') {
            return str_starts_with($header, "\x89PNG\r\n\x1A\n");
        }

        return false;
    }

    /**
     * Non-blocking anomaly risk analysis per Chapter 3 (never auto-rejects legitimate households).
     */
    public function evaluateRequestRisk(DocRequest $req, string $ipHash, ?string $userAgent): void
    {
        $flags = [];
        $highest = null;

        // 1. Burst rate from same hashed IP within 10 minutes
        $burst10m = DocRequest::where('ip_hash', $ipHash)
            ->where('created_at', '>=', now()->subMinutes(10))
            ->count();

        // 2. Burst rate within 1 hour
        $burst1h = DocRequest::where('ip_hash', $ipHash)
            ->where('created_at', '>=', now()->subHour())
            ->count();

        if ($burst10m >= 5 || $burst1h >= 8) {
            $flags[] = [
                'event_type' => 'rate_burst',
                'severity' => 'high',
                'reason' => "High-volume submission burst detected ({$burst10m} in 10m, {$burst1h} in 1h from same IP hash).",
                'details' => ['count_10m' => $burst10m, 'count_1h' => $burst1h],
            ];
            $highest = 'high';
        } elseif ($burst10m >= 3) {
            $flags[] = [
                'event_type' => 'rate_burst',
                'severity' => 'medium',
                'reason' => "Multiple submissions detected from same IP hash ({$burst10m} requests within 10 minutes).",
                'details' => ['count_10m' => $burst10m, 'count_1h' => $burst1h],
            ];
            $highest = $highest ?? 'medium';
        }

        // 3. Rapid duplicate request for same resident + document type within 24h
        $resident = $req->resident;
        if ($resident) {
            $dupCount = DocRequest::where('id', '!=', $req->id)
                ->where('document_type_id', $req->document_type_id)
                ->where('created_at', '>=', now()->subDay())
                ->whereHas('resident', function ($q) use ($resident) {
                    $q->whereRaw('LOWER(first_name) = ?', [strtolower($resident->first_name)])
                        ->whereRaw('LOWER(last_name) = ?', [strtolower($resident->last_name)]);

                    if ($resident->birthdate) {
                        $q->whereDate('birthdate', $resident->birthdate->toDateString());
                    } else {
                        $q->whereRaw('LOWER(address) = ?', [strtolower($resident->address)]);
                    }
                })
                ->count();

            if ($dupCount >= 1) {
                $flags[] = [
                    'event_type' => 'duplicate_request',
                    'severity' => 'medium',
                    'reason' => 'Duplicate request for the same resident and document type within 24 hours.',
                    'details' => ['prior_24h_count' => $dupCount],
                ];
                $highest = $highest === 'high' ? 'high' : 'medium';
            }
        }

        if ($flags === []) {
            return;
        }

        $reasons = [];
        foreach ($flags as $flag) {
            $reasons[] = $flag['reason'];
            SecurityFlag::create([
                'doc_request_id' => $req->id,
                'event_type' => $flag['event_type'],
                'severity' => $flag['severity'],
                'reason' => $flag['reason'],
                'details' => $flag['details'],
                'ip_hash' => $ipHash,
                'user_agent' => $this->truncateUa($userAgent),
                'status' => 'pending_review',
            ]);
        }

        $req->update([
            'is_flagged' => true,
            'flag_severity' => $highest,
            'flag_summary' => implode(' ', $reasons),
            'flag_status' => 'pending_review',
        ]);

        Cache::forget('docu138:open_flags_count');
    }

    public function logSecurityEvent(
        string $eventType,
        string $severity,
        string $reason,
        array $details,
        ?string $ip,
        ?string $userAgent,
        ?DocRequest $req = null
    ): SecurityFlag {
        $flag = SecurityFlag::create([
            'doc_request_id' => $req?->id,
            'event_type' => $eventType,
            'severity' => $severity,
            'reason' => $reason,
            'details' => $details,
            'ip_hash' => $this->hashIp($ip),
            'user_agent' => $this->truncateUa($userAgent),
            'status' => 'pending_review',
        ]);

        Cache::forget('docu138:open_flags_count');

        return $flag;
    }

    private function truncateUa(?string $ua): ?string
    {
        return $ua ? substr($ua, 0, 250) : null;
    }
}
