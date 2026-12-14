<?php

namespace App\Http\Middleware;

use App\Services\TwoFactorAuthentication;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class EnsureTwoFactorVerified
{
    public function __construct(private TwoFactorAuthentication $twoFactor)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $token = $user->currentAccessToken();
        if ($token instanceof PersonalAccessToken && in_array(TwoFactorAuthentication::PENDING_ABILITY, $token->abilities ?? [], true)) {
            return response()->json(['message' => 'Two-factor verification is required.', 'code' => 'two_factor_required'], 403);
        }

        if (! $user->tokenCan(TwoFactorAuthentication::VERIFIED_ABILITY) && $this->twoFactor->isRequiredFor($user)) {
            return response()->json(['message' => 'Sign in again to verify your account.'], 401);
        }

        return $next($request);
    }
}
