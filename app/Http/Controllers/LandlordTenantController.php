<?php

namespace App\Http\Controllers;

use App\Http\Middleware\IdentifyTenant;
use App\Models\Tenant;
use App\Models\TenantActivityLog;
use App\Services\TenantConnectionManager;
use App\Services\TenantProvisioningService;
use App\Support\SuperAdminContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

class LandlordTenantController extends Controller
{
    public function __construct(
        protected TenantProvisioningService $provisioningService,
        protected TenantConnectionManager $connectionManager
    ) {}

    /**
     * Check Landlord DB initialization status and fetch registered tenants.
     */
    public function status()
    {
        $initialized = false;
        $dbError = null;
        $tenants = collect();

        try {
            $initialized = Schema::connection('landlord')->hasTable('tenants');
            if ($initialized && ! Schema::connection('landlord')->hasColumn('tenants', 'domain')) {
                Artisan::call('migrate', [
                    '--path' => 'database/migrations/landlord',
                    '--database' => 'landlord',
                    '--force' => true,
                ]);
            }
            if ($initialized && ! Schema::connection('landlord')->hasColumn('tenants', 'store_mode')) {
                Schema::connection('landlord')->table('tenants', function ($table) {
                    $table->string('store_mode', 20)->default('live')->after('store_theme');
                });
            }
            if ($initialized) {
                $tenants = Tenant::on('landlord')->orderBy('id', 'desc')->get();
            }
        } catch (\Throwable $e) {
            $dbError = $e->getMessage();
        }

        return response()->json([
            'success' => true,
            'initialized' => $initialized,
            'db_error' => $dbError,
            'admin_domain' => SuperAdminContext::normalizeHost(config('tenancy.admin_domain', 'pos.techseba.com')),
            'admin_email' => config('tenancy.admin_email', 'mdmostaka@gmail.com'),
            'landlord_database' => config('database.connections.landlord.database'),
            'main_database' => config('database.connections.mysql.database'),
            'tenants' => $tenants,
        ]);
    }

