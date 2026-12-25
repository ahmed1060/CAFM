<?php

namespace App\Exports;

use App\Enums\AssetStatusEnum;
use App\Enums\FrequencyEnum;
use App\Enums\IncidentClassificationEnum;
use App\Enums\IncidentSeverityEnum;
use App\Enums\IncidentStatusEnum;
use App\Enums\MaintenanceCategoryEnum;
use App\Enums\PpmPlanStatusEnum;
use App\Enums\ServiceClassEnum;
use App\Enums\ServiceTypeEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\SiteTypeEnum;
use App\Enums\UserStatusEnum;
use App\Enums\WorkOrderPriorityEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Enums\WorkPermitWorkTypeEnum;
use App\Models\Asset;
use App\Models\Building;
use App\Models\Checklist;
use App\Models\Department;
use App\Models\Floor;
use App\Models\Incident;
use App\Models\PpmPlan;
use App\Models\Site;
use App\Models\SiteServiceSla;
use App\Models\Unit;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkPermit;
use App\Models\Zone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Multi-sheet Excel dump of site-scoped business data with human-readable labels (no raw FK ids).
 * Uses streaming writer — no PhpSpreadsheet — so large exports stay within memory limits.
 */
class SiteScopedFullDataExport
{
    private const PROGRESS_EVERY_ROWS = 5000;

    /** @var array<int, string> Cached site display names keyed by site id. */
    private array $siteNameById = [];

    /** @var (callable(string, int, int, int): void)|null */
    private $onProgress = null;

    private string $progressSheet = '';

    private int $progressSheetIndex = 0;

    private int $progressSheetTotal = 0;

    private int $progressRows = 0;

    /**
     * @param  array<int>  $siteIds
     * @param  resource|null  $output  When set, workbook bytes are written here while each sheet is built.
     * @param  (callable(string $sheetName, int $sheetIndex, int $sheetTotal, int $rowsSoFar): void)|null  $onProgress
     * @return array{path: string, rows: int, sheets: list<array{name: string, rows: int}>}
     */
    public function build(array $siteIds, $output = null, ?callable $onProgress = null): array
    {
        $siteIds = array_values(array_unique(array_map('intval', $siteIds)));
        if ($siteIds === []) {
            throw new \InvalidArgumentException('At least one site is required for export.');
        }

        $this->warmSiteNames($siteIds);

        $writer = new MultiSheetStreamingXlsxWriter();
        if (is_resource($output)) {
            $writer->bindOutput($output);
        }
        $rows = 0;
        $sheets = [];

        $sheetWriters = [
            'Sites' => fn () => $this->writeSites($writer, $siteIds),
            'Buildings' => fn () => $this->writeBuildings($writer, $siteIds),
            'Floors' => fn () => $this->writeFloors($writer, $siteIds),
            'Units' => fn () => $this->writeUnits($writer, $siteIds),
            'Zones' => fn () => $this->writeZones($writer, $siteIds),
            'Departments' => fn () => $this->writeDepartments($writer, $siteIds),
            'Users' => fn () => $this->writeUsers($writer, $siteIds),
            'Assets' => fn () => $this->writeAssets($writer, $siteIds),
            'PPM Plans' => fn () => $this->writePpmPlans($writer, $siteIds),
            'Work Orders' => fn () => $this->writeWorkOrders($writer, $siteIds),
            'Checklists' => fn () => $this->writeChecklists($writer, $siteIds),
            'Incidents' => fn () => $this->writeIncidents($writer, $siteIds),
            'Work Permits' => fn () => $this->writeWorkPermits($writer, $siteIds),
            'Site Service SLAs' => fn () => $this->writeSiteServiceSlas($writer, $siteIds),
            'Site Memberships' => fn () => $this->writeSiteMemberships($writer, $siteIds),
            'Asset PPM Plans' => fn () => $this->writeAssetPpmPlans($writer, $siteIds),
            'PPM Plan Checklists' => fn () => $this->writePpmPlanChecklists($writer, $siteIds),
            'Asset Work Permits' => fn () => $this->writeAssetWorkPermits($writer, $siteIds),
            'WO Maintenance Tasks' => fn () => $this->writeWorkOrderMaintenanceTasks($writer, $siteIds),
        ];

        $this->onProgress = $onProgress;
        $this->progressSheetTotal = count($sheetWriters);
        $this->progressSheetIndex = 0;
        $this->progressRows = 0;

        foreach ($sheetWriters as $name => $writerFn) {
            $this->progressSheetIndex++;
            $this->progressSheet = $name;
            $this->reportProgress();

            $sheetRows = $writerFn();
            $rows += $sheetRows;
            $sheets[] = ['name' => $name, 'rows' => $sheetRows];
            Log::info('site_full.export.sheet', ['sheet' => $name, 'rows' => $sheetRows]);
        }

        $this->reportProgress();
        $this->onProgress = null;

        if (is_resource($output)) {
            $writer->finishOutput();

            return ['path' => '', 'rows' => $rows, 'sheets' => $sheets];
        }

        $path = storage_path('app/exports/site_full_export_' . uniqid('', true) . '.xlsx');
        $writer->closeAndSave($path);

        return ['path' => $path, 'rows' => $rows, 'sheets' => $sheets];
    }

