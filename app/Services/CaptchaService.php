<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class CaptchaService
{
    private const CHARSET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    private const TTL_SECONDS = 300;

    public function usesTurnstile(): bool
    {
        return filled(config('services.turnstile.site_key'))
            && filled(config('services.turnstile.secret_key'));
    }

    public function generateSvg(): string
    {
        $code = '';
        $max = strlen(self::CHARSET) - 1;
        for ($i = 0; $i < 6; $i++) {
            $code .= self::CHARSET[random_int(0, $max)];
        }

        $hmac = hash_hmac('sha256', $code, (string) config('app.key'));
        session([
            'docu138_captcha_hash' => $hmac,
            'docu138_captcha_expires_at' => now()->addSeconds(self::TTL_SECONDS)->timestamp,
        ]);

        return $this->renderSvg($code);
    }

    public function generateDataUri(): string
    {
        $svg = $this->generateSvg();

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    public function verify(?string $input, ?string $turnstileToken = null, ?string $ip = null): bool
    {
        if ($this->usesTurnstile()) {
            return $this->verifyTurnstile($turnstileToken, $ip);
        }

        $storedHash = session('docu138_captcha_hash');
        $expiresAt = (int) session('docu138_captcha_expires_at', 0);

        // Single-use challenge: invalidate immediately after read
        session()->forget(['docu138_captcha_hash', 'docu138_captcha_expires_at']);

        if (! $storedHash || $expiresAt < now()->timestamp) {
            return false;
        }

        $normalized = strtoupper(preg_replace('/\s+/', '', (string) $input));
        if (strlen($normalized) !== 6) {
            return false;
        }

        $expected = hash_hmac('sha256', $normalized, (string) config('app.key'));

        return hash_equals($storedHash, $expected);
    }

    private function verifyTurnstile(?string $token, ?string $ip): bool
    {
        if (! filled($token)) {
            return false;
        }

        try {
            $response = Http::asForm()
                ->timeout(6)
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret' => config('services.turnstile.secret_key'),
                    'response' => $token,
                    'remoteip' => $ip,
                ]);

            return (bool) ($response->json('success') ?? false);
        } catch (\Throwable) {
            return false;
        }
    }

    private function renderSvg(string $code): string
    {
        $colors = ['#023AA9', '#C0102A', '#0B0F1A', '#374054'];
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="210" height="64" viewBox="0 0 210 64" role="img" aria-label="Security verification code">';
        $svg .= '<rect width="210" height="64" rx="8" fill="#F0F4FF" stroke="#CBD6F3" stroke-width="1.5"/>';

        // Decoy arcs/lines
        for ($i = 0; $i < 5; $i++) {
            $x1 = random_int(0, 60);
            $y1 = random_int(6, 58);
            $x2 = random_int(150, 210);
            $y2 = random_int(6, 58);
            $cx = random_int(60, 150);
            $cy = random_int(4, 60);
            $stroke = $i % 2 === 0 ? '#B9C3DA' : '#CBD6F3';
            $svg .= "<path d=\"M {$x1} {$y1} Q {$cx} {$cy} {$x2} {$y2}\" fill=\"none\" stroke=\"{$stroke}\" stroke-width=\"1.4\"/>";
        }

        // Noise dots
        for ($i = 0; $i < 28; $i++) {
            $cx = random_int(8, 202);
            $cy = random_int(8, 56);
            $r = random_int(1, 2);
            $dotColor = $i % 3 === 0 ? '#7D8AA8' : '#C9D1E5';
            $svg .= "<circle cx=\"{$cx}\" cy=\"{$cy}\" r=\"{$r}\" fill=\"{$dotColor}\"/>";
        }

        // Characters
        $chars = str_split($code);
        foreach ($chars as $idx => $ch) {
            $x = 22 + ($idx * 29) + random_int(-3, 3);
            $y = 43 + random_int(-5, 5);
            $rot = random_int(-18, 18);
            $color = $colors[array_rand($colors)];
            $svg .= "<text x=\"{$x}\" y=\"{$y}\" fill=\"{$color}\" font-family=\"Consolas, 'Courier New', monospace\" font-size=\"28\" font-weight=\"800\" transform=\"rotate({$rot} {$x} {$y})\">{$ch}</text>";
        }

        $svg .= '</svg>';

        return $svg;
    }
}
