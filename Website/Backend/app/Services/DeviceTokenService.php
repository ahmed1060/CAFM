<?php

namespace App\Services;

use App\Models\DeviceToken;
use App\Models\User;
use App\Repositories\DeviceTokenRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Push device tokens (API-18, P1-21).
 *
 * A row means "this device is signed in as this user and may receive their pushes".
 * Rows are removed for good (no soft delete): the token column is unique, so a
 * soft-deleted row would block the same device from registering again.
 */
class DeviceTokenService extends BaseService
{
    /** Tokens unused for this many days are removed by `device-tokens:prune`. */
    public const STALE_AFTER_DAYS = 60;

    public function __construct(private DeviceTokenRepository $deviceTokenRepository)
    {
        parent::__construct($deviceTokenRepository);
    }

    /**
     * Register or update a device token for the given user. A token that belonged to
     * another user moves to this one, because the device is now signed in as them.
     */
    public function registerToken(User $user, string $token, ?string $platform = null, ?string $deviceName = null): void
    {
        DB::transaction(function () use ($user, $token, $platform, $deviceName) {
            $row = DeviceToken::withTrashed()->where('token', $token)->lockForUpdate()->first() ?? new DeviceToken(['token' => $token]);

            $row->forceFill([
                'user_id' => $user->id,
                'platform' => $platform ?? ($row->user_id === $user->id ? $row->platform : null),
                'device_name' => $deviceName ?? ($row->user_id === $user->id ? $row->device_name : null),
                'last_used_at' => now(),
                'deleted_at' => null,
            ])->save();

            $this->clearLegacyToken($token, exceptUserId: $user->id);
        });
    }

    /**
     * Remove a device token of this user (sign-out on that device).
     */
    public function removeToken(User $user, string $token): void
    {
        DeviceToken::withTrashed()
            ->where('user_id', $user->id)
            ->where('token', $token)
            ->forceDelete();

        $this->clearUsersLegacyToken($user, onlyIf: $token);
    }

    /**
     * Remove every device of this user, optionally keeping one token (the device
     * that made the change). Used when the user's sessions are revoked.
     */
    public function removeAllForUser(User $user, ?string $keepToken = null): void
    {
        DeviceToken::withTrashed()
            ->where('user_id', $user->id)
            ->when($keepToken !== null, fn ($query) => $query->where('token', '!=', $keepToken))
            ->forceDelete();

        $this->clearUsersLegacyToken($user, except: $keepToken);
    }

    /**
     * Get all tokens for a user, newest first.
     *
     * Preferring the most recently used/updated token avoids wasting FCM
     * attempts on stale devices when a user has accumulated many tokens.
     *
     * @return Collection
     */
    public function getUserTokens(User $user): Collection
    {
        return DeviceToken::where('user_id', $user->id)
            ->orderByDesc('last_used_at')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Delete a token by its primary key (used to prune stale/unregistered FCM tokens).
     */
    public function deleteById(int $id): void
    {
        DeviceToken::withTrashed()->whereKey($id)->forceDelete();
    }

    /**
     * Remove tokens not used for $days days, and any row left soft-deleted by
     * older code. Returns how many rows were removed.
     */
    public function pruneStale(int $days = self::STALE_AFTER_DAYS): int
    {
        $cutoff = now()->subDays($days);

        return DeviceToken::withTrashed()
            ->where(function ($query) use ($cutoff) {
                $query->whereNotNull('deleted_at')
                    ->orWhere(fn ($q) => $q->whereNotNull('last_used_at')->where('last_used_at', '<', $cutoff))
                    ->orWhere(fn ($q) => $q->whereNull('last_used_at')->where('updated_at', '<', $cutoff));
            })
            ->forceDelete();
    }

    /**
     * Cleared with a query, not a save, because this can run inside the user's own
     * "updated" event (session revocation), where a nested save is lost.
     */
    private function clearUsersLegacyToken(User $user, ?string $onlyIf = null, ?string $except = null): void
    {
        $values = ['fcm_token' => null, 'fcm_token_last_used_at' => null];
        $cleared = User::withTrashed()
            ->whereKey($user->getKey())
            ->whereNotNull('fcm_token')
            ->when($onlyIf !== null, fn ($query) => $query->where('fcm_token', $onlyIf))
            ->when($except !== null, fn ($query) => $query->where('fcm_token', '!=', $except))
            ->update($values);

        if ($cleared > 0) {
            $user->forceFill($values)->syncOriginalAttributes(array_keys($values));
        }
    }

    /**
     * The old single-token column on users is still used as a fallback for pushes.
     * A device belongs to one user, so no other user may keep its token there.
     */
    private function clearLegacyToken(string $token, int $exceptUserId): void
    {
        User::withTrashed()
            ->where('fcm_token', $token)
            ->whereKeyNot($exceptUserId)
            ->update(['fcm_token' => null, 'fcm_token_last_used_at' => null]);
    }
}