    /**
     * @param  array<int, string>  $headers
     * @param  iterable<int, array<int, mixed>>  $rows
     */
    private function addSheet(MultiSheetStreamingXlsxWriter $writer, string $title, array $headers, iterable $rows): int
    {
        $writer->addSheet($title, $headers);
        $count = 0;
        foreach ($rows as $row) {
            $writer->addRow($row);
            $count++;
            $this->tick();
        }

        return $count;
    }

    private function tick(): void
    {
        $this->progressRows++;
        if ($this->progressRows % self::PROGRESS_EVERY_ROWS === 0) {
            $this->reportProgress();
        }
    }

    private function reportProgress(): void
    {
        if ($this->onProgress !== null) {
            ($this->onProgress)(
                $this->progressSheet,
                $this->progressSheetIndex,
                $this->progressSheetTotal,
                $this->progressRows
            );
        }
    }

    /**
     * @param  callable(mixed): array<int, mixed>  $rowMapper
     */
    private function streamChunkedSheet(
        MultiSheetStreamingXlsxWriter $writer,
        string $title,
        array $headers,
        Builder $query,
        callable $rowMapper,
        int $chunkSize = 500
    ): int {
        $writer->addSheet($title, $headers);
        $count = 0;

        $query->orderBy('id')->chunkById($chunkSize, function (Collection $chunk) use ($writer, $rowMapper, &$count) {
            foreach ($chunk as $model) {
                $writer->addRow($rowMapper($model));
                $count++;
                $this->tick();
            }

            unset($chunk);
            if (function_exists('gc_collect_cycles')) {
                gc_collect_cycles();
            }
        });

        return $count;
    }

    /**
     * @param  callable(object): array<int, mixed>  $rowMapper
     */
    private function streamDbPivotSheet(
        MultiSheetStreamingXlsxWriter $writer,
        string $title,
        array $headers,
        \Illuminate\Database\Query\Builder $query,
        callable $rowMapper,
        string $idColumn = 'id',
        int $chunkSize = 500
    ): int {
        $writer->addSheet($title, $headers);
        $count = 0;

        // Avoid Laravel chunkById() with joined tables: result rows expose "id",
        // not "table.id", so chunkById aborts even when the SQL column is selected.
        $lastId = 0;

        do {
            $rows = (clone $query)
                ->where($idColumn, '>', $lastId)
                ->orderBy($idColumn)
                ->limit($chunkSize)
                ->get();

            $fetched = $rows->count();
            if ($fetched === 0) {
                break;
            }

            foreach ($rows as $row) {
                $writer->addRow($rowMapper($row));
                $count++;
                $this->tick();

                $rowId = (int) ($row->id ?? 0);
                if ($rowId <= $lastId) {
                    throw new \RuntimeException(
                        "Unable to paginate {$title}: missing id from [{$idColumn}]."
                    );
                }

                $lastId = $rowId;
            }

            unset($rows);
            if (function_exists('gc_collect_cycles')) {
                gc_collect_cycles();
            }
        } while ($fetched === $chunkSize);

        return $count;
    }

    /** @param  array<int>  $siteIds */
    private function writeSiteMemberships(MultiSheetStreamingXlsxWriter $writer, array $siteIds): int
    {
        return $this->streamDbPivotSheet(
            $writer,
            'Site Memberships',
            ['Site', 'User Name', 'User Email', 'Employee ID', 'Assigned At'],
            DB::table('site_memberships')
                ->join('sites', 'sites.id', '=', 'site_memberships.site_id')
                ->join('users', 'users.id', '=', 'site_memberships.user_id')
                ->whereIn('site_memberships.site_id', $siteIds)
                ->whereNull('sites.deleted_at')
                ->whereNull('users.deleted_at')
                ->select([
                    'site_memberships.id as id',
                    'sites.name as site_name',
                    'sites.site_code',
                    'users.first_name',
                    'users.middle_name',
                    'users.last_name',
                    'users.email',
                    'users.employee_id',
                    'site_memberships.created_at',
                ]),
            fn (object $row) => [
                $this->jsonLocale($row->site_name, 'en') ?: $this->jsonLocale($row->site_name, 'ar') ?: (string) ($row->site_code ?? ''),
                trim(implode(' ', array_filter([$row->first_name, $row->middle_name, $row->last_name]))),
                (string) ($row->email ?? ''),
                (string) ($row->employee_id ?? ''),
                $row->created_at ? date('Y-m-d H:i:s', strtotime((string) $row->created_at)) : '',
            ],
            'site_memberships.id'
        );
    }

