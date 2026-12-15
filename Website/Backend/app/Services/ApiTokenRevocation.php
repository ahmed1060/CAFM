<?php

namespace App\Services;

use App\Enums\UserStatusEnum;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Signs a user out of their API sessions after a security change (P1-14, SEC-07).
 *
 * - Suspended or deactivated: every token is deleted.
 * - New password (change, reset, admin edit, activation): every token is deleted,
 *   except the token of the request that changed the user's own password, so the
 *   device that made the change stays signed in.
 */
class ApiTokenRevocation
{
    public function afterUserUpdated(User $user): void
    {
        $deactivated = $user->wasChanged('status') && ! self::isActive($user);
        $passwordChanged = $user->wasChanged('password');

        if (! $deactivated && ! $passwordChanged) {
            return;
        }

        $keep = $deactivated ? null : $this->ownCurrentTokenId($user);

        $user->tokens()
            ->when($keep !== null, fn ($query) => $query->whereKeyNot($keep))
            ->delete();
    }

    /**
     * Sanctum refuses a token whose user is no longer active, even if a change
     * skipped the model events (for example a direct database update).
     */
    public static function tokenIsAllowed(PersonalAccessToken $token, bool $isValid): bool
    {
        if (! $isValid || ! ApiTokenLifetime::withinLifetime($token)) {
            return false;
        }

        $owner = $token->tokenable;

        return ! $owner instanceof User || self::isActive($owner);
    }

    private static function isActive(User $user): bool
    {
        return (int) $user->status === UserStatusEnum::ACTIVE;
    }

    private function ownCurrentTokenId(User $user): ?int
    {
        $actor = Auth::user();
        $token = $user->currentAccessToken()
            ?? ($actor instanceof User && $actor->is($user) ? $actor->currentAccessToken() : null);

        return $token instanceof PersonalAccessToken && $token->exists ? (int) $token->getKey() : null;
    }
}
