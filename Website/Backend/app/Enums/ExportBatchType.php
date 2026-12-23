<?php

namespace App\Enums;

class ExportBatchType
{
    public const OPEN_PPMS = 'open_ppms';

    public const SITE_FULL = 'site_full';

    // P1-39 (PERF-09): list exports that can run on the exports queue (?async=1).
    public const ASSETS = 'assets';

    public const INCIDENTS = 'incidents';

    public const SITES = 'sites';

    public const COMPANIES = 'companies';

    public const WORK_PERMITS = 'work_permits';
}
