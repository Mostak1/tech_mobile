<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Super Admin Landlord Domain & Email
    |--------------------------------------------------------------------------
    |
    | Access to the Tenant Setup / Landlord Management Panel is strictly
    | restricted to requests arriving on this domain AND authenticated as
    | this exact Super Admin user email.
    |
    */
    'admin_domain' => env('TENANT_ADMIN_DOMAIN', 'pos.techseba.com'),

    'admin_email' => env('TENANT_ADMIN_EMAIL', 'mdmostaka@gmail.com'),

    /*
    |--------------------------------------------------------------------------
    | Local Development Override
    |--------------------------------------------------------------------------
    |
    | Keep false in production so only the exact admin_domain is allowed.
    | Set TENANT_ADMIN_ALLOW_LOCALHOST=true in local .env if testing locally.
    |
    */
    'allow_localhost' => filter_var(env('TENANT_ADMIN_ALLOW_LOCALHOST', false), FILTER_VALIDATE_BOOLEAN),

    /*
    |--------------------------------------------------------------------------
    | Central Subdomains & Tenant Defaults
    |--------------------------------------------------------------------------
    */
    'central_subdomains' => array_values(array_unique(array_merge(
        ['www', 'admin', 'central', 'landlord', 'app', 'pos', 'main'],
        array_filter(array_map('trim', explode(',', (string) env('CENTRAL_SUBDOMAINS', ''))))
    ))),

    'default_tenant_subdomain' => env('DEFAULT_TENANT_SUBDOMAIN'),

    'db_prefix' => env('DB_TENANT_PREFIX', 'tenant_'),
];
