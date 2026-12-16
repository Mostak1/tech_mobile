<?php

namespace App\Services;

use App\Http\Middleware\IdentifyTenant;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\TenantActivityLog;
use App\Models\User;
use App\Support\SuperAdminContext;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Laravel\Passport\ClientRepository;
use PDO;
use RuntimeException;

class TenantProvisioningService
{
    public function __construct(
        protected TenantConnectionManager $connectionManager
    ) {}

    /**
     * Normalize user input (full domain or shorthand subdomain) into [domain, subdomain, identifier].
     */
    public function parseHostTarget(string $input): array
    {
        $cleaned = SuperAdminContext::normalizeHost($input);
        if ($cleaned === '') {
            throw new RuntimeException('A valid domain or subdomain is required.');
        }

        $adminDomain = SuperAdminContext::normalizeHost(config('tenancy.admin_domain', 'pos.techseba.com'));
        if ($cleaned === $adminDomain) {
            throw new RuntimeException("Cannot register the Super Admin main domain [{$adminDomain}] as a tenant.");
        }

        if (str_contains($cleaned, '.')) {
            if (! preg_match('/^[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)+$/', $cleaned)) {
                throw new RuntimeException("Invalid domain format [{$cleaned}].");
            }

            return [
                'domain' => $cleaned,
                'subdomain' => null,
                'identifier' => Str::slug($cleaned),
            ];
        }

        $subdomain = strtolower(Str::slug($cleaned));
        if ($subdomain === '') {
            throw new RuntimeException('Invalid subdomain format.');
        }

        $centralSubdomains = config('tenancy.central_subdomains', []);
        if (in_array($subdomain, $centralSubdomains, true)) {
            throw new RuntimeException("Subdomain [{$subdomain}] is reserved for central administration. Enter a full domain or another subdomain.");
        }

        return [
            'domain' => null,
            'subdomain' => $subdomain,
            'identifier' => $subdomain,
        ];
    }

    /**
     * Test connectivity to an existing MySQL database and check if it is blank.
     */
    public function testDatabaseConnection(
        string $host,
        string $port,
        string $database,
        string $username,
        string $password
    ): array {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $database);

