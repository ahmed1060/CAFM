<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * P1-31 (decision D1, plan 1.C step 9h): move the fixed service types and Maintenance
 * categories into each company's departments.
 *
 * 1. Every company gets a department for each service type its sites use (work orders or
 *    SLAs). After P1-30 most already exist (matched by English name, any case).
 * 2. Departments named like a service type get its code and Soft/Hard class when they have none
 *    (Maintenance is Hard, the other five are Soft).
 * 3. Every Maintenance department with no categories gets today's 7 Maintenance categories, and
 *    corrective requests in Maintenance get the category of the same name.
 * 4. Every site offers every live department of its company (D1a: all by default). Sites that
 *    already have offerings are left alone.
 * 5. Site SLAs move from the service type to the same-named department of the site's company.
 * 6. The one-off report: corrective requests whose old service type doesn't match their
 *    department are listed in work_order_department_mismatches for the owner to decide.
 *    Nothing is changed on those requests. `php artisan work-orders:department-mismatches`
 *    writes the list to a CSV file.
 *
 * The names, codes and categories are written out here, not read from app code, so this
 * migration does not change when the app does. Running it again changes nothing.
 *
 * Owner decision (20 Dec 2026, P1-43 rehearsal): Cleaning is the company's House Keeping
 * department and Landscape its Agriculture department. They are found by those names (or the
 * old ones), coded HK and AGR, and a company that has none gets one with the new name. Without
 * this a company with House Keeping got a second, new Cleaning department.
 */
