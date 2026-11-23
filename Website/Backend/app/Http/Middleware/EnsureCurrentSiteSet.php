<?php

namespace App\Http\Middleware;

use App\Enums\SiteStatusEnum;
use App\Enums\UserRoleEnum;
use App\Models\Site;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class EnsureCurrentSiteSet
{
    /**
     * Ensure non-admin has current_site_id set and has access to it.
     * Super admin and company admin are skipped. Apply to site-scoped list and create routes.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        if ($user->isSuperAdmin() || $user->isCompanyAdmin()) {
            return $next($request);
        }

        if ($user->current_site_id === null) {
            return response()->json([
                'message' => 'Current site not set. Please select a site.',
            ], 422);
        }

        Gate::authorize('access-site', $user->current_site_id);

        $site = Site::query()->find($user->current_site_id);
        $pendingOnboarding = $site && (int) $site->status === SiteStatusEnum::PENDING_ONBOARDING;
        $siteManager = $user->hasRole(UserRoleEnum::SITE_MANAGER);
        if (! $site || ($pendingOnboarding && ! $siteManager)) {
            return response()->json([
                'message' => 'Your assigned site is currently inactive. Please contact your administrator.',
            ], 403);
        }

        return $next($request);
    }
}
