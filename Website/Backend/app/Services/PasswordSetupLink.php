<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

/**
 * Issues a single-use link to the web "set a new password" page. Only a hash of the token is stored.
 */
class PasswordSetupLink
{
    public function issue(User $user, int $validMinutes): string
    {
        $token = bin2hex(random_bytes(32));

        $user->forceFill([
            'password_reset_otp' => null,
            'password_reset_otp_expires_at' => null,
            'password_reset_token' => Hash::make($token),
            'password_reset_token_expires_at' => now()->addMinutes($validMinutes),
        ])->save();

        $base = rtrim((string) config('app.frontend_url'), '/');
        $path = '/'.ltrim((string) config('app.frontend_reset_password_path', '/reset-password'), '/');

        return $base.$path.'?email='.urlencode($user->email).'&token='.urlencode($token);
    }
}
