<?php

namespace App\Enums;

class UserRoleEnum
{
    public const SUPER_ADMIN = 'super_admin';

    /** Company-level admin (matrix); distinct from super_admin. */
    public const ADMIN = 'admin';

    public const SITE_MANAGER = 'site_manager';
    public const SUPERVISOR = 'supervisor';

    /** Warehouse (step 5.1, Q1): keeps the stock of their site(s), on the web. */
    public const STORE_KEEPER = 'store_keeper';

    public const TECHNICIAN = 'technician';
    public const CLIENT_USER = 'client_user';

    public static function all(): array
    {
        return [
            self::SUPER_ADMIN,
            self::ADMIN,
            self::SITE_MANAGER,
            self::SUPERVISOR,
            self::STORE_KEEPER,
            self::TECHNICIAN,
            self::CLIENT_USER,
        ];
    }


    public static function getConstants(): array
    {
        return self::all();
    }
}