    /** @param  array<int>  $siteIds */
    private function writeAssetPpmPlans(MultiSheetStreamingXlsxWriter $writer, array $siteIds): int
    {
        return $this->streamDbPivotSheet(
            $writer,
            'Asset PPM Plans',
            ['Site', 'Asset Serial', 'Asset Name EN', 'PPM Plan Number', 'Plan Name EN', 'Linked At'],
            DB::table('asset_ppm_plan')
                ->join('assets', 'assets.id', '=', 'asset_ppm_plan.asset_id')
                ->join('ppm_plans', 'ppm_plans.id', '=', 'asset_ppm_plan.ppm_plan_id')
                ->join('sites', 'sites.id', '=', 'assets.site_id')
                ->whereIn('assets.site_id', $siteIds)
                ->whereNull('assets.deleted_at')
                ->whereNull('ppm_plans.deleted_at')
                ->whereNull('sites.deleted_at')
                ->select([
                    'asset_ppm_plan.id as id',
                    'sites.name as site_name',
                    'sites.site_code',
                    'assets.serial_number',
                    'assets.name as asset_name',
                    'ppm_plans.plan_number',
                    'ppm_plans.name as plan_name',
                    'asset_ppm_plan.created_at',
                ]),
            fn (object $row) => [
                $this->jsonLocale($row->site_name, 'en') ?: $this->jsonLocale($row->site_name, 'ar') ?: (string) ($row->site_code ?? ''),
                (string) ($row->serial_number ?? ''),
                $this->jsonLocale($row->asset_name, 'en'),
                (string) ($row->plan_number ?? ''),
                $this->jsonLocale($row->plan_name, 'en'),
                $row->created_at ? date('Y-m-d H:i:s', strtotime((string) $row->created_at)) : '',
            ],
            'asset_ppm_plan.id'
        );
    }

    /** @param  array<int>  $siteIds */
    private function writePpmPlanChecklists(MultiSheetStreamingXlsxWriter $writer, array $siteIds): int
    {
        return $this->streamDbPivotSheet(
            $writer,
            'PPM Plan Checklists',
            ['Site', 'PPM Plan Number', 'Plan Name EN', 'Checklist Name EN', 'Checklist Name AR'],
            DB::table('ppm_plan_checklist')
                ->join('ppm_plans', 'ppm_plans.id', '=', 'ppm_plan_checklist.ppm_plan_id')
                ->join('ppm_checklists', 'ppm_checklists.id', '=', 'ppm_plan_checklist.checklist_id')
                ->join('sites', 'sites.id', '=', 'ppm_plans.site_id')
                ->whereIn('ppm_plans.site_id', $siteIds)
                ->whereNull('ppm_plans.deleted_at')
                ->whereNull('ppm_checklists.deleted_at')
                ->whereNull('sites.deleted_at')
                ->select([
                    'ppm_plan_checklist.id as id',
                    'sites.name as site_name',
                    'sites.site_code',
                    'ppm_plans.plan_number',
                    'ppm_plans.name as plan_name',
                    'ppm_checklists.name as checklist_name',
                ]),
            fn (object $row) => [
                $this->jsonLocale($row->site_name, 'en') ?: $this->jsonLocale($row->site_name, 'ar') ?: (string) ($row->site_code ?? ''),
                (string) ($row->plan_number ?? ''),
                $this->jsonLocale($row->plan_name, 'en'),
                $this->jsonLocale($row->checklist_name, 'en'),
                $this->jsonLocale($row->checklist_name, 'ar'),
            ],
            'ppm_plan_checklist.id'
        );
    }

    /** @param  array<int>  $siteIds */
    private function writeAssetWorkPermits(MultiSheetStreamingXlsxWriter $writer, array $siteIds): int
    {
        return $this->streamDbPivotSheet(
            $writer,
            'Asset Work Permits',
            ['Site', 'Asset Serial', 'Asset Name EN', 'Work Permit Number', 'Work Permit Name', 'Linked At'],
            DB::table('asset_work_permit')
                ->join('assets', 'assets.id', '=', 'asset_work_permit.asset_id')
                ->join('work_permits', 'work_permits.id', '=', 'asset_work_permit.work_permit_id')
                ->join('sites', 'sites.id', '=', 'assets.site_id')
                ->whereIn('assets.site_id', $siteIds)
                ->whereNull('assets.deleted_at')
                ->whereNull('work_permits.deleted_at')
                ->whereNull('sites.deleted_at')
                ->select([
                    'asset_work_permit.id as id',
                    'sites.name as site_name',
                    'sites.site_code',
                    'assets.serial_number',
                    'assets.name as asset_name',
                    'work_permits.checklist_number',
                    'work_permits.name as work_permit_name',
                    'asset_work_permit.created_at',
                ]),
            fn (object $row) => [
                $this->jsonLocale($row->site_name, 'en') ?: $this->jsonLocale($row->site_name, 'ar') ?: (string) ($row->site_code ?? ''),
                (string) ($row->serial_number ?? ''),
                $this->jsonLocale($row->asset_name, 'en'),
                (string) ($row->checklist_number ?? ''),
                $this->jsonLocale($row->work_permit_name, 'en') ?: (string) ($row->work_permit_name ?? ''),
                $row->created_at ? date('Y-m-d H:i:s', strtotime((string) $row->created_at)) : '',
            ],
            'asset_work_permit.id'
        );
    }