return new class () extends Migration {
    /**
     * `en`/`ar` name the old service type (the mismatch report uses `en`). `department` is the
     * department's name when one has to be created, and `match` the English department names
     * that count as this service type (any case).
     *
     * @var array<int, array{en: string, ar: string, code: string, class: int, department?: array{en: string, ar: string}, match?: list<string>}>
     */
    private const SERVICE_TYPES = [
        1 => ['en' => 'Maintenance', 'ar' => 'الصيانة', 'code' => 'MNT', 'class' => 2],
        2 => ['en' => 'Cleaning', 'ar' => 'تنظيف', 'code' => 'HK', 'class' => 1,
            'department' => ['en' => 'House Keeping', 'ar' => 'نظافة'], 'match' => ['House Keeping', 'Housekeeping', 'Cleaning']],
        3 => ['en' => 'Pest Control', 'ar' => 'مكافحة آفات', 'code' => 'PST', 'class' => 1],
        4 => ['en' => 'Landscape', 'ar' => 'تنسيق حدائق', 'code' => 'AGR', 'class' => 1,
            'department' => ['en' => 'Agriculture', 'ar' => 'زراعة'], 'match' => ['Agriculture', 'Landscape']],
        5 => ['en' => 'Security', 'ar' => 'أمن', 'code' => 'SEC', 'class' => 1],
        6 => ['en' => 'Transportation', 'ar' => 'نقل', 'code' => 'TRN', 'class' => 1],
    ];

    /** @var array<int, array{en: string, ar: string}> */
    private const MAINTENANCE_CATEGORIES = [
        1 => ['en' => 'Civil', 'ar' => 'مدني'],
        2 => ['en' => 'Electrical', 'ar' => 'كهرباء'],
        3 => ['en' => 'Mechanical', 'ar' => 'ميكانيكا'],
        4 => ['en' => 'Plumbing', 'ar' => 'سباكة'],
        5 => ['en' => 'Fire Fighting', 'ar' => 'مكافحة حريق'],
        6 => ['en' => 'Fire Alarm', 'ar' => 'إنذار حريق'],
        7 => ['en' => 'HVAC', 'ar' => 'تكييف وتبريد'],
    ];

    public function up(): void
    {
        $now = Carbon::now();

        DB::transaction(function () use ($now) {
            $this->createUsedDepartments($now);
            $this->setCodesAndClasses();
            $this->addMaintenanceCategories($now);
            $this->offerDepartmentsAtSites($now);
            $this->moveSlas();
            $this->recordMismatches($now);
        });
    }

    public function down(): void
    {
        // Data move: the schema migration before this one removes what it added.
    }

    private function createUsedDepartments(Carbon $now): void
    {
        $used = DB::table('work_orders')
            ->join('sites', 'sites.id', '=', 'work_orders.site_id')
            ->whereNotNull('work_orders.service_type')
            ->select('sites.company_id', 'work_orders.service_type')
            ->union(
                DB::table('site_service_slas')
                    ->join('sites', 'sites.id', '=', 'site_service_slas.site_id')
                    ->whereNotNull('site_service_slas.service_type')
                    ->whereNull('site_service_slas.deleted_at')
                    ->select('sites.company_id', 'site_service_slas.service_type')
            )
            ->get();

        foreach ($used as $row) {
            $type = self::SERVICE_TYPES[(int) $row->service_type] ?? null;
            if ($type === null || $row->company_id === null) {
                continue;
            }
            if ($this->departmentId((int) $row->company_id, $type) !== null) {
                continue;
            }
            DB::table('departments')->insert([
                'company_id' => (int) $row->company_id,
                'code' => $this->freeCode((int) $row->company_id, $type['code']),
                'service_class' => $type['class'],
                'name' => json_encode($type['department'] ?? ['en' => $type['en'], 'ar' => $type['ar']], JSON_UNESCAPED_UNICODE),
                'active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    private function setCodesAndClasses(): void
    {
        foreach (self::SERVICE_TYPES as $type) {
            $names = $this->names($type);
            $departments = DB::table('departments')
                ->whereNotNull('company_id')
                ->whereRaw("LOWER(JSON_UNQUOTE(JSON_EXTRACT(name, '$.en'))) IN (".implode(',', array_fill(0, count($names), '?')).')', $names)
                ->get(['id', 'company_id', 'code', 'service_class']);

            foreach ($departments as $department) {
                $changes = [];
                if ($department->service_class === null) {
                    $changes['service_class'] = $type['class'];
                }
                if ($department->code === null) {
                    $changes['code'] = $this->freeCode((int) $department->company_id, $type['code']);
                }
                if ($changes !== []) {
                    DB::table('departments')->where('id', $department->id)->update($changes);
                }
            }
        }
    }

    private function addMaintenanceCategories(Carbon $now): void
    {
        $maintenanceIds = DB::table('departments')
            ->whereNotNull('company_id')
            ->whereRaw("LOWER(JSON_UNQUOTE(JSON_EXTRACT(name, '$.en'))) = 'maintenance'")
            ->pluck('id')
            ->map(fn ($id) => (int) $id);

        foreach ($maintenanceIds as $departmentId) {
            if (! DB::table('department_categories')->where('department_id', $departmentId)->exists()) {
                $sort = 0;
                foreach (self::MAINTENANCE_CATEGORIES as $category) {
                    DB::table('department_categories')->insert([
                        'department_id' => $departmentId,
                        'name' => json_encode($category, JSON_UNESCAPED_UNICODE),
                        'active' => true,
                        'sort_order' => ++$sort,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }

            foreach (self::MAINTENANCE_CATEGORIES as $value => $category) {
                $categoryId = DB::table('department_categories')
                    ->where('department_id', $departmentId)
                    ->whereRaw("LOWER(JSON_UNQUOTE(JSON_EXTRACT(name, '$.en'))) = ?", [mb_strtolower($category['en'])])
                    ->orderBy('id')
                    ->value('id');
                if ($categoryId === null) {
                    continue;
                }

                DB::table('work_orders')
                    ->where('department_id', $departmentId)
                    ->where('maintenance_category', $value)
                    ->whereNull('department_category_id')
                    ->update(['department_category_id' => $categoryId]);
            }
        }
    }

    private function offerDepartmentsAtSites(Carbon $now): void
    {
        $sites = DB::table('sites')
            ->whereNull('deleted_at')
            ->whereNotNull('company_id')
            ->whereNotExists(fn ($query) => $query->from('department_site')->whereColumn('department_site.site_id', 'sites.id'))
            ->get(['id', 'company_id']);

        foreach ($sites as $site) {
            $departmentIds = DB::table('departments')
                ->where('company_id', $site->company_id)
                ->whereNull('deleted_at')
                ->pluck('id');

            $rows = $departmentIds->map(fn ($departmentId) => [
                'department_id' => (int) $departmentId,
                'site_id' => (int) $site->id,
                'created_at' => $now,
                'updated_at' => $now,
            ])->all();

            if ($rows !== []) {
                DB::table('department_site')->insert($rows);
            }
        }
    }

    private function moveSlas(): void
    {
        $slas = DB::table('site_service_slas')
            ->join('sites', 'sites.id', '=', 'site_service_slas.site_id')
            ->whereNull('site_service_slas.department_id')
            ->whereNotNull('site_service_slas.service_type')
            ->orderBy('site_service_slas.id')
            ->get(['site_service_slas.id', 'site_service_slas.site_id', 'site_service_slas.service_type',
                'site_service_slas.priority', 'site_service_slas.deleted_at', 'sites.company_id']);

        foreach ($slas as $sla) {
            $type = self::SERVICE_TYPES[(int) $sla->service_type] ?? null;
            $departmentId = $type !== null && $sla->company_id !== null
                ? $this->departmentId((int) $sla->company_id, $type)
                : null;

            if ($departmentId === null) {
                continue;
            }

            $taken = DB::table('site_service_slas')
                ->where('site_id', $sla->site_id)
                ->where('department_id', $departmentId)
                ->where('priority', $sla->priority)
                ->exists();

            if ($taken) {
                // Only a deleted duplicate can clash; the live row wins.
                if ($sla->deleted_at !== null) {
                    DB::table('site_service_slas')->where('id', $sla->id)->delete();
                }

                continue;
            }

            DB::table('site_service_slas')->where('id', $sla->id)->update(['department_id' => $departmentId]);
        }
    }

    private function recordMismatches(Carbon $now): void
    {
        $orders = DB::table('work_orders')
            ->join('departments', 'departments.id', '=', 'work_orders.department_id')
            ->leftJoin('sites', 'sites.id', '=', 'work_orders.site_id')
            ->leftJoin('work_order_department_mismatches as m', 'm.work_order_id', '=', 'work_orders.id')
            ->whereNull('m.id')
            ->where('work_orders.work_order_type', 2) // corrective
            ->whereNotNull('work_orders.service_type')
            ->get(['work_orders.id', 'work_orders.wo_number', 'work_orders.service_type', 'sites.company_id',
                'departments.id as department_id', 'departments.name as department_name']);

        $rows = [];
        foreach ($orders as $order) {
            $type = self::SERVICE_TYPES[(int) $order->service_type] ?? null;
            $departmentName = (string) (json_decode((string) $order->department_name, true)['en'] ?? '');

            if ($type !== null && in_array(mb_strtolower(trim($departmentName)), $this->names($type), true)) {
                continue;
            }

            $rows[] = [
                'work_order_id' => (int) $order->id,
                'wo_number' => $order->wo_number,
                'company_id' => $order->company_id !== null ? (int) $order->company_id : null,
                'service_type' => (int) $order->service_type,
                'service_type_name' => $type['en'] ?? (string) $order->service_type,
                'department_id' => (int) $order->department_id,
                'department_name' => $departmentName,
                'created_at' => $now,
            ];
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('work_order_department_mismatches')->insert($chunk);
        }
    }

    /**
     * The English department names (lower case) that count as this service type, in order of
     * preference.
     *
     * @return list<string>
     */
    private function names(array $type): array
    {
        return array_values(array_unique(array_map('mb_strtolower', $type['match'] ?? [$type['en']])));
    }

    /**
     * The company's live department for this service type: the first name in its list that the
     * company has (any case), active first, then lowest id.
     */
    private function departmentId(int $companyId, array $type): ?int
    {
        foreach ($this->names($type) as $name) {
            $id = DB::table('departments')
                ->where('company_id', $companyId)
                ->whereNull('deleted_at')
                ->whereRaw("LOWER(JSON_UNQUOTE(JSON_EXTRACT(name, '$.en'))) = ?", [$name])
                ->orderByDesc('active')
                ->orderBy('id')
                ->value('id');

            if ($id !== null) {
                return (int) $id;
            }
        }

        return null;
    }

    /** The code, or the code with a number after it when the company already uses it. */
    private function freeCode(int $companyId, string $code): string
    {
        $candidate = $code;
        $n = 1;
        while (DB::table('departments')->where('company_id', $companyId)->where('code', $candidate)->exists()) {
            $candidate = $code.'-'.(++$n);
        }

        return $candidate;
    }
};
