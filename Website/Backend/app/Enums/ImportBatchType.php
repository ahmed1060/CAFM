<?php

namespace App\Enums;

class ImportBatchType
{
    public const ASSETS = 'assets';

    public const SITES = 'sites';

    public const PPM_PLANS = 'ppm_plans';

    public const INCIDENTS = 'incidents';

    public const CHECKLISTS = 'checklists';

    public const MAINTENANCE_TASKS = 'maintenance_tasks';

    public const WORK_PERMITS = 'work_permits';

    public const WORK_PERMIT_TASKS = 'work_permit_tasks';

    public const BUILDINGS = 'buildings';

    public const FLOORS = 'floors';

    public const UNITS = 'units';

    /** V7 parts catalog: parts fitted on Industrial machines. */
    public const SPARE_PARTS = 'spare_parts';

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return [
            self::ASSETS,
            self::SITES,
            self::PPM_PLANS,
            self::INCIDENTS,
            self::CHECKLISTS,
            self::MAINTENANCE_TASKS,
            self::WORK_PERMITS,
            self::WORK_PERMIT_TASKS,
            self::BUILDINGS,
            self::FLOORS,
            self::UNITS,
            self::SPARE_PARTS,
        ];
    }
}
