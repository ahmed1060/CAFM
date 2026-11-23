<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ValidateLicenseKey
{
    public const LICENSED_ABILITY = 'licensed';

    /**
     * License validation is currently disabled — all requests pass through.
     */
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }
}