    /**
     * Walks work orders by primary key and loads their tasks per batch. A single joined query
     * ordered by the pivot id makes MySQL re-sort the whole join on every page (job timed out).
     *
     * @param  array<int>  $siteIds
     */
    private function writeWorkOrderMaintenanceTasks(MultiSheetStreamingXlsxWriter $writer, array $siteIds): int
    {
        $writer->addSheet('WO Maintenance Tasks', [
            'Site', 'WO Number', 'Task Name EN', 'Task Name AR', 'Checklist',
            'Completed', 'Completed At', 'Completed By', 'Notes', 'Linked At',
        ]);
        $count = 0;

        DB::table('work_orders')
            ->whereIn('site_id', $siteIds)
            ->whereNull('deleted_at')
            ->select(['id', 'site_id', 'wo_number'])
            ->orderBy('id')
            ->chunkById(1000, function ($workOrders) use ($writer, &$count) {
                $workOrdersById = $workOrders->keyBy('id');

                $tasks = DB::table('work_order_maintenance_tasks')
                    ->join('maintenance_tasks', 'maintenance_tasks.id', '=', 'work_order_maintenance_tasks.maintenance_task_id')
                    ->leftJoin('ppm_checklists', 'ppm_checklists.id', '=', 'maintenance_tasks.checklist_id')
                    ->leftJoin('users as completed_by_user', 'completed_by_user.id', '=', 'work_order_maintenance_tasks.completed_by')
                    ->whereIn('work_order_maintenance_tasks.work_order_id', $workOrdersById->keys()->all())
                    ->whereNull('maintenance_tasks.deleted_at')
                    ->orderBy('work_order_maintenance_tasks.work_order_id')
                    ->orderBy('work_order_maintenance_tasks.id')
                    ->get([
                        'work_order_maintenance_tasks.work_order_id',
                        'maintenance_tasks.name as task_name',
                        'ppm_checklists.name as checklist_name',
                        'work_order_maintenance_tasks.completed',
                        'work_order_maintenance_tasks.completed_at',
                        'completed_by_user.first_name as completed_by_first_name',
                        'completed_by_user.middle_name as completed_by_middle_name',
                        'completed_by_user.last_name as completed_by_last_name',
                        'work_order_maintenance_tasks.notes',
                        'work_order_maintenance_tasks.created_at',
                    ]);

                foreach ($tasks as $row) {
                    $workOrder = $workOrdersById->get($row->work_order_id);

                    $writer->addRow([
                        $this->siteNameById($workOrder?->site_id),
                        (string) ($workOrder?->wo_number ?? ''),
                        $this->jsonLocale($row->task_name, 'en'),
                        $this->jsonLocale($row->task_name, 'ar'),
                        $this->jsonLocale($row->checklist_name, 'en'),
                        ((int) ($row->completed ?? 0)) === 1 ? 'Yes' : 'No',
                        $row->completed_at ? date('Y-m-d H:i:s', strtotime((string) $row->completed_at)) : '',
                        trim(implode(' ', array_filter([
                            $row->completed_by_first_name ?? '',
                            $row->completed_by_middle_name ?? '',
                            $row->completed_by_last_name ?? '',
                        ]))),
                        (string) ($row->notes ?? ''),
                        $row->created_at ? date('Y-m-d H:i:s', strtotime((string) $row->created_at)) : '',
                    ]);
                    $count++;
                    $this->tick();
                }

                unset($tasks, $workOrdersById);
                if (function_exists('gc_collect_cycles')) {
                    gc_collect_cycles();
                }
            });

        return $count;
    }

    /** @param  array<int>  $siteIds */
    private function writeDepartments(MultiSheetStreamingXlsxWriter $writer, array $siteIds): int
    {
        // P1-30 (D2): only the departments of the exported sites' companies.
        $companyIds = Site::withoutGlobalScopes()->whereIn('id', $siteIds)->distinct()->pluck('company_id');

        return $this->streamChunkedSheet(
            $writer,
            'Departments',
            ['Name EN', 'Name AR', 'Code', 'Class', 'Description EN', 'Description AR', 'Active', 'Created At'],
            Department::query()->whereIn('company_id', $companyIds),
            fn (Department $department) => [
                $this->t($department, 'name', 'en'),
                $this->t($department, 'name', 'ar'),
                // P1-31 (D1)
                (string) $department->code,
                ServiceClassEnum::labels()[(int) $department->service_class] ?? '',
                $this->t($department, 'description', 'en'),
                $this->t($department, 'description', 'ar'),
                $department->active ? 'Yes' : 'No',
                $department->created_at?->format('Y-m-d H:i:s'),
            ]
        );
    }

