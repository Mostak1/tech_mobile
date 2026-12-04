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

        return Str::slug($raw) ?: 'tenant_' . $this->id;
    }
}
