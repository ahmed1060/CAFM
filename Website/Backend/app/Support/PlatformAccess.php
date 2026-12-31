<?php

namespace App\Support;

use App\Enums\PermissionEnum;
use App\Enums\UserRoleEnum;
use App\Models\User;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;

/**
 * Owner decision (Dec 28, IC-23): two boxes on the user, Web and Mobile, say where they may work.
 * The mobile app also needs the role's `mobile.access` (Dec 22, IC-10). A super admin always has both.
 */
final class PlatformAccess
{
    public const WEB_DENIED_CODE = 'web_access_denied';

    public const WEB_DENIED = 'Your account can\'t use the web app. Please use the mobile app or contact your administrator.';

    public const MOBILE_DENIED = 'Your account can\'t use the mobile app. Please use the web app or contact your administrator.';

    public const CHOOSE_ONE = 'Choose at least one: web or mobile.';

    public const ROLE_NEEDS_WEB = 'This role can\'t use the mobile app, so the user needs the web.';

    /** "web", "mobile" or an empty text: an app build older than the header, which is not checked. */
    public static function client(Request $request): string
    {
        return strtolower(trim((string) $request->header(MobileClient::HEADER)));
    }

    /** @return array{message: string, code: string}|null why this user can't work from this client */
    public static function refusal(User $user, string $client): ?array
    {
        if ($user->isSuperAdmin()) {
            return null;
        }

        return match (true) {
            $client === ApiTime::WEB_CLIENT && ! $user->web_access => ['message' => self::WEB_DENIED, 'code' => self::WEB_DENIED_CODE],
            $client === MobileClient::VALUE && ! $user->can(PermissionEnum::MOBILE_ACCESS) => ['message' => MobileClient::DENIED_MESSAGE, 'code' => MobileClient::DENIED_CODE],
            $client === MobileClient::VALUE && ! $user->mobile_access => ['message' => self::MOBILE_DENIED, 'code' => MobileClient::DENIED_CODE],
            default => null,
        };
    }

    /**
     * Why these two boxes can't be saved for this role: they would leave the user nowhere to work.
     *
     * @param  list<string>  $extra  the person's own permissions, which may open the app too (CC-50)
     */
    public static function problem(bool $web, bool $mobile, ?string $role, array $extra = []): ?string
    {
        if ($web || $role === UserRoleEnum::SUPER_ADMIN) {
            return null;
        }
        if (! $mobile) {
            return self::CHOOSE_ONE;
        }

        return in_array(PermissionEnum::MOBILE_ACCESS, $extra, true) || self::roleOpensMobile($role) ? null : self::ROLE_NEEDS_WEB;
    }

    /** A new technician or client starts on the app only (Moez, Dec 28), unless their role has no app. */
    public static function startsOnWeb(?string $role): bool
    {
        return ! in_array($role, [UserRoleEnum::TECHNICIAN, UserRoleEnum::CLIENT_USER], true) || ! self::roleOpensMobile($role);
    }

    private static function roleOpensMobile(?string $role): bool
    {
        return Role::query()->where('name', $role)
            ->whereHas('permissions', fn ($query) => $query->where('name', PermissionEnum::MOBILE_ACCESS))
            ->exists();
    }
}
