<?php

namespace App\Console\Commands;

use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Support\MaintenanceDepartment;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * P1-32 (plan 1.D step B2): what is left without a department after the PPM department
 * migration, and the same fill again on request.
 *
 * Without --fix it changes nothing and only counts:
 * - PPM plans with no department (with and without a site),
 * - open PPM work orders whose department is not their plan's.
 *
 * With --fix, plans with a site get their company's Maintenance department (D5) and open PPM
 * work orders take their plan's department and category. Running it again changes nothing.
 */
class PpmDepartments extends Command
{
    protected $signature = 'ppm:departments {--fix : Give plans with no department Maintenance and copy plan departments onto open PPM work orders}';

    protected $description = 'Count PPM plans and open PPM work orders without the right department, and optionally fix them';

    public function handle(): int
    {
        $this->report('Before');

        if (! $this->option('fix')) {
            $this->line('Nothing changed. Run with --fix to fill them.');

            return self::SUCCESS;
        }

        DB::transaction(function () {
            $companyIds = DB::table('ppm_plans')
                ->join('sites', 'sites.id', '=', 'ppm_plans.site_id')
                ->whereNull('ppm_plans.deleted_at')
                ->whereNull('ppm_plans.department_id')
                ->whereNotNull('sites.company_id')
                ->distinct()
                ->pluck('sites.company_id');

            foreach ($companyIds as $companyId) {
                DB::table('ppm_plans')
                    ->whereNull('department_id')
                    ->whereIn('site_id', DB::table('sites')->where('company_id', $companyId)->select('id'))
                    ->update(['department_id' => MaintenanceDepartment::id((int) $companyId)]);
            }

            $this->openPpmWorkOrdersOffPlan()->update([
                'work_orders.department_id' => DB::raw('ppm_plans.department_id'),
                'work_orders.department_category_id' => DB::raw('ppm_plans.department_category_id'),
            ]);
        });

        $this->report('After');

        return self::SUCCESS;
    }

    private function report(string $when): void
    {
        $plansWithSite = DB::table('ppm_plans')->whereNull('deleted_at')->whereNull('department_id')->whereNotNull('site_id')->count();
        $plansWithoutSite = DB::table('ppm_plans')->whereNull('deleted_at')->whereNull('department_id')->whereNull('site_id')->count();
        $workOrders = $this->openPpmWorkOrdersOffPlan()->count();

        $this->info("{$when}:");
        $this->line("  PPM plans with a site and no department: {$plansWithSite}");
        $this->line("  PPM plans with no site and no department (need a site first): {$plansWithoutSite}");
        $this->line("  Open PPM work orders not in their plan's department: {$workOrders}");
    }

    private function openPpmWorkOrdersOffPlan()
    {
        return DB::table('work_orders')
            ->join('ppm_plans', 'ppm_plans.id', '=', 'work_orders.ppm_plan_id')
            ->where('work_orders.work_order_type', WorkOrderTypeEnum::PPM)
            ->whereNull('work_orders.deleted_at')
            ->where('work_orders.status', '!=', WorkOrderStatusEnum::CLOSED)
            ->whereNull('work_orders.completed_at')
            ->whereNotNull('ppm_plans.department_id')
            ->where(fn ($q) => $q->whereNull('work_orders.department_id')
                ->orWhereColumn('work_orders.department_id', '!=', 'ppm_plans.department_id')
                ->orWhere(fn ($c) => $c->whereNull('work_orders.department_category_id')->whereNotNull('ppm_plans.department_category_id'))
                ->orWhere(fn ($c) => $c->whereNotNull('work_orders.department_category_id')->whereNull('ppm_plans.department_category_id'))
                ->orWhereColumn('work_orders.department_category_id', '!=', 'ppm_plans.department_category_id'));
    }
}
