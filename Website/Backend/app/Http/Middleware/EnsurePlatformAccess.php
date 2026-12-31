<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\PlatformAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Where a user may work: the web, the mobile app or both (owner decisions, Dec 22 and Dec 28).
 * Each client says which one it is with the X-Client header, and each of its calls is checked
 * here, so closing one locks the user out of it on the next call (the client then signs out).
 *
 * The header can be left out by a hand-made client, so this limits where a user works; it is not
 * a security boundary: what the user may do is always the permissions.
 */
class EnsurePlatformAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $refusal = $user instanceof User ? PlatformAccess::refusal($user, PlatformAccess::client($request)) : null;

        return $refusal !== null ? response()->json($refusal, 403) : $next($request);
    }
}
