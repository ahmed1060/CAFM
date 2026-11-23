<?php

namespace App\Repositories;

use App\Models\SystemLog;

class SystemLogRepository extends BaseRepository
{
    public function model(): string
    {
        return SystemLog::class;
    }
}
