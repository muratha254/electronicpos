<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VendorIsolation
{
    /**
     * Handle an incoming request.
     * Automatically scope queries to the user's vendor
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth()->user();

        if ($user && !$user->isSuperAdmin()) {
            // Non-super admin users can only access their vendor's data
            $request->merge(['vendor_id' => $user->vendor_id]);
        }

        return $next($request);
    }
}