        $pdo = new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 5,
        ]);

        $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);

        return [
            'connected' => true,
            'table_count' => count($tables),
            'is_blank' => count($tables) === 0,
            'tables' => $tables,
        ];
    }

    /**
     * Provision a new blank POS tenant against a pre-created cPanel database (or optionally create DB).
     */
    public function provision(array $data, ?string $requestIp = null): array
    {
        @set_time_limit(300);
        @ini_set('max_execution_time', '300');

        $name = trim((string) ($data['name'] ?? ''));
        $hostTarget = $this->parseHostTarget((string) ($data['domain_or_subdomain'] ?? ''));
        $storeHostRaw = trim((string) ($data['store_domain_or_subdomain'] ?? ''));
        $storeTarget = $storeHostRaw !== '' ? $this->parseHostTarget($storeHostRaw) : ['subdomain' => null, 'domain' => null];
        $storeTheme = trim((string) ($data['store_theme'] ?? 'default')) ?: 'default';

        $dbHost = trim((string) ($data['database_host'] ?? '127.0.0.1')) ?: '127.0.0.1';
        $dbPort = trim((string) ($data['database_port'] ?? '3306')) ?: '3306';
        $dbName = trim((string) ($data['database_name'] ?? ''));
        $dbUser = trim((string) ($data['database_username'] ?? ''));
        $dbPass = (string) ($data['database_password'] ?? '');

        $adminEmail = trim((string) ($data['admin_email'] ?? ''));
        $adminPassword = (string) ($data['admin_password'] ?? '');
        $adminName = trim((string) ($data['admin_name'] ?? 'Admin')) ?: 'Admin';

        $createDbIfMissing = (bool) ($data['create_db_if_missing'] ?? false);
        $allowNonEmptyDb = (bool) ($data['allow_non_empty_db'] ?? false);

        if ($name === '' || $dbName === '' || $dbUser === '' || $adminEmail === '' || $adminPassword === '') {
            throw new RuntimeException('Business name, database credentials, and admin credentials are all required.');
        }

        // Verify Landlord tables exist
        if (! Schema::connection('landlord')->hasTable('tenants')) {
            throw new RuntimeException('Landlord database tables are not initialized yet. Please initialize Landlord DB first.');
        }

        // Check duplicate domain / subdomain
        if ($hostTarget['domain'] !== null) {
            $exists = Tenant::on('landlord')->where('domain', $hostTarget['domain'])->exists();
            if ($exists) {
                throw new RuntimeException("Domain [{$hostTarget['domain']}] is already registered.");
            }
        }
        if ($hostTarget['subdomain'] !== null) {
            $exists = Tenant::on('landlord')->where('subdomain', $hostTarget['subdomain'])->exists();
            if ($exists) {
                throw new RuntimeException("Subdomain [{$hostTarget['subdomain']}] is already registered.");
            }
        }

        // Optional local dev DB auto-creation
        if ($createDbIfMissing) {
            if (! preg_match('/^[A-Za-z0-9_]+$/', $dbName)) {
                throw new RuntimeException('Database name may only contain letters, numbers, and underscores when auto-creating.');
            }
            DB::statement("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");
        }

        // Test connection to the target cPanel database before touching anything
        $probe = $this->testDatabaseConnection($dbHost, $dbPort, $dbName, $dbUser, $dbPass);
        if (! $probe['is_blank'] && ! $allowNonEmptyDb) {
            throw new RuntimeException(
                "Target database [{$dbName}] is not blank ({$probe['table_count']} tables found). Please provide an empty database created in cPanel."
            );
        }

        $loginUrl = $this->buildTenantUrl($hostTarget);
        $artisanOutput = [];

        try {
            $this->connectionManager->connectToCredentials(
                $dbHost,
                $dbPort,
                $dbName,
                $dbUser,
                $dbPass,
                $hostTarget['identifier']
            );

            // 1. Run all application + OAuth migrations on the blank tenant database
            Artisan::call('migrate', [
                '--database' => 'tenant',
                '--force' => true,
            ]);
            $artisanOutput[] = trim(Artisan::output());

            // 2. Run initial seeders (roles, permissions, currency, settings, default warehouse)
            Artisan::call('db:seed', [
                '--database' => 'tenant',
                '--force' => true,
            ]);
            $artisanOutput[] = trim(Artisan::output());

            // 2b. Seed default e-commerce CMS pages, blogs, banners, and demo coupon
            Artisan::call('db:seed', [
                '--database' => 'tenant',
                '--class' => 'Database\\Seeders\\EcommerceCmsDemoSeeder',
                '--force' => true,
            ]);
            $artisanOutput[] = trim(Artisan::output());

            // 3. Ensure Passport encryption keys exist and create OAuth clients in tenant DB
            $this->ensurePassportClients($loginUrl);

            // 4. Configure the initial Owner/Admin user (replace seeded placeholder admin@example.com)
            $this->configureInitialAdminUser($name, $adminName, $adminEmail, $adminPassword);

            // 5. Update basic company settings with new business details
            $this->configureInitialSettings($name, $adminEmail);
        } finally {
            $this->connectionManager->purgeTenant();
        }

        // 6. Register tenant in Landlord database only after full provisioning succeeds
        $tenant = Tenant::on('landlord')->create([
            'name' => $name,
            'subdomain' => $hostTarget['subdomain'],
            'domain' => $hostTarget['domain'],
            'store_subdomain' => $storeTarget['subdomain'],
            'store_domain' => $storeTarget['domain'],
            'store_theme' => $storeTheme,
            'store_mode' => in_array($data['store_mode'] ?? 'preview', ['preview', 'live'], true) ? $data['store_mode'] : 'preview',
            'database_name' => $dbName,
            'database_host' => $dbHost,
            'database_port' => $dbPort,
            'database_username' => $dbUser,
            'database_password' => Crypt::encryptString($dbPass),
            'admin_email' => $adminEmail,
            'status' => 'active',
        ]);

        TenantActivityLog::on('landlord')->create([
            'tenant_id' => $tenant->id,
            'action' => 'provisioned',
            'description' => "Provisioned blank POS tenant [{$name}] on [".($tenant->domain ?: $tenant->subdomain)."] using DB [{$dbName}].",
            'ip_address' => $requestIp,
        ]);

        IdentifyTenant::clearTenantCache($tenant);

        return [
            'tenant' => $tenant,
            'login_url' => $loginUrl,
            'output' => implode("\n", array_filter($artisanOutput)),
        ];
    }

    protected function ensurePassportClients(string $appUrl): void
    {
        if (! file_exists(storage_path('oauth-private.key')) || ! file_exists(storage_path('oauth-public.key'))) {
            Artisan::call('passport:keys', ['--force' => true]);
        }

        if (Schema::hasTable('oauth_personal_access_clients') && DB::table('oauth_personal_access_clients')->count() === 0) {
            $clientRepository = app(ClientRepository::class);
            $clientRepository->createPersonalAccessClient(null, 'Laravel Personal Access Client', $appUrl);
            $clientRepository->createPasswordGrantClient(null, 'Laravel Password Grant Client', $appUrl);
        }
    }

    protected function configureInitialAdminUser(string $businessName, string $adminName, string $email, string $password): void
    {
        $user = User::find(1);
        $attributes = [
            'firstname' => $adminName,
            'lastname' => $businessName,
            'username' => $adminName,
            'email' => $email,
            'password' => Hash::make($password),
            'phone' => '0123456789',
            'avatar' => 'no_avatar.png',
            'statut' => 1,
            'role_id' => 1,
            'is_all_warehouses' => 1,
            'record_view' => 1,
        ];

        if ($user) {
            $user->update($attributes);
        } else {
            $user = User::create($attributes);
        }

        if (Schema::hasTable('role_user')) {
            $user->roles()->syncWithoutDetaching([1]);
        }
    }

    protected function configureInitialSettings(string $businessName, string $adminEmail): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        $setting = Setting::first();
        if ($setting) {
            $setting->update([
                'CompanyName' => $businessName,
                'app_name' => $businessName,
                'page_title_suffix' => $businessName,
                'email' => $adminEmail,
            ]);
        }
    }

    protected function buildTenantUrl(array $hostTarget): string
    {
        if (! empty($hostTarget['domain'])) {
            return 'https://'.$hostTarget['domain'];
        }

        $adminDomain = SuperAdminContext::normalizeHost(config('tenancy.admin_domain', 'pos.techseba.com'));
        $parts = explode('.', $adminDomain);
        if (count($parts) >= 3) {
            array_shift($parts);
        }
        $baseDomain = implode('.', $parts) ?: 'techseba.com';

        return 'https://'.$hostTarget['subdomain'].'.'.$baseDomain;
    }
}
