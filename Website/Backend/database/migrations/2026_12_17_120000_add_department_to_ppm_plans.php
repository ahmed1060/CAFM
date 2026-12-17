<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * P1-32 (plan 1.D, decisions D3 and D5): PPM plans get a department, and their PPM work orders
 * follow it.
 *
 * 1. ppm_plans gets department_id and an optional department_category_id. Both stay nullable
 *    in the database (a plan with no site has no company yet); the app requires the department
 *    on every new or edited plan.
 * 2. Every plan with a site and no department gets its company's Maintenance department (D5).
 *    Maintenance is created for a company only when it is missing.
 * 3. PPM work orders take their plan's department and category: open ones always, closed ones
 *    only when they have no department yet, so history keeps what it had.
 *
 * Names and codes are written out here, not read from app code, so the migration does not
 * change when the app does. Running it again changes nothing. `php artisan ppm:departments`
 * lists anything left without a department.
 */
return new class () extends Migration {
    private const PPM = 1;
    private const CLOSED = 8;
    private const HARD = 2;

    /** @var list<array{en: string, ar: string}> */
    private const MAINTENANCE_CATEGORIES = [
        ['en' => 'Civil', 'ar' => 'مدني'],
        ['en' => 'Electrical', 'ar' => 'كهرباء'],
        ['en' => 'Mechanical', 'ar' => 'ميكانيكا'],
        ['en' => 'Plumbing', 'ar' => 'سباكة'],
        ['en' => 'Fire Fighting', 'ar' => 'مكافحة حريق'],
        ['en' => 'Fire Alarm', 'ar' => 'إنذار حريق'],
        ['en' => 'HVAC', 'ar' => 'تكييف وتبريد'],
    ];

    public function up(): void
    {
        Schema::table('ppm_plans', function (Blueprint $table) {
            $table->foreignId('department_id')->nullable()->after('site_id')
                ->constrained('departments')->restrictOnDelete();
            $table->foreignId('department_category_id')->nullable()->after('department_id')
                ->constrained('department_categories')->restrictOnDelete();
        });

        DB::transaction(function () {
            $this->giveMaintenanceToPlans();
            $this->copyToPpmWorkOrders();
        });
    }

    public function down(): void
    {
        Schema::table('ppm_plans', function (Blueprint $table) {
            $table->dropForeign(['department_category_id']);
            $table->dropForeign(['department_id']);
            $table->dropColumn(['department_category_id', 'department_id']);
        });
    }

    private function giveMaintenanceToPlans(): void
    {
        $companyIds = DB::table('ppm_plans')
            ->join('sites', 'sites.id', '=', 'ppm_plans.site_id')
            ->whereNull('ppm_plans.department_id')
            ->whereNotNull('sites.company_id')
            ->distinct()
            ->pluck('sites.company_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        foreach ($companyIds as $companyId) {
            $maintenanceId = $this->maintenanceId($companyId);

            DB::table('ppm_plans')
                ->whereNull('department_id')
                ->whereIn('site_id', DB::table('sites')->where('company_id', $companyId)->select('id'))
                ->update(['department_id' => $maintenanceId]);
        }
    }

    private function copyToPpmWorkOrders(): void
    {
        $join = fn ($query) => $query
            ->join('ppm_plans', 'ppm_plans.id', '=', 'work_orders.ppm_plan_id')
            ->where('work_orders.work_order_type', self::PPM)
            ->whereNotNull('ppm_plans.department_id');

        $join(DB::table('work_orders'))
            ->where('work_orders.status', '!=', self::CLOSED)
            ->whereNull('work_orders.completed_at')
            ->update([
                'work_orders.department_id' => DB::raw('ppm_plans.department_id'),
                'work_orders.department_category_id' => DB::raw('ppm_plans.department_category_id'),
            ]);

        $join(DB::table('work_orders'))
            ->whereNull('work_orders.department_id')
            ->update([
                'work_orders.department_id' => DB::raw('ppm_plans.department_id'),
                'work_orders.department_category_id' => DB::raw('ppm_plans.department_category_id'),
            ]);
    }

    /**
     * The company's Maintenance department (English name, any case, live, active first),
     * created with its code, class, site offerings and categories when it is missing.
     */
    private function maintenanceId(int $companyId): int
    {
        $id = DB::table('departments')
            ->where('company_id', $companyId)
            ->whereNull('deleted_at')
            ->whereRaw("LOWER(JSON_UNQUOTE(JSON_EXTRACT(name, '$.en'))) = 'maintenance'")
            ->orderByDesc('active')
            ->orderBy('id')
            ->value('id');

        if ($id !== null) {
            return (int) $id;
        }

        $now = Carbon::now();
        $codeTaken = DB::table('departments')->where('company_id', $companyId)->where('code', 'MNT')->exists();
        $id = (int) DB::table('departments')->insertGetId([
            'company_id' => $companyId,
            'code' => $codeTaken ? null : 'MNT',
            'service_class' => self::HARD,
            'name' => json_encode(['en' => 'Maintenance', 'ar' => 'الصيانة'], JSON_UNESCAPED_UNICODE),
            'description' => null,
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $siteIds = DB::table('sites')->where('company_id', $companyId)->whereNull('deleted_at')->pluck('id');
        DB::table('department_site')->insert($siteIds->map(fn ($siteId) => [
            'department_id' => $id,
            'site_id' => (int) $siteId,
            'created_at' => $now,
            'updated_at' => $now,
        ])->all());

        $sort = 0;
        DB::table('department_categories')->insert(array_map(fn (array $name) => [
            'department_id' => $id,
            'name' => json_encode($name, JSON_UNESCAPED_UNICODE),
            'active' => true,
            'sort_order' => ++$sort,
            'created_at' => $now,
            'updated_at' => $now,
        ], self::MAINTENANCE_CATEGORIES));

        return $id;
    }
};
