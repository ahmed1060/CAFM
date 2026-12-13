<?php

namespace App\Services;

use App\Models\ChecklistTaskGroup;
use App\Repositories\ChecklistTaskGroupRepository;
use InvalidArgumentException;

class ChecklistTaskGroupService extends BaseService
{
    public function __construct(
        private ChecklistTaskGroupRepository $checklistTaskGroupRepository
    ) {
        parent::__construct($checklistTaskGroupRepository);
    }

    /**
     * Look up a global group by English name, creating it only when authorized.
     */
    public function resolveByName(string $nameEn, ?string $nameAr, bool $allowCreation): ChecklistTaskGroup
    {
        $nameEn = trim($nameEn);
        $nameAr = trim((string) ($nameAr ?? $nameEn));

        $existing = ChecklistTaskGroup::query()
            ->where('name->en', $nameEn)
            ->first();

        if ($existing) {
            return $existing;
        }

        if (! $allowCreation) {
            throw new InvalidArgumentException('Select an existing task group or ask a super admin to create it.');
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
