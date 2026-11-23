<?php

namespace App\Services;

use App\Models\DeviceToken;
use App\Models\User;
use App\Repositories\DeviceTokenRepository;
use Illuminate\Database\Eloquent\Collection;

class DeviceTokenService extends BaseService
{
    public function __construct(private DeviceTokenRepository $deviceTokenRepository)
    {
        parent::__construct($deviceTokenRepository);
    }

    /**
     * Register or update a device token for the authenticated user.
     */
    public function registerToken(User $user, string $token, ?string $platform = null, ?string $deviceName = null): void
    {
        $this->deviceTokenRepository->updateOrCreate(
            ['token' => $token],
            [
                'user_id' => $user->id,
                'platform' => $platform,
                'device_name' => $deviceName,
                'last_used_at' => now(),
            ]
        );
    }

    /**
     * Remove a device token (e.g. on logout from a device).
     */
    public function removeToken(User $user, string $token): void
    {
        DeviceToken::where('user_id', $user->id)
            ->where('token', $token)
            ->delete();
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
        DeviceToken::where('id', $id)->delete();
    }
}
