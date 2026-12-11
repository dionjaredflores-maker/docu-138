<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class FileStorageService
{
    public function usesSupabaseStorage(): bool
    {
        return filled(config('services.supabase.url'))
            && filled(config('services.supabase.service_role_key'));
    }

    /**
     * @return array{disk: string, path: string}
     */
    public function storeUploadedFile(UploadedFile $file, string $directory): array
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: 'bin');
        $filename = uniqid('att_', true) . '.' . $ext;
        $relativePath = trim($directory, '/') . '/' . $filename;
        $contents = file_get_contents($file->getRealPath());

        if ($this->usesSupabaseStorage()) {
            if ($this->putToSupabase($relativePath, $contents, $file->getMimeType() ?: 'application/octet-stream')) {
                return ['disk' => 'supabase', 'path' => $relativePath];
            }
        }

        Storage::disk('local')->put($relativePath, $contents);

        return ['disk' => 'local', 'path' => $relativePath];
    }

    /**
     * @return array{disk: string, path: string}
     */
    public function storeBinary(string $relativePath, string $contents, string $mimeType = 'application/pdf'): array
    {
        $relativePath = ltrim($relativePath, '/');

        if ($this->usesSupabaseStorage()) {
            if ($this->putToSupabase($relativePath, $contents, $mimeType)) {
                return ['disk' => 'supabase', 'path' => $relativePath];
            }
        }

        Storage::disk('local')->put($relativePath, $contents);

        return ['disk' => 'local', 'path' => $relativePath];
    }

    public function getBinary(string $disk, string $path): ?string
    {
        if ($disk === 'supabase' && $this->usesSupabaseStorage()) {
            $base = rtrim((string) config('services.supabase.url'), '/');
            $bucket = (string) config('services.supabase.bucket', 'docu138-private');
            $key = (string) config('services.supabase.service_role_key');

            $resp = Http::withHeaders([
                'apikey' => $key,
                'Authorization' => "Bearer {$key}",
            ])->timeout(15)->get("{$base}/storage/v1/object/{$bucket}/{$path}");

            if ($resp->successful()) {
                return $resp->body();
            }
        }

        if (Storage::disk('local')->exists($path)) {
            return Storage::disk('local')->get($path);
        }

        return null;
    }

    public function streamResponse(string $disk, string $path, string $filename, string $mimeType, bool $download = false): Response
    {
        $bytes = $this->getBinary($disk, $path);
        abort_if($bytes === null, 404, 'File not found.');

        $disposition = $download ? 'attachment' : 'inline';
        $safeName = str_replace(['"', '\\', "\r", "\n"], '', $filename);

        return response($bytes, 200, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => "{$disposition}; filename=\"{$safeName}\"",
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function putToSupabase(string $relativePath, string $contents, string $mimeType): bool
    {
        try {
            $base = rtrim((string) config('services.supabase.url'), '/');
            $bucket = (string) config('services.supabase.bucket', 'docu138-private');
            $key = (string) config('services.supabase.service_role_key');

            $resp = Http::withHeaders([
                'apikey' => $key,
                'Authorization' => "Bearer {$key}",
                'x-upsert' => 'true',
            ])
                ->withBody($contents, $mimeType)
                ->timeout(15)
                ->post("{$base}/storage/v1/object/{$bucket}/{$relativePath}");

            return $resp->successful();
        } catch (\Throwable) {
            return false;
        }
    }
}
