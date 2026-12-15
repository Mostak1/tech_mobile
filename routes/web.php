<?php

use App\Http\Controllers\Admin\StoreSettingsController as AdminStoreSettings;
use App\Http\Controllers\Api\Store\AccountPagesController;
use App\Http\Controllers\Api\Store\CheckoutController;
use App\Http\Controllers\Api\Store\MessageController;
use App\Http\Controllers\Api\Store\MyOrdersApiController;
use App\Http\Controllers\Api\Store\NewsletterController;
use App\Http\Controllers\QuickBooksController;
use App\Http\Controllers\StoreAuthController;
use App\Http\Controllers\StoreFrontController;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Laravel\Passport\Passport;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
 */

// ------------------------------------------------------------------\\
// Passport::routes();

// Login route will be defined explicitly below with middleware

Route::get('password/find/{token}', 'PasswordResetController@find');

Route::get('/fix-storage', function () {
    $dirs = [
        storage_path('framework/sessions'),
        storage_path('framework/views'),
        storage_path('framework/cache/data'),
        storage_path('app/public'),
        storage_path('logs'),
        base_path('bootstrap/cache'),
    ];

    $created = [];
    foreach ($dirs as $dir) {
        if (! file_exists($dir)) {
            @mkdir($dir, 0775, true);
            $created[] = $dir;
        }
    }

    try {
        \Illuminate\Support\Facades\Artisan::call('config:clear');
        \Illuminate\Support\Facades\Artisan::call('cache:clear');
    } catch (\Throwable $e) {
        // ignore
    }

    return response()->json([
        'status' => true,
        'message' => 'All storage framework directories successfully created and permissions set!',
        'created_directories' => $created,
    ]);
});

Route::get('/clear-config', function () {
    $results = [];
    try {
        \Illuminate\Support\Facades\Artisan::call('config:clear');
        $results['config'] = \Illuminate\Support\Facades\Artisan::output();
    } catch (\Throwable $e) {
        $results['config'] = $e->getMessage();
    }

    try {
        \Illuminate\Support\Facades\Artisan::call('cache:clear');
        $results['cache'] = \Illuminate\Support\Facades\Artisan::output();
    } catch (\Throwable $e) {
        $results['cache'] = $e->getMessage();
    }

    try {
        \Illuminate\Support\Facades\Artisan::call('route:clear');
        $results['route'] = \Illuminate\Support\Facades\Artisan::output();
    } catch (\Throwable $e) {
        $results['route'] = $e->getMessage();
    }

    try {
        \Illuminate\Support\Facades\Artisan::call('view:clear');
        $results['view'] = \Illuminate\Support\Facades\Artisan::output();
    } catch (\Throwable $e) {
        $results['view'] = $e->getMessage();
    }

    return response()->json([
        'status' => true,
        'message' => 'Configuration, cache, routes, and compiled views cleared successfully!',
        'details' => $results,
    ]);
});

Route::get('/run-migration', function () {
    try {
        \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
        $output = \Illuminate\Support\Facades\Artisan::output();
        return response()->json([
            'status' => true,
            'message' => 'Database migration executed @successfully!',
            'output' => $output,
        ]);
    } catch (\Throwable $e) {
        return response()->json([
            'status' => false,
            'message' => 'Migration failed: ' . $e->getMessage(),
        ], 500);
    }
});

Route::get('/migrate', function () {
    try {
        \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
        $output = \Illuminate\Support\Facades\Artisan::output();
        return response()->json([
            'status' => true,
            'message' => 'Database migration executed successfully!',
            'output' => $output,
        ]);
    } catch (\Throwable $e) {
        return response()->json([
            'status' => false,
            'message' => 'Migration failed: ' . $e->getMessage(),
        ], 500);
    }
});

