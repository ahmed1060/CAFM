<?php

namespace App\Http\Middleware;

use App\Enums\PermissionEnum;
use App\Support\MobileClient;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Owner decision (Dec 22): a role without `mobile.access` can't use the mobile app. The app says
 * it is the mobile app with the X-Client header; each of its calls is checked here, so turning the
 * switch off on the Roles screen locks those users out on their next call (the app then signs out).
 *
 * The header can be left out by a hand-made client, so this limits where a role works; it is not a
 * security boundary (the same user can use the web app).
 */
class EnsureMobileAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && MobileClient::is($request) && ! $user->can(PermissionEnum::MOBILE_ACCESS)) {
            return response()->json([
                'message' => MobileClient::DENIED_MESSAGE,
                'code' => MobileClient::DENIED_CODE,
            ], 403);
        }

        return $next($request);
    }
}