    /** @param  array<int>  $siteIds */
    private function writeSites(MultiSheetStreamingXlsxWriter $writer, array $siteIds): int
    {
        $rows = Site::query()
            ->with(['company', 'manager'])
            ->whereIn('id', $siteIds)
            ->orderBy('id')
            ->get()
            ->map(function (Site $site) {
                return [
                    $this->t($site, 'name', 'en'),
                    $this->t($site, 'name', 'ar'),
                    $site->site_code,
                    $site->company?->name,
                    $this->siteTypeLabel($site->site_type),
                    $this->siteStatusLabel($site->status),
                    $this->t($site, 'client_name', 'en'),
                    $this->t($site, 'client_name', 'ar'),
                    $this->t($site, 'address', 'en'),
                    $this->t($site, 'address', 'ar'),
                    $site->city,
                    $site->country,
                    $site->latitude,
                    $site->longitude,
                    $site->manager?->full_name,
                    $site->manager?->email,
                    $site->created_at?->format('Y-m-d H:i:s'),
                ];
            });

        return $this->addSheet($writer, 'Sites', [
            'Name EN', 'Name AR', 'Site Code', 'Company', 'Site Type', 'Status',
            'Client Name EN', 'Client Name AR', 'Address EN', 'Address AR',
            'City', 'Country', 'Latitude', 'Longitude', 'Manager Name', 'Manager Email', 'Created At',
        ], $rows);
    }

    /** @param  array<int>  $siteIds */
    private function writeBuildings(MultiSheetStreamingXlsxWriter $writer, array $siteIds): int
    {
        return $this->streamChunkedSheet(
            $writer,
            'Buildings',
            ['Site', 'Name EN', 'Name AR', 'Description EN', 'Description AR', 'Created At'],
            Building::query()->whereIn('site_id', $siteIds),
            fn (Building $b) => [
                $this->siteNameById($b->site_id),
                $this->t($b, 'name', 'en'),
                $this->t($b, 'name', 'ar'),
                $this->t($b, 'description', 'en'),
                $this->t($b, 'description', 'ar'),
                $b->created_at?->format('Y-m-d H:i:s'),
            ]
        );
    }

    /** @param  array<int>  $siteIds */
    private function writeFloors(MultiSheetStreamingXlsxWriter $writer, array $siteIds): int
    {
        return $this->streamChunkedSheet(
            $writer,
            'Floors',
            ['Site', 'Building', 'Name EN', 'Name AR', 'Created At'],
            Floor::query()
                ->with('building:id,site_id,name')
                ->whereHas('building', fn ($q) => $q->whereIn('site_id', $siteIds)),
            fn (Floor $f) => [
                $this->siteNameById($f->building?->site_id),
                $this->t($f->building, 'name', 'en'),
                $this->t($f, 'name', 'en'),
                $this->t($f, 'name', 'ar'),
                $f->created_at?->format('Y-m-d H:i:s'),
            ]
        );
    }

    /** @param  array<int>  $siteIds */
    private function writeUnits(MultiSheetStreamingXlsxWriter $writer, array $siteIds): int
    {
        return $this->streamChunkedSheet(
            $writer,
            'Units',
            ['Site', 'Building', 'Floor', 'Name EN', 'Name AR', 'Unit Code', 'Description EN', 'Created At'],
            Unit::query()
                ->with(['building:id,name', 'floor:id,name'])
                ->whereIn('site_id', $siteIds),
            fn (Unit $u) => [
                $this->siteNameById($u->site_id),
                $this->t($u->building, 'name', 'en'),
                $this->t($u->floor, 'name', 'en'),
                $this->t($u, 'name', 'en'),
                $this->t($u, 'name', 'ar'),
                $u->unit_code,
                $this->t($u, 'description', 'en'),
                $u->created_at?->format('Y-m-d H:i:s'),
            ]
        );
    }

    /** @param  array<int>  $siteIds */
    private function writeZones(MultiSheetStreamingXlsxWriter $writer, array $siteIds): int
    {
        return $this->streamChunkedSheet(
            $writer,
            'Zones',
            ['Site', 'Building', 'Name EN', 'Name AR', 'Created At'],
            Zone::query()
                ->with('building:id,name')
                ->whereIn('site_id', $siteIds),
            fn (Zone $z) => [
                $this->siteNameById($z->site_id),
                $this->t($z->building, 'name', 'en'),
                $this->t($z, 'name', 'en'),
                $this->t($z, 'name', 'ar'),
                $z->created_at?->format('Y-m-d H:i:s'),
            ]
        );
    }