// One-time fresh DB seeder via URL (for cPanel without terminal).
// Strictly locked once users table has any row and restricted to the main Super Admin domain.
Route::get('/seed-fresh', function (HttpRequest $request) {
    if (! \App\Support\SuperAdminContext::isAdminDomain($request)) {
        return response()->json([
            'status' => false,
            'message' => 'Forbidden: allowed only on main domain.',
        ], 403);
    }

    if (! \Illuminate\Support\Facades\Schema::hasTable('users')) {
        return response()->json([
            'status' => false,
            'message' => 'Users table does not exist yet. Run /migrate first.',
        ], 422);
    }

    if (\Illuminate\Support\Facades\DB::table('users')->count() > 0) {
        return response()->json([
            'status' => false,
            'message' => 'Database is already seeded. This one-time endpoint is locked.',
        ], 403);
    }

    $password = (string) $request->query('password', '');
    if (strlen($password) < 6) {
        return response()->json([
            'status' => false,
            'message' => 'Please provide a password (minimum 6 characters), e.g. /seed-fresh?password=YourPassword123',
        ], 422);
    }

    try {
        \Illuminate\Support\Facades\Artisan::call('db:seed', ['--force' => true]);
        $adminEmail = config('tenancy.admin_email', 'mdmostaka@gmail.com');

        \Illuminate\Support\Facades\DB::table('users')
            ->where('id', 1)
            ->update([
                'email' => $adminEmail,
                'password' => \Illuminate\Support\Facades\Hash::make($password),
                'statut' => 1,
                'role_id' => 1,
                'is_all_warehouses' => 1,
                'record_view' => 1,
            ]);

        return response()->json([
            'status' => true,
            'message' => 'Fresh database seeded and Super Admin configured!',
            'admin_email' => $adminEmail,
            'next_step' => 'Now visit /fix-passport and then log in at /login',
            'output' => trim(\Illuminate\Support\Facades\Artisan::output()),
        ]);
    } catch (\Throwable $e) {
        return response()->json([
            'status' => false,
            'message' => 'Seeding failed: ' . $e->getMessage(),
        ], 500);
    }
});

