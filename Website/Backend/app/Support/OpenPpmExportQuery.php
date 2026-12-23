<?php

namespace App\Support;

use App\Enums\ServiceClassEnum;
use App\Enums\SparePartClassEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

final class OpenPpmExportQuery
{
    /**
     * @param  array<string, mixed>  $options
     * @return Builder<WorkOrder>
     */
    public static function build(User $user, array $options): Builder
    {
        $query = WorkOrder::query()
            ->where('work_order_type', WorkOrderTypeEnum::PPM)
            ->whereNotNull('ppm_plan_id');

        self::applySiteScope($query, $user, $options);
        // P1-32 (CLS-04): the same department rule as the Open PPM list.
        WorkOrderVisibility::scopeDepartment($query, $user);

        $status = $options['status'] ?? null;
        if ($status !== null && $status !== '' && (int) $status === WorkOrderStatusEnum::OVERDUE) {
            $query->whereNull('completed_at')
                ->where('status', '!=', WorkOrderStatusEnum::CLOSED)
                ->where(function ($q) {
                    $q->where(function ($inner) {
                        $inner->whereNotNull('assignment_expires_at')
                            ->where('assignment_expires_at', '<', now());
                    })->orWhere(function ($inner) {
                        $inner->whereNull('assignment_expires_at')
                            ->whereNotNull('ppm_due_date')
                            ->where('ppm_due_date', '<', now());
                    });
                });
        } elseif ($status !== null && $status !== '') {
            $query->where('status', $status);
        } else {
            $query->whereNull('completed_at')
                ->whereIn('status', [
                    WorkOrderStatusEnum::SUBMITTED,
                    WorkOrderStatusEnum::ASSIGNED,
                    WorkOrderStatusEnum::RESPONDING,
                    WorkOrderStatusEnum::IN_PROGRESS,
                ]);
        }

        if (! empty($options['frequency'])) {
            $query->whereHas('ppmPlan', fn ($q) => $q->where('frequency', $options['frequency']));
        }

        $serviceClass = self::resolveServiceClass($options['service_class'] ?? null);
        if ($serviceClass !== null) {
            $query->whereHas('ppmPlan', fn ($q) => $q->where('service_class', $serviceClass));
        }

        $dateRange = self::resolveDateRange($options);
        if ($dateRange !== null) {
            $query->whereBetween('ppm_due_date', [$dateRange['start'], $dateRange['end']]);
        }

        $searchKey = $options['search_key'] ?? null;
        if ($searchKey !== null && $searchKey !== '') {
            $term = trim((string) $searchKey);
            if ($term !== '') {
                $query->where(function ($q) use ($term) {
                    TranslatableSearch::whereLike($q, 'wo_number', $term);
                    TranslatableSearch::whereLike($q, 'description', $term, 'or');
                    $q->orWhereHas('ppmPlan', function ($p) use ($term) {
                        TranslatableSearch::whereLike($p, 'plan_number', $term);
                        TranslatableSearch::apply($p, ['name'], $term, 'or');
                    })->orWhereHas('asset', function ($a) use ($term) {
                        TranslatableSearch::whereLike($a, 'location_details', $term);
                        TranslatableSearch::whereLike($a, 'serial_number', $term, 'or');
                        TranslatableSearch::apply($a, ['name'], $term, 'or');
                    });
                });
            }
        }

        $location = $options['location'] ?? null;
        if ($location !== null && $location !== '') {
            $term = trim((string) $location);
            if ($term !== '') {
                $query->whereHas('asset', function ($q) use ($term) {
                    TranslatableSearch::whereLike($q, 'location_details', $term);
                });
            }
        }

        self::applySparePartClassFilter($query, $options['spare_part_class'] ?? null);

        return $query;
    }

    private static function applySparePartClassFilter(Builder $query, mixed $sparePartClass): void
    {
        if ($sparePartClass === null || $sparePartClass === '') {
            return;
        }

        $value = (int) $sparePartClass;
        if ($value === SparePartClassEnum::WITH) {
            $query->whereHas('workOrderSpareParts');

            return;
        }

        if ($value === SparePartClassEnum::WITHOUT) {
            $query->whereDoesntHave('workOrderSpareParts');
        }
    }

    /**
     * @param  Builder<WorkOrder>  $query
     * @param  array<string, mixed>  $options
     */
    private static function applySiteScope(Builder $query, User $user, array $options): void
    {
        $requestSiteId = $options['site_id'] ?? null;

        if ($user->isSuperAdmin()) {
            if ($requestSiteId !== null && $requestSiteId !== '') {
                $query->where('site_id', (int) $requestSiteId);
            }

            return;
        }

        if ($requestSiteId !== null && $requestSiteId !== '') {
            $allowed = $user->getAllowedSiteIds() ?? [];
            if (! in_array((int) $requestSiteId, array_map('intval', $allowed), true)) {
                $query->whereRaw('0 = 1');

                return;
            }
            $query->where('site_id', (int) $requestSiteId);

            return;
        }

        $allowedSiteIds = $user->getAllowedSiteIds() ?? [];
        if ($allowedSiteIds === []) {
            $query->whereRaw('0 = 1');

            return;
        }

        $query->whereIn('site_id', $allowedSiteIds);
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array{start: \Carbon\Carbon, end: \Carbon\Carbon}|null
     */
    private static function resolveDateRange(array $options): ?array
    {
        $request = Request::create('/', 'GET', array_filter([
            'date_preset' => $options['date_preset'] ?? null,
            'start_date' => $options['start_date'] ?? null,
            'end_date' => $options['end_date'] ?? null,
        ], static fn ($v) => $v !== null && $v !== ''));

        return DashboardDateRange::resolveOptional($request);
    }

    private static function resolveServiceClass(mixed $raw): ?int
    {
        if ($raw === null || $raw === '') {
            return null;
        }

        if (is_numeric($raw)) {
            $v = (int) $raw;

            return in_array($v, ServiceClassEnum::all(), true) ? $v : null;
        }

        $slug = strtolower(trim((string) $raw));
        if ($slug === 'soft') {
            return ServiceClassEnum::SOFT;
        }
        if ($slug === 'hard') {
            return ServiceClassEnum::HARD;
        }

        return null;
    }
}
