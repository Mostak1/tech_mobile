<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\StorefrontV1ThemeService;
use Illuminate\Http\JsonResponse;

class StorefrontV1ConfigController extends Controller
{
    public function __construct(private readonly StorefrontV1ThemeService $themeService) {}

    public function activeTheme(): JsonResponse
    {
        return response()->json([
            'data' => $this->themeService->publicConfiguration(),
        ]);
    }

    public function layout(string $page): JsonResponse
    {
        $allowed = ['home', 'shop', 'category', 'product', 'contact', 'about', 'cart', 'checkout', 'login', 'register', 'content'];
        abort_unless(in_array($page, $allowed, true), 404);

        $config = $this->themeService->publicConfiguration();
        $themeId = (string) ($config['active_theme']['id'] ?? 'theme-a');

        return response()->json([
            'data' => $this->themeService->layout($themeId, $page),
        ]);
    }
}
