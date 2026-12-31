<?php

namespace App\Http\Middleware;

use App\Support\MobileClient;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A7 (docs/v2/API-STANDARDS.md): an app older than LOWEST_APP_VERSION is asked to update before anything
 * else, sign-in included. The app shows its update screen for this code.
 */
class EnsureAppVersion
{
    public function handle(Request $request, Closure $next): Response
    {
        // The app's picture loader sends no headers, whatever the app's version.
        if ($request->routeIs('media.file') || ! MobileClient::outdated($request)) {
            return $next($request);
        }

        return response()->json([
            'message' => __('messages.app.update_required'),
            'code' => MobileClient::OUTDATED_CODE,
        ], Response::HTTP_UPGRADE_REQUIRED);
    }
}