    /** @param  array<int>  $siteIds */
    private function writeUsers(MultiSheetStreamingXlsxWriter $writer, array $siteIds): int
    {
        return $this->streamChunkedSheet(
            $writer,
            'Users',
            [
                'Full Name', 'Email', 'Phone', 'Employee ID', 'Roles', 'Department',
                'Status', 'Current Site', 'Assigned Sites', 'Created At',
            ],
            User::query()
                ->with(['department:id,name', 'roles:id,name', 'assignedSites:id,name,site_code'])
                ->where(function ($q) use ($siteIds) {
                    $q->whereIn('current_site_id', $siteIds)
                        ->orWhereHas('assignedSites', fn ($sq) => $sq->whereIn('sites.id', $siteIds));
                }),
            function (User $u) {
                $sites = $u->relationLoaded('assignedSites')
                    ? $u->assignedSites->map(fn (Site $s) => $this->siteName($s))->filter()->implode(', ')
                    : '';

                return [
                    $u->full_name,
                    $u->email,
                    $u->phone,
                    $u->employee_id,
                    $u->roles->pluck('name')->implode(', '),
                    $this->t($u->department, 'name', 'en'),
                    UserStatusEnum::labels()[(int) $u->status] ?? (string) $u->status,
                    $this->siteNameById($u->current_site_id),
                    $sites,
                    $u->created_at?->format('Y-m-d H:i:s'),
                ];
            }
        );
    }

    /** @param  array<int>  $siteIds */
    private function writeAssets(MultiSheetStreamingXlsxWriter $writer, array $siteIds): int
    {
        return $this->streamChunkedSheet(
            $writer,
            'Assets',
            [
                'Site', 'Serial Number', 'Name EN', 'Name AR', 'Category', 'Manufacturer', 'Model',
                'Location Details', 'Status', 'Installation Date', 'Warranty Expiry',
                'Last Maintenance', 'Next Maintenance', 'Created At',
            ],
            Asset::query()->with('category:id,name')->whereIn('site_id', $siteIds),
            fn (Asset $a) => [
                $this->siteNameById($a->site_id),
                $a->serial_number,
                $this->t($a, 'name', 'en'),
                $this->t($a, 'name', 'ar'),
                $this->t($a->category, 'name', 'en'),
                $a->manufacturer,
                $a->model,
                $a->location_details,
                AssetStatusEnum::labels()[(int) $a->status] ?? (string) $a->status,
                $a->installation_date?->format('Y-m-d'),
                $a->warranty_expiry?->format('Y-m-d'),
                $a->last_maintenance_date?->format('Y-m-d'),
                $a->next_maintenance_date?->format('Y-m-d'),
                $a->created_at?->format('Y-m-d H:i:s'),
            ]
        );
    }

    /** @param  array<int>  $siteIds */
    private function writePpmPlans(MultiSheetStreamingXlsxWriter $writer, array $siteIds): int
    {
        return $this->streamChunkedSheet(
            $writer,
            'PPM Plans',
            [
                'Site', 'Plan Number', 'Name EN', 'Name AR', 'Frequency', 'Status', 'Service Class',
                'Next Due', 'Last Completed', 'Estimated Duration', 'Description EN', 'Created At',
            ],
            PpmPlan::query()->whereIn('site_id', $siteIds),
            fn (PpmPlan $p) => [
                $this->siteNameById($p->site_id),
                $p->plan_number,
                $this->t($p, 'name', 'en'),
                $this->t($p, 'name', 'ar'),
                FrequencyEnum::labels()[(int) $p->frequency] ?? (string) $p->frequency,
                PpmPlanStatusEnum::labels()[(int) $p->status] ?? (string) $p->status,
                ServiceClassEnum::labels()[(int) $p->service_class] ?? '',
                $p->next_due?->format('Y-m-d'),
                $p->last_completed?->format('Y-m-d'),
                $p->estimated_duration,
                $this->t($p, 'description', 'en'),
                $p->created_at?->format('Y-m-d H:i:s'),
            ]
        );
    }

