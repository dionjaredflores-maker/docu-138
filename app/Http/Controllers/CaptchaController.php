<?php

namespace App\Http\Controllers;

use App\Services\CaptchaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class CaptchaController extends Controller
{
    public function image(CaptchaService $captcha): Response
    {
        return response($captcha->generateSvg(), 200, [
            'Content-Type' => 'image/svg+xml; charset=utf-8',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
        ]);
    }

    public function refresh(CaptchaService $captcha): JsonResponse
    {
        return response()->json([
            'data_uri' => $captcha->generateDataUri(),
        ], 200, [
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
        ]);
    }
}
