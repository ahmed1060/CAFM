<?php

namespace App\Repositories;

use App\Models\Checklist;

class ChecklistRepository extends BaseRepository
{
    /**
     * Get the model class name.
     *
     * @return string
     */
    public function model(): string
    {
        return Checklist::class;
    }
}
