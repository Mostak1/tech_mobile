<?php

namespace App\Routing;

use App\Http\Middleware\IdentifyTenant;
use Illuminate\Http\Request;
use Illuminate\Routing\Matching\ValidatorInterface;
use Illuminate\Routing\Route;

class TenantModeValidator implements ValidatorInterface
{
    /**
     * Validate a given rule against a route and request.
     */
    public function matches(Route $route, Request $request): bool
    {
        $requiredMode = $route->getAction('tenant_mode');

        if ($requiredMode === null) {
            return true;
        }

        $isStorefront = IdentifyTenant::isStorefrontMode();

        if ($requiredMode === 'storefront') {
            return $isStorefront;
        }

        if ($requiredMode === 'pos') {
            return ! $isStorefront;
        }

        return true;
    }
}