    /** @param  array<int>  $siteIds */
    private function writeWorkOrders(MultiSheetStreamingXlsxWriter $writer, array $siteIds): int
    {
        $typeLabels = [
            WorkOrderTypeEnum::PPM => 'PPM',
            WorkOrderTypeEnum::CORRECTIVE => 'Corrective',
        ];

        $headers = [
            'Site', 'WO Number', 'Type', 'Department', 'Category', 'PPM Plan Number', 'Asset', 'Asset Serial',
            'Building', 'Floor', 'Unit', 'Service Type (old)', 'Maintenance Category (old)',
            'Priority', 'Status', 'Description', 'Reported By', 'Assigned To', 'Created By',
            'PPM Due Date', 'Due By', 'Opened At', 'Completed At', 'Closed At',
        ];

        $writer->addSheet('Work Orders', $headers);
        $rowCount = 0;

        WorkOrder::query()
            ->with([
                'department:id,name',
                'departmentCategory:id,name',
                'building:id,name',
                'floor:id,name',
                'unit:id,name,unit_code',
                'asset:id,name,serial_number',
                'assignedTo:id,first_name,middle_name,last_name',
                'reportedBy:id,first_name,middle_name,last_name',
                'createdBy:id,first_name,middle_name,last_name',
                'ppmPlan:id,plan_number',
            ])
            ->whereIn('site_id', $siteIds)
            ->orderBy('id')
            ->chunkById(200, function (Collection $chunk) use ($writer, &$rowCount, $typeLabels) {
                foreach ($chunk as $wo) {
                    /** @var WorkOrder $wo */
                    $writer->addRow([
                        $this->siteNameById($wo->site_id),
                        $wo->wo_number,
                        $typeLabels[(int) $wo->work_order_type] ?? (string) $wo->work_order_type,
                        $this->t($wo->department, 'name', 'en'),
                        $this->t($wo->departmentCategory, 'name', 'en'),
                        $wo->ppmPlan?->plan_number,
                        $this->t($wo->asset, 'name', 'en'),
                        $wo->asset?->serial_number,
                        $this->t($wo->building, 'name', 'en'),
                        $this->t($wo->floor, 'name', 'en'),
                        $this->t($wo->unit, 'name', 'en') ?: ($wo->unit?->unit_code ?? ''),
                        $wo->service_type !== null ? (ServiceTypeEnum::labels()[(int) $wo->service_type] ?? (string) $wo->service_type) : '',
                        MaintenanceCategoryEnum::labels()[(int) $wo->maintenance_category] ?? '',
                        WorkOrderPriorityEnum::labels()[(int) $wo->priority] ?? (string) $wo->priority,
                        WorkOrderStatusEnum::labels()[(int) $wo->status] ?? (string) $wo->status,
                        $wo->description,
                        $wo->reportedBy?->full_name,
                        $wo->assignedTo?->full_name,
                        $wo->createdBy?->full_name,
                        $wo->ppm_due_date?->format('Y-m-d'),
                        $wo->target_resolution_at?->format('Y-m-d H:i:s'),
                        $wo->created_at?->format('Y-m-d H:i:s'),
                        $wo->completed_at?->format('Y-m-d H:i:s'),
                        $wo->closed_at?->format('Y-m-d H:i:s'),
                    ]);
                    $rowCount++;
                    $this->tick();
                }

                unset($chunk);
                if (function_exists('gc_collect_cycles')) {
                    gc_collect_cycles();
                }
            });

        return $rowCount;
    }

    /** @param  array<int>  $siteIds */
    private function writeChecklists(MultiSheetStreamingXlsxWriter $writer, array $siteIds): int
    {
        return $this->streamChunkedSheet(
            $writer,
            'Checklists',
            ['Site', 'Name EN', 'Name AR', 'Category', 'Frequency', 'Duration', 'Safety Notes', 'Created At'],
            Checklist::query()->with([
                'category:id,name',
                // CLS-06: how often a checklist runs comes from the PPM plans that use it.
                'ppmPlans' => fn ($plans) => $plans->whereIn('ppm_plans.site_id', $siteIds)->select(['ppm_plans.id', 'ppm_plans.frequency', 'ppm_plans.hours_interval', 'ppm_plans.calendar_every']),
            ])->whereHas('sites', fn ($sites) => $sites->whereIn('sites.id', $siteIds)),
            fn (Checklist $c) => [
                $this->siteNameById($c->site_id),
                $this->t($c, 'name', 'en'),
                $this->t($c, 'name', 'ar'),
                $this->t($c->category, 'name', 'en'),
                $c->planFrequencyLabels(),
                $c->duration,
                $c->safety_notes,
                $c->created_at?->format('Y-m-d H:i:s'),
            ]
        );
    }

    /** @param  array<int>  $siteIds */
    private function writeIncidents(MultiSheetStreamingXlsxWriter $writer, array $siteIds): int
    {
        return $this->streamChunkedSheet(
            $writer,
            'Incidents',
            [
                'Site', 'Incident Number', 'Title', 'Classification', 'Severity', 'Status',
                'Location', 'Description', 'Reported By', 'Created At', 'Type', 'Asset Number',
            ],
            Incident::query()
                ->with(['reportedBy:id,first_name,middle_name,last_name', 'asset:id,serial_number'])
                ->whereIn('site_id', $siteIds),
            function (Incident $i) {
                return [
                    $this->siteNameById($i->site_id),
                    $i->incident_number,
                    $i->title,
                    IncidentClassificationEnum::labels()[(int) $i->classification] ?? (string) $i->classification,
                    IncidentSeverityEnum::labels()[(int) $i->severity] ?? (string) $i->severity,
                    IncidentStatusEnum::labels()[(int) $i->status] ?? (string) $i->status,
                    $i->specific_location,
                    $i->description,
                    $i->reportedBy?->full_name,
                    $i->created_at?->format('Y-m-d H:i:s'),
                    $i->type,
                    $i->asset?->serial_number,
                ];
            }
        );
    }

