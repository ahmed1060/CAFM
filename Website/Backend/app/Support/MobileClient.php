<?php

namespace App\Support;

use Illuminate\Http\Request;

/** Owner decision (Dec 22): how the API tells a call from the mobile app (see PlatformAccess). */
final class MobileClient
{
    public const HEADER = 'X-Client';

    public const VALUE = 'mobile';

    public const VERSION_HEADER = 'X-App-Version';

    public const OUTDATED_CODE = 'app_update_required';

    public const DENIED_CODE = 'mobile_access_denied';

    public const DENIED_MESSAGE = 'Your role can\'t use the mobile app. Please use the web app or contact your administrator.';

    public static function is(Request $request): bool
    {
        return strtolower(trim((string) $request->header(self::HEADER))) === self::VALUE;
    }

    /** The app's version ("1.2.9"), or null: the web, or a build older than the header (A7). */
    public static function version(Request $request): ?string
    {
        $version = trim((string) $request->header(self::VERSION_HEADER));

        return self::is($request) && preg_match('/^\d+(\.\d+){0,3}$/', $version) === 1 ? $version : null;
    }

    /** Is this the app, and older than the lowest version we accept? A build that sends no version counts as old. */
    public static function outdated(Request $request): bool
    {
        $lowest = trim((string) config('api.lowest_app_version'));
        // The first builds don't say who they are; their HTTP library does.
        $fromApp = self::is($request) || str_starts_with((string) $request->userAgent(), 'Dart/');

        return $lowest !== '' && $fromApp && version_compare(self::version($request) ?? '0', $lowest, '<');
    }
}
