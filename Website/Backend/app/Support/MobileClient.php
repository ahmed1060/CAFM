<?php

namespace App\Support;

use Illuminate\Http\Request;

/** Owner decision (Dec 22): how the API tells a call from the mobile app (see EnsureMobileAccess). */
final class MobileClient
{
    public const HEADER = 'X-Client';

    public const VALUE = 'mobile';

    public const DENIED_CODE = 'mobile_access_denied';

    public const DENIED_MESSAGE = 'Your role can\'t use the mobile app. Please use the web app or contact your administrator.';

    public static function is(Request $request): bool
    {
        return strtolower(trim((string) $request->header(self::HEADER))) === self::VALUE;
    }
}
