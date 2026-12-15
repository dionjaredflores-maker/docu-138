<?php

namespace App\Services;

class TotpService
{
    private const BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public function generateSecret(int $byteLength = 20): string
    {
        return $this->base32Encode(random_bytes($byteLength));
    }

    public function provisioningUri(string $email, string $secret, string $issuer = 'iAppsTondo-MIS'): string
    {
        $label = rawurlencode($issuer . ':' . $email);
        $issuerEnc = rawurlencode($issuer);

        return "otpauth://totp/{$label}?secret={$secret}&issuer={$issuerEnc}&algorithm=SHA1&digits=6&period=30";
    }

    public function verifyCode(string $secret, string $code, int $window = 1): bool
    {
        $code = preg_replace('/\s+/', '', trim($code));
        if (! preg_match('/^\d{6}$/', $code)) {
            return false;
        }

        $key = $this->base32Decode($secret);
        if ($key === '') {
            return false;
        }

        $timeSlice = (int) floor(time() / 30);

        for ($offset = -$window; $offset <= $window; $offset++) {
            $expected = $this->hotp($key, $timeSlice + $offset);
            if (hash_equals($expected, $code)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Generates a 6-digit TOTP code for the given counter offset (used in tests and verification).
     */
    public function codeAt(string $secret, ?int $timestamp = null): string
    {
        $key = $this->base32Decode($secret);
        $slice = (int) floor(($timestamp ?? time()) / 30);

        return $this->hotp($key, $slice);
    }

    /**
     * @return list<string>
     */
    public function generateRecoveryCodes(int $count = 6): array
    {
        $codes = [];
        for ($i = 0; $i < $count; $i++) {
            $raw = strtoupper(bin2hex(random_bytes(4)));
            $codes[] = substr($raw, 0, 4) . '-' . substr($raw, 4, 4);
        }

        return $codes;
    }

    /**
     * @param list<string> $codes
     * @return list<string>
     */
    public function hashRecoveryCodes(array $codes): array
    {
        return array_values(array_map(
            fn (string $c) => hash('sha256', strtoupper(str_replace(['-', ' '], '', $c))),
            $codes
        ));
    }

    /**
     * Consumes a matching recovery code in-place if valid.
     *
     * @param list<string> $hashedCodes
     */
    public function consumeRecoveryCode(array &$hashedCodes, string $input): bool
    {
        $normalized = hash('sha256', strtoupper(str_replace(['-', ' '], '', trim($input))));

        foreach ($hashedCodes as $idx => $stored) {
            if (is_string($stored) && hash_equals($stored, $normalized)) {
                unset($hashedCodes[$idx]);
                $hashedCodes = array_values($hashedCodes);

                return true;
            }
        }

        return false;
    }

    private function hotp(string $key, int $counter): string
    {
        // Pack 64-bit unsigned big-endian counter
        $high = ($counter >> 32) & 0xFFFFFFFF;
        $low = $counter & 0xFFFFFFFF;
        $binCounter = pack('NN', $high, $low);

        $hash = hash_hmac('sha1', $binCounter, $key, true);
        $offset = ord($hash[19]) & 0x0F;

        $binary = ((ord($hash[$offset]) & 0x7F) << 24)
            | ((ord($hash[$offset + 1]) & 0xFF) << 16)
            | ((ord($hash[$offset + 2]) & 0xFF) << 8)
            | (ord($hash[$offset + 3]) & 0xFF);

        return str_pad((string) ($binary % 1000000), 6, '0', STR_PAD_LEFT);
    }

    private function base32Encode(string $data): string
    {
        $bits = '';
        $len = strlen($data);
        for ($i = 0; $i < $len; $i++) {
            $bits .= str_pad(decbin(ord($data[$i])), 8, '0', STR_PAD_LEFT);
        }

        $out = '';
        foreach (str_split($bits, 5) as $chunk) {
            if (strlen($chunk) < 5) {
                $chunk = str_pad($chunk, 5, '0', STR_PAD_RIGHT);
            }
            $out .= self::BASE32_ALPHABET[bindec($chunk)];
        }

        return $out;
    }

    private function base32Decode(string $secret): string
    {
        $secret = strtoupper(preg_replace('/[^A-Z2-7]/', '', $secret));
        if ($secret === '') {
            return '';
        }

        $bits = '';
        $len = strlen($secret);
        for ($i = 0; $i < $len; $i++) {
            $pos = strpos(self::BASE32_ALPHABET, $secret[$i]);
            if ($pos === false) {
                continue;
            }
            $bits .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
        }

        $out = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $out .= chr(bindec($byte));
            }
        }

        return $out;
    }
}
