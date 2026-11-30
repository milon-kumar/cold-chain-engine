<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Services\ApiResponse;

class IdentifyTenantByUser
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $tenantId = $request->header('X-Tenant-ID');

        if (! $user || ! $tenantId || (int) $tenantId !== $user->tenant_id) {
            return ApiResponse::error('Not found', 404);
        }

        app()->instance('tenant', $user->tenant);

        return $next($request);
    }
}
