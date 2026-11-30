<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Services\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IdentifyTenantByApiKey
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->header('X-Api-Key');

        $tenant = $key ? Tenant::where('api_key_hash', Tenant::hashKey($key))->first() : null;

        if (! $tenant) {
            return ApiResponse::error('Invalid API key', 401);
        }

        app()->instance('tenant', $tenant);

        return $next($request);
    }
}
