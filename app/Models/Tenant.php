<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Tenant extends Model
{
    use HasFactory;

    protected $connection = 'landlord';

    protected $table = 'tenants';

    protected $fillable = [
        'name',
        'subdomain',
        'domain',
        'store_subdomain',
        'store_domain',
        'store_theme',
        'store_mode',
        'database_name',
        'database_host',
        'database_port',
        'database_username',
        'database_password',
        'admin_email',
        'status',
    ];

    protected $hidden = [
        'database_password',
    ];

    public function activityLogs()
    {
        return $this->hasMany(TenantActivityLog::class, 'tenant_id');
    }

    /**
     * Stable identifier used for tenant session cookies, cache keys, and storage directories.
     */
    public function identifier(): string
    {
        $raw = ! empty($this->subdomain) ? $this->subdomain : (string) $this->domain;

        return Str::slug($raw) ?: 'tenant_'.$this->id;
    }

    /**
     * Resolve the public storefront base URL for this tenant, if configured.
     */
    public function storeUrl(?string $scheme = null, ?string $baseDomain = null): ?string
    {
        $scheme = $scheme ?: (request()->isSecure() ? 'https' : 'http');

        if (! empty($this->store_domain)) {
            return $scheme.'://'.ltrim($this->store_domain, '/');
        }

        if (! empty($this->store_subdomain)) {
            $host = $baseDomain ?: preg_replace('/^[^.]+\./', '', request()->getHost());

            return $scheme.'://'.strtolower($this->store_subdomain).'.'.$host;
        }

        return null;
    }
}
