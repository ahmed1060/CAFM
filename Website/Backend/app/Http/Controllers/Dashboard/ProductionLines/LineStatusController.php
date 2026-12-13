<?php

namespace App\Http\Controllers\Dashboard\ProductionLines;

use App\Enums\AssetStatusEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\AssetPpmSchedule;
use App\Models\ProductionLine;
use App\Models\WorkOrder;
use App\Services\Industrial\RunningHoursSchedule;
use App\Traits\AuthorizesSiteAccess;
use Illuminate\Http\JsonResponse;

/**
 * V7 / CAFM Industrial, S5: one production line at a glance, for the line dashboard and the readings
 * round: its machines in line order, each with its counter, its most urgent PPM and its open work.
 *
 *   GET /production-lines/{id}/status
 */
class LineStatusController extends Controller
{
    use AuthorizesSiteAccess;

    private const STATE_ORDER = ['due' => 3, 'due_soon' => 2, 'ok' => 1, 'not_started' => 0];

    public function __construct(private RunningHoursSchedule $schedule)
    {
        $this->middleware('permission:assets.view_list|asset_meters.record');
    }

    public function show(string $id): JsonResponse
    {
        $line = ProductionLine::query()->with('site:id,name')->find($id);
        if (! $line) {
            abort(404, 'Production line not found');
        }
        $this->authorizeSiteAccessFor($line);

        $machines = Asset::query()
            ->where('production_line_id', $line->id)
            ->orderByRaw('line_position IS NULL')->orderBy('line_position')->orderBy('id')
            ->get()
            ->map(fn (Asset $machine) => $this->machineRow($machine))
            ->values();

        return response()->json([
            'message' => 'Line status retrieved successfully',
            'data' => [
                'line' => [
                    'id' => $line->id,
                    'name' => $line->getTranslations('name'),
                    'code' => $line->code,
                    'site' => $line->site ? ['id' => $line->site->id, 'name' => $line->site->getTranslations('name')] : null,
                ],
                'machines' => $machines,
                'totals' => [
                    'machines' => $machines->count(),
                    'due' => $machines->where('next_ppm.state', 'due')->count(),
                    'due_soon' => $machines->where('next_ppm.state', 'due_soon')->count(),
                    'under_maintenance' => $machines->where('status', AssetStatusEnum::UNDER_MAINTENANCE)->count(),
                    'open_ppm' => $machines->sum('open_ppm'),
                    'open_corrective' => $machines->sum('open_corrective'),
                ],
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function machineRow(Asset $machine): array
    {
        $latest = $this->schedule->latest($machine);
        $perDay = $this->schedule->hoursPerDay($machine);
        $plans = $this->schedule->schedulesForMachine($machine, true)
            ->map(fn (AssetPpmSchedule $row) => $this->schedule->describe($this->schedule->ensureStarted($row), $latest?->reading, $perDay));

        // The most urgent plan: by state, then by progress.
        $next = $plans->sortByDesc(fn ($p) => [self::STATE_ORDER[$p['state']] ?? 0, $p['progress'] ?? -1])->first();

        $assetIds = $this->familyIds($machine);
        $open = WorkOrder::query()
            ->whereIn('asset_id', $assetIds)
            ->where('status', '!=', WorkOrderStatusEnum::CLOSED)
            ->selectRaw('work_order_type, COUNT(*) as total')
            ->groupBy('work_order_type')
            ->pluck('total', 'work_order_type');

        return [
            'id' => $machine->id,
            'serial_number' => $machine->serial_number,
            'name' => $machine->getTranslations('name'),
            'status' => $machine->status !== null ? (int) $machine->status : null,
            'criticality' => $machine->criticality,
            'line_area' => $machine->line_area,
            'line_position' => $machine->line_position,
            'current_hours' => $latest?->reading,
            'last_read_at' => $latest?->read_at?->toIso8601String(),
            'hours_per_day' => $perDay,
            'plans_count' => $plans->count(),
            'next_ppm' => $next,
            'open_ppm' => (int) ($open[WorkOrderTypeEnum::PPM] ?? 0),
            'open_corrective' => (int) ($open[WorkOrderTypeEnum::CORRECTIVE] ?? 0),
        ];
    }

    /** The machine and its units and components. @return list<int> */
    private function familyIds(Asset $machine): array
    {
        $ids = [$machine->id];
        $level = [$machine->id];
        for ($depth = 0; $depth < 3 && $level !== []; $depth++) {
            $level = Asset::query()->whereIn('parent_id', $level)->pluck('id')->all();
            $ids = array_merge($ids, $level);
        }

        return $ids;
    }
}
