<?php

namespace App\Console\Commands;

use App\Enums\PpmPlanStatusEnum;
use App\Models\Incident;
use App\Models\PpmPlan;
use App\Models\User;
use App\Services\PpmPlanService;
use Illuminate\Console\Command;

/**
 * P1-34 (plan 1.F steps 1 and 2): records that a site's people can't see or that never run.
 *
 * Without --fix it changes nothing and lists:
 * - incidents with no site (INT-04): nobody but a super admin sees them and nobody was told;
 * - Active PPM plans with no next_due (INT-05): they never make a work order.
 *
 * With --fix:
 * - an incident with no site takes its reporter's site, when the reporter has exactly one;
 * - an Active plan with a start date gets its next_due from the start date and frequency.
 * Whatever is still listed after --fix needs a person to look at it.
 */
class LifecycleHealth extends Command
{
    protected $signature = 'health:lifecycle {--fix : Fill what can be filled safely}';

    protected $description = 'List incidents without a site and Active PPM plans that never run, and optionally fix them';

    public function handle(PpmPlanService $plans): int
    {
        if ($this->option('fix')) {
            $this->fixIncidents();
            $this->fixPlans($plans);
        }

        $incidents = Incident::query()->whereNull('site_id')->orderBy('id')->get(['id', 'incident_number', 'reported_by_id']);
        $stuckPlans = $this->stuckPlans()->orderBy('id')->get(['id', 'plan_number', 'site_id', 'start_date']);

        $this->line('Incidents with no site: '.$incidents->count());
        foreach ($incidents as $incident) {
            $this->line("  incident id={$incident->id} {$incident->incident_number} reported_by={$incident->reported_by_id}");
        }

        $this->line('Active PPM plans with no next due date: '.$stuckPlans->count());
        foreach ($stuckPlans as $plan) {
            $this->line("  plan id={$plan->id} {$plan->plan_number} site={$plan->site_id}");
        }

        if (! $this->option('fix')) {
            $this->line('Nothing changed. Run with --fix to fill what can be filled.');
        }

        return self::SUCCESS;
    }

    private function stuckPlans()
    {
        return PpmPlan::query()
            ->where('status', PpmPlanStatusEnum::ACTIVE)
            ->whereNull('next_due');
    }

    private function fixIncidents(): void
    {
        $fixed = 0;

        Incident::query()->whereNull('site_id')->whereNotNull('reported_by_id')->orderBy('id')
            ->each(function (Incident $incident) use (&$fixed) {
                $reporter = User::withTrashed()->find($incident->reported_by_id);
                if ($reporter === null) {
                    return;
                }

                $siteIds = $reporter->assignedSites()->pluck('sites.id')->map(fn ($id) => (int) $id)->unique()->values();
                if ($siteIds->count() !== 1) {
                    return;
                }

                $incident->forceFill(['site_id' => $siteIds->first()])->saveQuietly();
                $fixed++;
            });

        $this->line("Incidents given their reporter's site: {$fixed}");
    }

    private function fixPlans(PpmPlanService $plans): void
    {
        $fixed = 0;

        $this->stuckPlans()->whereNotNull('start_date')->whereNotNull('frequency')->orderBy('id')
            ->each(function (PpmPlan $plan) use ($plans, &$fixed) {
                $plan->forceFill([
                    'next_due' => $plans->calculateNextDueFromStartDate($plan->start_date->toDateString(), (int) $plan->frequency),
                ])->saveQuietly();
                $fixed++;
            });

        $this->line("Active plans given a next due date from their start date: {$fixed}");
    }
}
