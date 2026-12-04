<?php

namespace App\Services;

use App\Models\Tenant;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class TenantConnectionManager
{
    protected static ?Tenant $currentTenant = null;

    protected ?string $originalDefaultConnection = null;
    protected ?string $originalCachePrefix = null;
    protected ?string $originalSessionCookie = null;
    protected ?string $originalPublicRoot = null;
    protected ?string $originalLocalRoot = null;
    protected ?string $originalPublicUrl = null;

    /**
     * Switch database connection and application scope to target tenant.
     */
    public function setTenant(Tenant $tenant): void
    {
        $this->captureOriginalConfig();
        static::$currentTenant = $tenant;

        $host = ! empty($tenant->database_host)
            ? $tenant->database_host
            : config('database.connections.mysql.host', '127.0.0.1');
        $port = ! empty($tenant->database_port)
            ? (string) $tenant->database_port
            : (string) config('database.connections.mysql.port', '3306');
        $username = ! empty($tenant->database_username)
            ? $tenant->database_username
            : config('database.connections.mysql.username', 'root');

        $password = (string) config('database.connections.mysql.password', '');
        if (! empty($tenant->database_password)) {
            try {
                $password = Crypt::decryptString($tenant->database_password);
            } catch (\Exception $e) {
                $password = $tenant->database_password;
            }
        }

        $identifier = $tenant->identifier();

        $this->applyTenantConnection($host, $port, $tenant->database_name, $username, $password);

        Config::set('cache.prefix', 'tenant_' . $tenant->id . '_cache');
        Config::set('session.cookie', 'tenant_' . $identifier . '_session');
        Config::set('session.domain', null);

        $tenantStoragePath = storage_path('app/tenants/' . $identifier);
        Config::set('filesystems.disks.public.root', $tenantStoragePath . '/public');
        Config::set('filesystems.disks.local.root', $tenantStoragePath . '/private');
        Config::set('filesystems.disks.public.url', '/storage/tenants/' . $identifier);
    }

    /**
     * Temporarily switch the default database connection to a target database using raw credentials
     * (used during tenant provisioning before the Tenant model is persisted).
     */
    public function connectToCredentials(
        string $host,
        string $port,
        string $database,
        string $username,
        string $password,
        string $identifier
    ): void {
        $this->captureOriginalConfig();
        $this->applyTenantConnection($host, $port, $database, $username, $password);

        $tenantStoragePath = storage_path('app/tenants/' . $identifier);
        File::ensureDirectoryExists($tenantStoragePath . '/public');
        File::ensureDirectoryExists($tenantStoragePath . '/private');

        Config::set('filesystems.disks.public.root', $tenantStoragePath . '/public');
        Config::set('filesystems.disks.local.root', $tenantStoragePath . '/private');
        Config::set('filesystems.disks.public.url', '/storage/tenants/' . $identifier);
    }

    public static function getTenant(): ?Tenant
    {
        return static::$currentTenant;
    }

    /**
     * Purge tenant connection context and restore original defaults.
     */
    public function purgeTenant(): void
    {
        static::$currentTenant = null;
        DB::purge('tenant');

        DB::setDefaultConnection($this->originalDefaultConnection ?: config('database.default', 'mysql'));

        if ($this->originalCachePrefix !== null) {
            Config::set('cache.prefix', $this->originalCachePrefix);
        }
        if ($this->originalSessionCookie !== null) {
            Config::set('session.cookie', $this->originalSessionCookie);
        }
        if ($this->originalPublicRoot !== null) {
            Config::set('filesystems.disks.public.root', $this->originalPublicRoot);
        }
        if ($this->originalLocalRoot !== null) {
            Config::set('filesystems.disks.local.root', $this->originalLocalRoot);
        }
        if ($this->originalPublicUrl !== null) {
            Config::set('filesystems.disks.public.url', $this->originalPublicUrl);
        }
    }

    protected function captureOriginalConfig(): void
    {
        if ($this->originalDefaultConnection === null) {
            $this->originalDefaultConnection = DB::getDefaultConnection();
            $this->originalCachePrefix = Config::get('cache.prefix');
            $this->originalSessionCookie = Config::get('session.cookie');
            $this->originalPublicRoot = Config::get('filesystems.disks.public.root');
            $this->originalLocalRoot = Config::get('filesystems.disks.local.root');
            $this->originalPublicUrl = Config::get('filesystems.disks.public.url');
        }
    }

    protected function applyTenantConnection(
        string $host,
        string $port,
        string $database,
        string $username,
        string $password
    ): void {
        Config::set('database.connections.tenant.host', $host);
        Config::set('database.connections.tenant.port', $port);
        Config::set('database.connections.tenant.database', $database);
        Config::set('database.connections.tenant.username', $username);
        Config::set('database.connections.tenant.password', $password);

        DB::purge('tenant');
        DB::reconnect('tenant');
        DB::setDefaultConnection('tenant');
    }
}
