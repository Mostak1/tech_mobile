<?php

use App\Http\Middleware\IdentifyTenant;
use App\Models\StoreSetting;
use App\Services\TenantConnectionManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;

if (! function_exists('store_settings')) {
    function store_settings(): StoreSetting
    {
        $tenant = TenantConnectionManager::getTenant();
        $cacheKey = $tenant ? 'tenant_' . $tenant->id . '_store_settings' : 'store_settings';

        return Cache::remember($cacheKey, 600, function () {
            return StoreSetting::query()->first() ?? new StoreSetting;
        });
    }
}

if (! function_exists('clear_store_settings_cache')) {
    function clear_store_settings_cache(): void
    {
        $tenant = TenantConnectionManager::getTenant();
        $cacheKey = $tenant ? 'tenant_' . $tenant->id . '_store_settings' : 'store_settings';
        Cache::forget($cacheKey);
    }
}

if (! function_exists('store_url')) {
    /**
     * Build a storefront URL that works at root `/` on storefront domains
     * and under `/online_store` when previewed on a POS domain.
     */
    function store_url(string $path = ''): string
    {
        $clean = ltrim($path, '/');

        if (IdentifyTenant::isStorefrontMode()) {
            return url($clean === '' ? '/' : '/' . $clean);
        }

        return url($clean === '' ? '/online_store' : '/online_store/' . $clean);
    }
}

if (! function_exists('store_route')) {
    /**
     * Resolve a named storefront route for the active domain mode.
     */
    function store_route(string $name, array $parameters = [], bool $absolute = true): string
    {
        if (IdentifyTenant::isStorefrontMode()) {
            return route($name, $parameters, $absolute);
        }

        $previewName = 'preview.' . $name;
        if (app('router')->has($previewName)) {
            return route($previewName, $parameters, $absolute);
        }

        return route($name, $parameters, $absolute);
    }
}

if (! function_exists('store_active_theme')) {
    /**
     * Resolve the active storefront theme slug for the current tenant/store.
     * In multi-tenant mode, the Super Admin's tenant `store_theme` is authoritative.
     */
    function store_active_theme(?StoreSetting $settings = null): string
    {
        $tenant = TenantConnectionManager::getTenant();
        if ($tenant && ! empty($tenant->store_theme)) {
            $theme = preg_replace('/[^a-zA-Z0-9_-]/', '', trim((string) $tenant->store_theme));
            if ($theme !== '') {
                return $theme;
            }
        }

        $settings = $settings ?: store_settings();
        $theme = preg_replace('/[^a-zA-Z0-9_-]/', '', trim((string) ($settings->active_theme ?? 'default')));

        return $theme !== '' ? $theme : 'default';
    }
}

if (! function_exists('store_view')) {
    /**
     * Render a storefront view from the active theme if present, falling back to `store.*`.
     */
    function store_view(string $view, array $data = [], ?StoreSetting $settings = null)
    {
        $theme = store_active_theme($settings);

        if ($theme !== 'default') {
            $themedView = "themes.{$theme}.{$view}";
            if (View::exists($themedView)) {
                return view($themedView, $data);
            }
        }

        $defaultThemeView = "themes.default.{$view}";
        if (View::exists($defaultThemeView)) {
            return view($defaultThemeView, $data);
        }

        return view("store.{$view}", $data);
    }
}