    /**
     * Initialize Landlord database tables (tenants, tenant_activity_logs).
     */
    public function initLandlordDb()
    {
        try {
            Artisan::call('migrate', [
                '--path' => 'database/migrations/landlord',
                '--database' => 'landlord',
                '--force' => true,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Landlord database tables initialized successfully!',
                'output' => trim(Artisan::output()),
            ], 200);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to initialize landlord database: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * List all tenants registered in Landlord database.
     */
    public function index()
    {
        try {
            if (! Schema::connection('landlord')->hasTable('tenants')) {
                return response()->json([
                    'success' => true,
                    'initialized' => false,
                    'count' => 0,
                    'tenants' => [],
                ], 200);
            }

            $tenants = Tenant::on('landlord')->orderBy('id', 'desc')->get();

            return response()->json([
                'success' => true,
                'initialized' => true,
                'count' => $tenants->count(),
                'tenants' => $tenants,
            ], 200);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fetching tenants: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Test connectivity to a cPanel MySQL database before provisioning.
     */
    public function testDbConnection(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'database_host' => 'nullable|string|max:191',
            'database_port' => 'nullable|string|max:10',
            'database_name' => 'required|string|max:191',
            'database_username' => 'required|string|max:191',
            'database_password' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $result = $this->provisioningService->testDatabaseConnection(
                trim((string) ($request->input('database_host') ?: '127.0.0.1')),
                trim((string) ($request->input('database_port') ?: '3306')),
                trim((string) $request->input('database_name')),
                trim((string) $request->input('database_username')),
                (string) ($request->input('database_password') ?? '')
            );

            return response()->json([
                'success' => true,
                'is_blank' => $result['is_blank'],
                'table_count' => $result['table_count'],
                'message' => $result['is_blank']
                    ? 'Database connection successful! The database is blank and ready for setup.'
                    : "Connected, but database already has {$result['table_count']} table(s). Please use an empty database.",
            ], 200);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Database connection failed: '.$e->getMessage(),
            ], 422);
        }
    }

    /**
     * Provision a new blank POS business on a pre-created cPanel database & domain/subdomain.
     */
    public function createTenant(Request $request)
    {
        $domainOrSubdomain = $request->input('domain_or_subdomain') ?: $request->input('subdomain');
        $dbName = $request->input('database_name') ?: $request->input('db_name');
        $adminEmail = $request->input('admin_email') ?: $request->input('email');
        $adminPassword = $request->input('admin_password') ?: $request->input('password');

        $payload = [
            'name' => $request->input('name'),
            'domain_or_subdomain' => $domainOrSubdomain,
            'store_domain_or_subdomain' => $request->input('store_domain_or_subdomain'),
            'store_theme' => $request->input('store_theme', 'default'),
            'store_mode' => $request->input('store_mode', 'preview'),
            'database_host' => $request->input('database_host') ?: '127.0.0.1',
            'database_port' => $request->input('database_port') ?: '3306',
            'database_name' => $dbName,
            'database_username' => $request->input('database_username'),
            'database_password' => $request->input('database_password') ?? '',
            'admin_name' => $request->input('admin_name') ?: 'Admin',
            'admin_email' => $adminEmail,
            'admin_password' => $adminPassword,
            'create_db_if_missing' => (bool) $request->input('create_db_if_missing', false),
            'allow_non_empty_db' => (bool) $request->input('allow_non_empty_db', false),
        ];

        $validator = Validator::make($payload, [
            'name' => 'required|string|max:255',
            'domain_or_subdomain' => 'required|string|max:255',
            'store_domain_or_subdomain' => 'nullable|string|max:255',
            'store_theme' => 'nullable|string|max:64',
            'store_mode' => 'nullable|in:preview,live',
            'database_host' => 'required|string|max:191',
            'database_port' => 'required|string|max:10',
            'database_name' => 'required|string|max:191',
            'database_username' => 'required|string|max:191',
            'database_password' => 'nullable|string|max:255',
            'admin_email' => 'required|email|max:191',
            'admin_password' => 'required|string|min:6|max:191',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $result = $this->provisioningService->provision($payload, $request->ip());
            $tenant = $result['tenant'];

            return response()->json([
                'success' => true,
                'message' => "Business [{$tenant->name}] successfully provisioned!",
                'tenant' => $tenant,
                'login_url' => $result['login_url'],
                'output' => $result['output'],
            ], 201);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Update a tenant's public storefront domain/subdomain and assigned theme.
     */
    public function updateStoreConfig(Request $request, int $id)
    {
        $validator = Validator::make($request->all(), [
            'store_domain' => 'nullable|string|max:255',
            'store_subdomain' => 'nullable|string|max:100',
            'store_theme' => 'nullable|string|max:64',
            'store_mode' => 'nullable|in:preview,live',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $tenant = Tenant::on('landlord')->findOrFail($id);
            IdentifyTenant::clearTenantCache($tenant);

            if ($request->has('store_domain')) {
                $domain = strtolower(trim((string) $request->input('store_domain')));
                $tenant->store_domain = $domain !== '' ? $domain : null;
            }
            if ($request->has('store_subdomain')) {
                $sub = strtolower(trim((string) $request->input('store_subdomain')));
                $tenant->store_subdomain = $sub !== '' ? $sub : null;
            }
            if ($request->filled('store_theme')) {
                $tenant->store_theme = trim((string) $request->input('store_theme'));
            }
            if ($request->filled('store_mode')) {
                $tenant->store_mode = trim((string) $request->input('store_mode'));
            }

            $tenant->save();
            IdentifyTenant::clearTenantCache($tenant);

            TenantActivityLog::on('landlord')->create([
                'tenant_id' => $tenant->id,
                'action' => 'store_config_updated',
                'description' => "Updated storefront config: domain=[{$tenant->store_domain}], subdomain=[{$tenant->store_subdomain}], theme=[{$tenant->store_theme}], mode=[{$tenant->store_mode}].",
                'ip_address' => $request->ip(),
            ]);

            return response()->json([
                'success' => true,
                'message' => "Storefront configuration updated for [{$tenant->name}].",
                'tenant' => $tenant,
            ], 200);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update store configuration: '.$e->getMessage(),
            ], 422);
        }
    }

    /**
     * Toggle tenant active / suspended status.
     */
    public function toggleStatus(Request $request, int $id)
    {
        try {
            $tenant = Tenant::on('landlord')->findOrFail($id);
            $newStatus = $tenant->status === 'active' ? 'suspended' : 'active';
            $tenant->status = $newStatus;
            $tenant->save();

            IdentifyTenant::clearTenantCache($tenant);

            TenantActivityLog::on('landlord')->create([
                'tenant_id' => $tenant->id,
                'action' => 'status_changed',
                'description' => "Tenant status changed to [{$newStatus}].",
                'ip_address' => $request->ip(),
            ]);

            return response()->json([
                'success' => true,
                'message' => "Tenant [{$tenant->name}] is now {$newStatus}.",
                'tenant' => $tenant,
            ], 200);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update status: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Run pending migrations on a specific database connection and return the exact list of executed migrations.
     */
    protected function runMigrationsForConnection(string $connection, ?string $path = null): array
    {
        $before = Schema::connection($connection)->hasTable('migrations')
            ? DB::connection($connection)->table('migrations')->pluck('migration')->all()
            : [];

        $params = [
            '--database' => $connection,
            '--force' => true,
        ];
        if ($path !== null) {
            $params['--path'] = $path;
        }

        Artisan::call('migrate', $params);
        $output = trim(Artisan::output());

        $after = Schema::connection($connection)->hasTable('migrations')
            ? DB::connection($connection)->table('migrations')->pluck('migration')->all()
            : [];

        $migrated = array_values(array_diff($after, $before));

        return [
            'migrated' => $migrated,
            'migrated_count' => count($migrated),
            'nothing_migrated' => count($migrated) === 0,
            'output' => $output,
        ];
    }

    /**
     * Build a consistent JSON response from per-target migration results.
     */
    protected function buildMigrationResponse(array $results, string $scopeLabel)
    {
        $totalMigrated = collect($results)->sum('migrated_count');
        $errorCount = collect($results)->where('status', 'error')->count();
        $allFailed = count($results) > 0 && $errorCount === count($results);

        if ($allFailed) {
            $firstError = collect($results)->firstWhere('status', 'error')['error'] ?? 'Unknown migration error.';

            return response()->json([
                'success' => false,
                'has_errors' => true,
                'nothing_migrated' => false,
                'total_migrated' => 0,
                'message' => "{$scopeLabel} migration failed: {$firstError}",
                'results' => $results,
            ], 500);
        }

        if ($totalMigrated === 0 && $errorCount === 0) {
            $message = "Nothing migrated. {$scopeLabel} already up to date.";
        } elseif ($errorCount > 0) {
            $message = "{$scopeLabel}: {$totalMigrated} migration(s) executed, {$errorCount} target(s) failed.";
        } else {
            $message = "{$scopeLabel}: {$totalMigrated} migration(s) executed successfully.";
        }

        return response()->json([
            'success' => true,
            'has_errors' => $errorCount > 0,
            'nothing_migrated' => $totalMigrated === 0 && $errorCount === 0,
            'total_migrated' => $totalMigrated,
            'message' => $message,
            'results' => $results,
        ], 200);
    }

    /**
     * Run database migrations for the Super Admin main project database (and landlord registry database).
     */
    public function migrateSuperAdmin()
    {
        @set_time_limit(300);

        $targets = [
            [
                'target' => 'Super Admin (Main Project)',
                'connection' => 'mysql',
                'database' => config('database.connections.mysql.database'),
                'path' => null,
            ],
            [
                'target' => 'Landlord Registry',
                'connection' => 'landlord',
                'database' => config('database.connections.landlord.database'),
                'path' => 'database/migrations/landlord',
            ],
        ];

        $results = [];
        foreach ($targets as $item) {
            try {
                $res = $this->runMigrationsForConnection($item['connection'], $item['path']);
                $results[] = [
                    'target' => $item['target'],
                    'database' => $item['database'],
                    'status' => $res['nothing_migrated'] ? 'nothing_migrated' : 'migrated',
                    'migrated' => $res['migrated'],
                    'migrated_count' => $res['migrated_count'],
                    'output' => $res['output'],
                    'error' => null,
                ];
            } catch (\Throwable $e) {
                $results[] = [
                    'target' => $item['target'],
                    'database' => $item['database'],
                    'status' => 'error',
                    'migrated' => [],
                    'migrated_count' => 0,
                    'output' => '',
                    'error' => $e->getMessage(),
                ];
            }
        }

        return $this->buildMigrationResponse($results, 'Super Admin');
    }

    /**
     * Run database migrations for a specific tenant or all active tenants.
     */
    public function migrateTenants(Request $request)
    {
        @set_time_limit(300);

        try {
            $tenantId = $request->input('tenant_id');
            $query = Tenant::on('landlord')->where('status', 'active');
            if ($tenantId) {
                $query->where('id', $tenantId);
            }

            $tenants = $query->get();
            if ($tenants->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'has_errors' => true,
                    'nothing_migrated' => false,
                    'total_migrated' => 0,
                    'message' => 'No active tenants found to migrate.',
                    'results' => [],
                ], 404);
            }

            $results = [];
            foreach ($tenants as $tenant) {
                $label = $tenant->name.' ('.($tenant->domain ?: $tenant->subdomain).')';
                try {
                    $this->connectionManager->setTenant($tenant);
                    $res = $this->runMigrationsForConnection('tenant');
                    $results[] = [
                        'target' => $label,
                        'tenant_id' => $tenant->id,
                        'database' => $tenant->database_name,
                        'status' => $res['nothing_migrated'] ? 'nothing_migrated' : 'migrated',
                        'migrated' => $res['migrated'],
                        'migrated_count' => $res['migrated_count'],
                        'output' => $res['output'],
                        'error' => null,
                    ];
                } catch (\Throwable $e) {
                    $results[] = [
                        'target' => $label,
                        'tenant_id' => $tenant->id,
                        'database' => $tenant->database_name,
                        'status' => 'error',
                        'migrated' => [],
                        'migrated_count' => 0,
                        'output' => '',
                        'error' => $e->getMessage(),
                    ];
                } finally {
                    $this->connectionManager->purgeTenant();
                }
            }

            $scopeLabel = $tenantId && $tenants->count() === 1
                ? $tenants->first()->name
                : 'Tenant databases';

            return $this->buildMigrationResponse($results, $scopeLabel);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'has_errors' => true,
                'nothing_migrated' => false,
                'total_migrated' => 0,
                'message' => 'Migration failed: '.$e->getMessage(),
                'results' => [],
            ], 500);
        }
    }
}
