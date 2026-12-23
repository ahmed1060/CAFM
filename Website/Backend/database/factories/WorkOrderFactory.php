<?php

namespace Database\Factories;

use App\Enums\ServiceTypeEnum;
use App\Enums\WorkOrderPriorityEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Models\Asset;
use App\Models\Department;
use App\Models\PpmPlan;
use App\Models\Site;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Corrective by default; ->ppm() makes a generated PPM order for a plan and asset.
 * The department is made in the site's own company, as the store rules require.
 *
 * @extends Factory<WorkOrder>
 */
class WorkOrderFactory extends Factory
{
    protected $model = WorkOrder::class;

    public function definition(): array
    {
        return [
            'wo_number' => 'WO-'.fake()->unique()->numerify('########'),
            'work_order_type' => WorkOrderTypeEnum::CORRECTIVE,
            'site_id' => Site::factory(),
            'department_id' => fn (array $attributes) => Department::factory()->create([
                'company_id' => Site::query()->findOrFail($attributes['site_id'])->company_id,
            ])->id,
            'service_type' => ServiceTypeEnum::MAINTENANCE,
            'priority' => WorkOrderPriorityEnum::MEDIUM,
            'description' => fake()->sentence(),
            'status' => WorkOrderStatusEnum::SUBMITTED,
            'created_by' => User::factory(),
            'reported_by' => fn (array $attributes) => $attributes['created_by'],
        ];
    }

    public function status(int $status): static
    {
        return $this->state(['status' => $status]);
    }

    public function ppm(): static
    {
        return $this->state([
            'work_order_type' => WorkOrderTypeEnum::PPM,
            'reported_by' => null,
            'ppm_plan_id' => fn (array $attributes) => PpmPlan::factory()->create(['site_id' => $attributes['site_id']])->id,
            'asset_id' => fn (array $attributes) => Asset::factory()->create(['site_id' => $attributes['site_id']])->id,
            'ppm_due_date' => now()->toDateString(),
            'priority' => WorkOrderPriorityEnum::LOW,
        ]);
    }
}
