<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

/**
 * Public, non-secret settings for the Android/iOS apps: the AdMob IDs set
 * in the admin area. The app should still show ads only to adults (as
 * the website does) and follow Google's rules for apps used by children.
 */
class MobileConfigController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $admob = (array) config('keymaster.admob');
        // Empty .env values arrive as '': send null so the app can tell "not set".
        $ids = fn (mixed $ids): array => array_map(fn ($v) => is_string($v) && $v !== '' ? $v : null, (array) $ids);

        return response()->json([
            'app' => config('app.name'),
            'admob' => [
                'enabled' => (bool) ($admob['enabled'] ?? false),
                'android' => $ids($admob['android'] ?? []),
                'ios' => $ids($admob['ios'] ?? []),
            ],
        ])->setPublic()->setMaxAge(300);
    }
}
