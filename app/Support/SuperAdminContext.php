<?php

namespace App\Support;

use App\Models\User;
use App\Services\TenantConnectionManager;
use Illuminate\Http\Request;

class SuperAdminContext
{
    /**
     * Normalize a domain or full URL to lowercase hostname without port.
     */
    public static function normalizeHost(?string $hostOrUrl): string
    {
        $value = trim((string) $hostOrUrl);
        if ($value === '') {
            return '';
        }

        if (str_contains($value, '://')) {
            $parsed = parse_url($value, PHP_URL_HOST);
            if (is_string($parsed) && $parsed !== '') {
                $value = $parsed;
            }
        } else {
            $value = explode('/', $value)[0];
            $value = explode(':', $value)[0];
        }

        return strtolower(trim($value));
    }

    /**
     * Check whether the current request is served on the configured Super Admin domain
     * and not inside an active tenant database context.
     */
    public static function isAdminDomain(Request $request): bool
    {
        if (TenantConnectionManager::getTenant() !== null) {
            return false;
        }

        $currentHost = self::normalizeHost($request->getHost());
        $allowedHost = self::normalizeHost(config('tenancy.admin_domain', 'pos.techseba.com'));

        if ($currentHost === '' || $allowedHost === '') {
            return false;
        }

        if ($currentHost === $allowedHost) {
            return true;
        }

        if (config('tenancy.allow_localhost', false) && in_array($currentHost, ['localhost', '127.0.0.1'], true)) {
            return true;
        }

        return false;
    }

    /**
     * Check whether the authenticated user matches the configured Super Admin email and is active.
     */
    public static function isSuperAdminUser(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        if (isset($user->statut) && (int) $user->statut !== 1) {
            return false;
        }

        $adminEmail = strtolower(trim((string) config('tenancy.admin_email', 'mdmostaka@gmail.com')));
        $userEmail = strtolower(trim((string) ($user->email ?? '')));

        return $adminEmail !== '' && $userEmail === $adminEmail;
    }

    /**
     * Verify both domain and Super Admin user identity.
     */
    public static function isAllowed(Request $request, ?User $user): bool
    {
        return self::isAdminDomain($request) && self::isSuperAdminUser($user);
    }
}