Route::get('/repair-repurchased-serials', function () {
    try {
        \Illuminate\Support\Facades\Artisan::call('serials:repair-repurchased');
        $rawOutput = \Illuminate\Support\Facades\Artisan::output();
        $lines = array_values(array_filter(array_map('trim', explode("\n", $rawOutput))));

        return response()->json([
            'status' => true,
            'message' => 'Repurchased serial numbers scanned and repaired successfully!',
            'output' => $lines,
        ], 200, [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    } catch (\Throwable $e) {
        return response()->json([
            'status' => false,
            'message' => 'Failed to repair serial numbers: ' . $e->getMessage(),
        ], 500, [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }
});

Route::get('/repair-serials', function () {
    return redirect('/repair-repurchased-serials');
});

Route::get('/view-logs', function () {
    $logDir = storage_path('logs');
    $logFiles = glob($logDir . '/laravel*.log');
    if (empty($logFiles)) {
        return response('No log files found in: ' . $logDir, 200)
            ->header('Content-Type', 'text/plain');
    }
    usort($logFiles, function ($a, $b) {
        return filemtime($b) - filemtime($a);
    });
    $latestFile = $logFiles[0];
    $lines = file($latestFile);
    $lastLines = array_slice($lines, -200);

    $header = "=== Log File: " . basename($latestFile) . " (Timezone: " . config('app.timezone') . ") ===\n\n";
    return response($header . implode('', $lastLines), 200)
        ->header('Content-Type', 'text/plain');
});

Route::get('/fix-passport', function () {
    $results = [];
    try {
        \Illuminate\Support\Facades\Artisan::call('passport:keys', ['--force' => true]);
        $results['passport_keys'] = \Illuminate\Support\Facades\Artisan::output();
    } catch (\Throwable $e) {
        $results['passport_keys_error'] = $e->getMessage();
    }

    $pubKey = storage_path('oauth-public.key');
    $privKey = storage_path('oauth-private.key');

    @chmod($pubKey, 0644);
    @chmod($privKey, 0600);

    $clientsCreated = false;
    if (\Illuminate\Support\Facades\DB::table('oauth_clients')->count() === 0) {
        $clientId = \Illuminate\Support\Facades\DB::table('oauth_clients')->insertGetId([
            'user_id' => null,
            'name' => 'Laravel Personal Access Client',
            'secret' => \Illuminate\Support\Str::random(40),
            'provider' => null,
            'redirect' => 'http://localhost',
            'personal_access_client' => 1,
            'password_client' => 0,
            'revoked' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        \Illuminate\Support\Facades\DB::table('oauth_personal_access_clients')->insert([
            'client_id' => $clientId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        \Illuminate\Support\Facades\DB::table('oauth_clients')->insert([
            'user_id' => null,
            'name' => 'Laravel Password Grant Client',
            'secret' => \Illuminate\Support\Str::random(40),
            'provider' => 'users',
            'redirect' => 'http://localhost',
            'personal_access_client' => 0,
            'password_client' => 1,
            'revoked' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $clientsCreated = true;
    }

    return response()->json([
        'status' => true,
        'message' => 'Passport OAuth keys and clients setup successfully!',
        'public_key_exists' => file_exists($pubKey) && filesize($pubKey) > 0,
        'private_key_exists' => file_exists($privKey) && filesize($privKey) > 0,
        'oauth_clients_count' => \Illuminate\Support\Facades\DB::table('oauth_clients')->count(),
        'clients_created_now' => $clientsCreated,
        'details' => $results,
    ]);
});

// Route::middleware(['web','auth:web','Is_Active'])->group(function () {
//     Route::get('/admin/store/settings', [AdminStoreSettings::class, 'show']);
//     Route::post('/admin/store/settings', [AdminStoreSettings::class, 'update']);
// });

$installed = true;

// ------------------------------------------------------------------\\
// ONLINE STORE ROUTES (Only if installed)
if ($installed === true) {

    Route::middleware(['web', 'request.safety', 'store.enabled'])->group(function () {

        $registerStoreRoutes = function () {
            Route::get('/lang/{locale}', function ($locale) {
                $supported = ['en', 'fr', 'es', 'ar'];

                // Use provided locale if supported, otherwise fallback to 'en'
                $chosen = in_array($locale, $supported, true) ? $locale : 'en';

                // Store in session
                session(['locale' => $chosen]);

                // Optionally persist for a year via cookie
                Cookie::queue('locale', $chosen, 60 * 24 * 365, '/');

                return back();
            })->name('lang.switch');

            Route::get('/', [StoreFrontController::class, 'index'])->name('store.index');
            Route::get('/shop', [StoreFrontController::class, 'shop'])->name('store.shop');
            Route::get('/product/{id}', [StoreFrontController::class, 'product'])->where('id', '[0-9]+')->name('store.product.show');
            Route::get('/contact', [StoreFrontController::class, 'contact'])->name('store.contact');
            Route::get('/robots.txt', [StoreFrontController::class, 'robots'])->name('store.robots');
            Route::get('/sitemap.xml', [StoreFrontController::class, 'sitemap'])->name('store.sitemap');
            Route::post('/store/orders', [CheckoutController::class, 'store'])->name('store.orders.store');
            Route::post('/store/payment-intent', [CheckoutController::class, 'createPaymentIntent'])->name('store.payment.intent');
            Route::get('/collections/{slug}', [StoreFrontController::class, 'collection'])->name('store.collection.show');

            Route::post('/newsletter/subscribe', [NewsletterController::class, 'subscribe'])->name('newsletter.subscribe');
            Route::post('/contact/send', [MessageController::class, 'store'])->name('store.contact.send');
            Route::get('/search/suggestions', [StoreFrontController::class, 'searchSuggestions'])->name('store.search.suggestions');

            // Account pages (require login on 'store' guard)
            Route::middleware(['web', 'auth:store'])->group(function () {
                Route::get('/checkout', fn () => store_view('checkout'))->name('checkout');
                Route::get('/thank-you', fn () => store_view('thank-you'))->name('store.thankyou');

                Route::get('/account', [AccountPagesController::class, 'account'])->name('account');

                Route::put('/account', [AccountPagesController::class, 'update'])->name('account.update');

                Route::get('/account/orders', [AccountPagesController::class, 'orders'])
                    ->name('account.orders');

                Route::get('/account/orders/{id}', function ($id) {
                    // $s is likely shared via view composer; if not, fetch StoreSetting here
                    return store_view('order-show', ['id' => $id]);
                })->name('account.order.show');

                // Customer's own orders (JSON for the account orders table)
                Route::get('/my/orders', [MyOrdersApiController::class, 'index'])
                    ->name('my_orders.index');
                // (Optional) details endpoint if you add a “view” drawer/page:
                Route::get('/my/orders/{id}', [MyOrdersApiController::class, 'show'])
                    ->name('my_orders.show');
            });

            // Auth pages (only for guests of 'store' guard)
            Route::middleware('guest:store')->group(function () {
                Route::get('/store/login', [StoreAuthController::class, 'showLogin'])->name('store.login.show');
                Route::post('/store/login', [StoreAuthController::class, 'login'])->name('store.login');

                Route::get('/register', [StoreAuthController::class, 'showRegister'])->name('store.register.show');
                Route::post('/register', [StoreAuthController::class, 'register'])->name('store.register');
            });

            // Logout (must be logged in on 'store')
            Route::post('/store/logout', [StoreAuthController::class, 'logout'])
                ->middleware('auth:store')->name('store.logout');
        };

        // Dedicated public storefront domains/subdomains: serve directly at root `/`
        Route::group(['tenant_mode' => 'storefront'], $registerStoreRoutes);

        // POS domains: keep `/online_store` prefix as preview/fallback
        Route::group(['tenant_mode' => 'pos', 'prefix' => 'online_store', 'as' => 'preview.'], $registerStoreRoutes);
    });

} else {
    // if not installed: redirect all /online_store requests to /setup
    Route::any('/online_store/{any?}', function () {
        return redirect('/setup');
    })->where('any', '.*');
}

// ------------------------------------------------------------------\\

$installed = true;

if ($installed === false) {
    Route::get('/setup', [
        'uses' => 'SetupController@viewCheck',
    ])->name('setup');

    Route::get('/setup/step-1', [
        'uses' => 'SetupController@viewStep1',
    ]);

    Route::post('/setup/step-2', [
        'as' => 'setupStep1', 'uses' => 'SetupController@setupStep1',
    ]);

    Route::post('/setup/testDB', [
        'as' => 'testDB', 'uses' => 'TestDbController@testDB',
    ]);

    Route::get('/setup/step-2', [
        'uses' => 'SetupController@viewStep2',
    ]);

    Route::get('/setup/step-3', [
        'uses' => 'SetupController@viewStep3',
    ]);

    Route::get('/setup/finish', function () {

        return view('setup.finishedSetup');
    });

    Route::get('/setup/getNewAppKey', [
        'as' => 'getNewAppKey', 'uses' => 'SetupController@getNewAppKey',
    ]);

    Route::get('/setup/getPassport', [
        'as' => 'getPassport', 'uses' => 'SetupController@getPassport',
    ]);

    Route::get('/setup/getMegrate', [
        'as' => 'getMegrate', 'uses' => 'SetupController@getMegrate',
    ]);

    Route::post('/setup/step-3', [
        'as' => 'setupStep2', 'uses' => 'SetupController@setupStep2',
    ]);

    Route::post('/setup/step-4', [
        'as' => 'setupStep3', 'uses' => 'SetupController@setupStep3',
    ]);

    Route::post('/setup/step-5', [
        'as' => 'setupStep4', 'uses' => 'SetupController@setupStep4',
    ]);

    Route::post('/setup/lastStep', [
        'as' => 'lastStep', 'uses' => 'SetupController@lastStep',
    ]);

    Route::get('setup/lastStep', function () {
        return redirect('/setup', 301);
    });

} else {
    Route::get('/setup', function () {
        return redirect('/login');
    });
    Route::any('/setup/{vue}', function () {
        abort(403);
    });
}

Route::group(['middleware' => ['web', 'auth:web', 'Is_Active']], function () {

    // QuickBooks OAuth + status
    Route::get('/quickbooks/connect', [QuickBooksController::class, 'connect'])->name('quickbooks.connect');
    Route::get('/quickbooks/callback', [QuickBooksController::class, 'callback'])->name('quickbooks.callback');

    // Google Calendar OAuth (for booking events)
    Route::get('/google-calendar/connect', [\App\Http\Controllers\GoogleCalendarConnectController::class, 'connect'])->name('google_calendar.connect');
    Route::get('/google-calendar/callback', [\App\Http\Controllers\GoogleCalendarConnectController::class, 'callback'])->name('google_calendar.callback');
    Route::get('/google-calendar/disconnect', [\App\Http\Controllers\GoogleCalendarConnectController::class, 'disconnect'])->name('google_calendar.disconnect');

    // Browser-accessible whitelisted demo seeder (for cPanel without SSH)
    Route::get('/store/seed/{seeder}', function (string $seeder) {
        $allowed = [
            'BabyShopDemoSeeder' => \Database\Seeders\BabyShopDemoSeeder::class,
            'EcommerceCmsDemoSeeder' => \Database\Seeders\EcommerceCmsDemoSeeder::class,
            'BusinessRolesSeeder' => \Database\Seeders\BusinessRolesSeeder::class,
        ];
        if (! isset($allowed[$seeder])) {
            abort(404, 'Unknown seeder.');
        }

        \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);

        $class = $allowed[$seeder];
        (new $class)->run();

        return response()->json([
            'success' => true,
            'seeder' => $seeder,
            'host' => request()->getHost(),
            'message' => "{$seeder} executed successfully on this tenant database!",
        ]);
    });
});

// ------------------------------------------------------------------\\
// Client Portal - if no portal auth, send directly to login (no Vue app load)
Route::get('/portal/{vue?}', function (\Illuminate\Http\Request $request, $vue = null) {
    $installed = true;
    $guestSegments = ['login', 'set-password'];
    $isGuestPath = in_array($vue, $guestSegments, true);
    if (! \Illuminate\Support\Facades\Auth::guard('portal')->check() && ! $isGuestPath) {
        return redirect('/portal/login');
    }
    return view('portal');
})->where('vue', '.*')->middleware(['web']);

// ------------------------------------------------------------------\\

// Returns the current session's CSRF token. Used by the login form to refresh
// the _token field right before submit, so a stale cached page cannot cause 419.
// Must be registered BEFORE the authenticated /{vue?} wildcard below, otherwise
// the wildcard claims /csrf-token and the auth middleware returns 401.
Route::get('csrf-token', function (\Illuminate\Http\Request $request) {
    return response()
        ->json(['token' => csrf_token()])
        ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
})->middleware('web')->name('csrf.token');

Route::group(['tenant_mode' => 'pos', 'middleware' => ['web', 'auth:web', 'Is_Active', 'request.safety']], function () {

    Route::get('/{vue?}', function () {
            $installed = true;
            return view('layouts.master');
        })->where('vue', '^(?!api|setup|update|password|online_store|customer-display|quickbooks|portal|recruit|api-docs|csrf-token|login|logout).*$');

});

// Laravel 12 compatibility: define auth routes explicitly (laravel/ui optional)
Route::get('login', function (\Illuminate\Http\Request $request) {
    if (\App\Http\Middleware\IdentifyTenant::isStorefrontMode()) {
        if (\Illuminate\Support\Facades\Auth::guard('store')->check()) {
            return redirect(store_route('store.index'));
        }
        return app(\App\Http\Controllers\StoreAuthController::class)->showLogin($request);
    }
    return app(\App\Http\Controllers\Auth\LoginController::class)->showLoginForm();
})->name('login');

// 5 attempts per minute per IP — blocks credential-stuffing / brute force.
Route::post('login', function (\Illuminate\Http\Request $request) {
    if (\App\Http\Middleware\IdentifyTenant::isStorefrontMode()) {
        return app(\App\Http\Controllers\StoreAuthController::class)->login($request);
    }
    return app(\App\Http\Controllers\Auth\LoginController::class)->login($request);
})->middleware('throttle:5,1');

Route::post('logout', function (\Illuminate\Http\Request $request) {
    if (\App\Http\Middleware\IdentifyTenant::isStorefrontMode()) {
        return app(\App\Http\Controllers\StoreAuthController::class)->logout($request);
    }
    return app(\App\Http\Controllers\Auth\LoginController::class)->logout($request);
})->name('logout');

Route::group(['tenant_mode' => 'pos'], function () {

    // Password Reset Routes...
    Route::get('password/reset', 'Auth\\ForgotPasswordController@showLinkRequestForm')->name('password.request');
    // Throttle password-reset email requests to stop mailbox flooding.
    Route::post('password/email', 'Auth\\ForgotPasswordController@sendResetLinkEmail')
        ->middleware('throttle:5,10')->name('password.email');
    Route::get('password/reset/{token}', 'Auth\\ResetPasswordController@showResetForm')->name('password.reset');
    Route::post('password/reset', 'Auth\\ResetPasswordController@reset')
        ->middleware('throttle:5,10')->name('password.update');
});

// Email Verification Routes...
Route::get('email/verify', 'Auth\\VerificationController@show')->name('verification.notice');
Route::get('email/verify/{id}/{hash}', 'Auth\\VerificationController@verify')->name('verification.verify');
Route::post('email/resend', 'Auth\\VerificationController@resend')->name('verification.resend');

// ------------------------- -UPDATE ----------------------------------------\\

Route::group(['middleware' => ['web', 'auth:web', 'Is_Active']], function () {

    Route::get('/update', 'UpdateController@viewStep1');

    Route::get('/update/finish', function () {

        return view('update.finishedUpdate');
    });

    Route::post('/update/lastStep', [
        'as' => 'update_lastStep', 'uses' => 'UpdateController@lastStep',
    ]);

});

// -------------------- Public Invoice View (HMAC-signed, no login required) --------------------
Route::get('/invoice/{id}/{signature}', 'SalesController@publicInvoiceView')
    ->middleware(['web'])
    ->where('id', '[0-9]+')
    ->where('signature', '[a-f0-9]{32}');

// -------------------- Public Customer Display (token-guarded) --------------------
// Standalone public page that mounts its own Vue app. Does not affect existing SPA.
Route::get('/customer-display', function (HttpRequest $request) {
    $token = $request->query('token');
    if (! $token || $token !== cache('customer_display_token')) {
        abort(403, 'Unauthorized display access');
    }

    return view('customer_display');
})->middleware(['web']);

// -------------------- Landlord Multi-Tenant Management Routes --------------------
Route::prefix('landlord')
    ->middleware(['web', 'auth', App\Http\Middleware\EnsureLandlordSuperAdmin::class])
    ->group(function () {
        Route::get('/status', [App\Http\Controllers\LandlordTenantController::class, 'status']);
        Route::post('/init-db', [App\Http\Controllers\LandlordTenantController::class, 'initLandlordDb']);
        Route::get('/tenants', [App\Http\Controllers\LandlordTenantController::class, 'index']);
        Route::post('/tenants/create', [App\Http\Controllers\LandlordTenantController::class, 'createTenant']);
        Route::post('/tenants/{id}/store-config', [App\Http\Controllers\LandlordTenantController::class, 'updateStoreConfig'])
            ->where('id', '[0-9]+');
        Route::post('/migrate-tenants', [App\Http\Controllers\LandlordTenantController::class, 'migrateTenants']);
    });
