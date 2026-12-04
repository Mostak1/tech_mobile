<?php

namespace App\Http\Middleware;

use App\Support\SuperAdminContext;
use Closure;
use Illuminate\Http\Request;

class EnsureLandlordSuperAdmin
{
    /**
     * Restrict access strictly to the configured Super Admin user on the main domain.
     */
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (! SuperAdminContext::isAllowed($request, $user)) {
            if ($request->expectsJson() || $request->is('api/*') || $request->is('landlord/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Access denied. Tenant management is restricted to the Super Admin on the main domain.',
                ], 403);
            }

            abort(403, 'Access denied. Tenant management is restricted to the Super Admin on the main domain.');
        }

        return $next($request);
    }
}
