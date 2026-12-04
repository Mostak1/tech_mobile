<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Services\TenantConnectionManager;
use App\Support\SuperAdminContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class IdentifyTenant
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        $host = SuperAdminContext::normalizeHost($request->getHost());
        $subdomain = $this->extractSubdomain($host);
        $adminHost = SuperAdminContext::normalizeHost(config('tenancy.admin_domain', 'pos.techseba.com'));

        // 1. Main / Super Admin domain runs on the primary database (unless overridden by DEFAULT_TENANT_SUBDOMAIN)
        if ($host !== '' && $host === $adminHost) {
            $defaultSubdomain = config('tenancy.default_tenant_subdomain');
            if (! empty($defaultSubdomain)) {
                $tenant = $this->findActiveTenantBySubdomain($defaultSubdomain);
                if ($tenant) {
                    app(TenantConnectionManager::class)->setTenant($tenant);
                }
            }

            return $next($request);
        }

        // 2. Match exact custom domain or full subdomain first (e.g. shop2.techseba.com or newshop.com)
        if ($host !== '') {
            $tenant = $this->findActiveTenantByDomain($host);
            if ($tenant) {
                app(TenantConnectionManager::class)->setTenant($tenant);
                return $next($request);
            }
        }

        // 3. Match shorthand subdomain (e.g. shop2.techseba.com -> 'shop2')
        if (! empty($subdomain)) {
            $tenant = $this->findActiveTenantBySubdomain($subdomain);
            if ($tenant) {
                app(TenantConnectionManager::class)->setTenant($tenant);
                return $next($request);
            }
        }

        // 4. Localhost / IP / Central subdomains pass through to primary database
        if (empty($subdomain) || $this->isCentralDomain($subdomain)) {
            $defaultSubdomain = config('tenancy.default_tenant_subdomain');
            if (! empty($defaultSubdomain)) {
                $tenant = $this->findActiveTenantBySubdomain($defaultSubdomain);
                if ($tenant) {
                    app(TenantConnectionManager::class)->setTenant($tenant);
                }
            }

            return $next($request);
        }

        abort(404, "Tenant account [{$host}] does not exist or is suspended.");
    }

    /**
     * Clear cached tenant lookup entries when a tenant is created or updated.
     */
    public static function clearTenantCache(Tenant $tenant): void
    {
        if (! empty($tenant->domain)) {
            Cache::store('file')->forget('landlord_tenant_domain_' . md5(strtolower($tenant->domain)));
        }
        if (! empty($tenant->subdomain)) {
            Cache::store('file')->forget('landlord_tenant_' . strtolower($tenant->subdomain));
        }
    }

    protected function findActiveTenantByDomain(string $domain): ?Tenant
    {
        $key = 'landlord_tenant_domain_' . md5($domain);
        $cached = Cache::store('file')->get($key);
        if ($cached instanceof Tenant) {
            return $cached;
        }

        try {
            $tenant = Tenant::on('landlord')
                ->where('domain', $domain)
                ->where('status', 'active')
                ->first();

            if ($tenant) {
                Cache::store('file')->put($key, $tenant, 300);
            }

            return $tenant;
        } catch (\Throwable $e) {
            return null;
        }
    }

    protected function findActiveTenantBySubdomain(string $subdomain): ?Tenant
    {
        $subdomain = strtolower($subdomain);
        $key = 'landlord_tenant_' . $subdomain;
        $cached = Cache::store('file')->get($key);
        if ($cached instanceof Tenant) {
            return $cached;
        }

        try {
            $tenant = Tenant::on('landlord')
                ->where('subdomain', $subdomain)
                ->where('status', 'active')
                ->first();

            if ($tenant) {
                Cache::store('file')->put($key, $tenant, 300);
            }

            return $tenant;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Extract subdomain from request host header.
     */
    protected function extractSubdomain(string $host): ?string
    {
        $host = explode(':', $host)[0];
        $parts = explode('.', $host);

        if (count($parts) <= 1 || filter_var($host, FILTER_VALIDATE_IP)) {
            return null;
        }

        if (count($parts) >= 2) {
            return strtolower($parts[0]);
        }

        return null;
    }

    /**
     * Check if subdomain belongs to central admin / landlord app.
     */
    protected function isCentralDomain(string $subdomain): bool
    {
        $centralDomains = config('tenancy.central_subdomains', ['www', 'admin', 'central', 'landlord', 'app', 'pos', 'main']);

        return in_array(strtolower($subdomain), $centralDomains, true);
    }
}