    /** @param  array<int>  $siteIds */
    private function writeWorkPermits(MultiSheetStreamingXlsxWriter $writer, array $siteIds): int
    {
        return $this->streamChunkedSheet(
            $writer,
            'Work Permits',
            ['Site', 'Checklist Number', 'Name', 'Description', 'Assets Count', 'Created By', 'Created At', 'Permit Type'],
            WorkPermit::query()
                ->with(['createdBy:id,first_name,middle_name,last_name'])
                ->withCount('assets')
                ->where(function ($q) use ($siteIds) {
                    $q->whereIn('site_id', $siteIds)
                        ->orWhereHas('assets', fn ($aq) => $aq->whereIn('site_id', $siteIds));
                }),
            function (WorkPermit $wp) {
                return [
                    $this->siteNameById($wp->site_id),
                    $wp->checklist_number,
                    is_array($wp->name) ? ($wp->name['en'] ?? '') : (string) ($wp->name ?? ''),
                    is_array($wp->description) ? ($wp->description['en'] ?? '') : (string) ($wp->description ?? ''),
                    (int) ($wp->assets_count ?? 0),
                    $wp->createdBy?->full_name,
                    $wp->created_at?->format('Y-m-d H:i:s'),
                    WorkPermitWorkTypeEnum::labels()[$wp->work_type] ?? '',
                ];
            }
        );
    }

    /** @param  array<int>  $siteIds */
    private function writeSiteServiceSlas(MultiSheetStreamingXlsxWriter $writer, array $siteIds): int
    {
        return $this->streamChunkedSheet(
            $writer,
            'Site Service SLAs',
            [
                'Site', 'Department', 'Priority',
                'Response During (min)', 'Resolution During (min)',
                'Response After (min)', 'Resolution After (min)',
            ],
            SiteServiceSla::query()->with('department:id,name')->whereIn('site_id', $siteIds),
            fn (SiteServiceSla $sla) => [
                $this->siteNameById($sla->site_id),
                // P1-31 (D1): SLAs are set per department.
                $this->t($sla->department, 'name', 'en'),
                WorkOrderPriorityEnum::labels()[(int) $sla->priority] ?? (string) $sla->priority,
                $sla->response_time_during_minutes,
                $sla->resolution_time_during_minutes,
                $sla->response_time_after_minutes,
                $sla->resolution_time_after_minutes,
            ]
        );
    }

    private function t(mixed $model, string $attribute, string $locale): string
    {
        if ($model === null) {
            return '';
        }

        if (method_exists($model, 'getTranslation')) {
            return (string) ($model->getTranslation($attribute, $locale, false) ?? '');
        }

        $value = $model->{$attribute} ?? null;
        if (is_array($value)) {
            return (string) ($value[$locale] ?? '');
        }

        return $value !== null ? (string) $value : '';
    }

    /**
     * @param  array<int>  $siteIds
     */
    private function warmSiteNames(array $siteIds): void
    {
        $this->siteNameById = [];

        Site::query()
            ->whereIn('id', $siteIds)
            ->orderBy('id')
            ->chunkById(200, function (Collection $sites) {
                foreach ($sites as $site) {
                    /** @var Site $site */
                    $this->siteNameById[(int) $site->id] = $this->siteName($site);
                }
            });
    }

    private function siteNameById(mixed $siteId): string
    {
        if ($siteId === null || $siteId === '') {
            return '';
        }

        return $this->siteNameById[(int) $siteId] ?? '';
    }

    private function siteName(?Site $site): string
    {
        if (! $site) {
            return '';
        }

        return $this->t($site, 'name', 'en')
            ?: $this->t($site, 'name', 'ar')
            ?: (string) ($site->site_code ?? '');
    }

    private function siteTypeLabel(mixed $v): string
    {
        return match ((int) $v) {
            SiteTypeEnum::MALL => 'Mall',
            SiteTypeEnum::HOSPITAL => 'Hospital',
            SiteTypeEnum::RESIDENTIAL => 'Residential',
            SiteTypeEnum::COMMERCIAL => 'Commercial',
            SiteTypeEnum::INDUSTRIAL => 'Industrial',
            SiteTypeEnum::EDUCATIONAL => 'Educational',
            SiteTypeEnum::OFFICE => 'Office',
            default => $v !== null ? (string) $v : '',
        };
    }

    private function siteStatusLabel(mixed $v): string
    {
        return match ((int) $v) {
            SiteStatusEnum::ACTIVE => 'Active',
            SiteStatusEnum::INACTIVE => 'Inactive',
            SiteStatusEnum::UNDER_MAINTENANCE => 'Under Maintenance',
            SiteStatusEnum::PENDING_ONBOARDING => 'Pending Onboarding',
            default => $v !== null ? (string) $v : '',
        };
    }

    private function jsonLocale(mixed $value, string $locale): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        if (is_array($value)) {
            return (string) ($value[$locale] ?? '');
        }

        if (is_string($value)) {
            $decoded = json_decode($value, true);

            return is_array($decoded) ? (string) ($decoded[$locale] ?? '') : $value;
        }

        return (string) $value;
    }
}
