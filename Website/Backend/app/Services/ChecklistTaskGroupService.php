<?php

namespace App\Services;

use App\Models\ChecklistTaskGroup;
use App\Repositories\ChecklistTaskGroupRepository;

class ChecklistTaskGroupService extends BaseService
{
    public function __construct(
        private ChecklistTaskGroupRepository $checklistTaskGroupRepository
    ) {
        parent::__construct($checklistTaskGroupRepository);
    }

    /**
     * Find or create a global group by English name.
     */
    public function findOrCreateByName(string $nameEn, ?string $nameAr = null): ChecklistTaskGroup
    {
        $nameEn = trim($nameEn);
        $nameAr = trim((string) ($nameAr ?? $nameEn));

        $existing = ChecklistTaskGroup::query()
            ->where('name->en', $nameEn)
            ->first();

        if ($existing) {
            return $existing;
        }

        $maxOrder = ChecklistTaskGroup::query()->max('order') ?? 0;

        return ChecklistTaskGroup::query()->create([
            'name' => [
                'en' => $nameEn,
                'ar' => $nameAr !== '' ? $nameAr : $nameEn,
            ],
            'order' => $maxOrder + 1,
        ]);
    }
}
