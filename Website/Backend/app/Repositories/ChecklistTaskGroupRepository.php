<?php

namespace App\Repositories;

use App\Models\ChecklistTaskGroup;

class ChecklistTaskGroupRepository extends BaseRepository
{
    public function model(): string
    {
        return ChecklistTaskGroup::class;
    }
}
