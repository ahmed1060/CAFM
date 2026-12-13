<?php

namespace App\Http\Controllers\Dashboard\Assets;

use App\Enums\MeterReadingSourceEnum;
use App\Enums\PermissionEnum;
use App\Enums\WorkOrderTypeEnum;
use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\AssetMeterReading;
use App\Models\AssetPpmSchedule;
use App\Models\WorkOrder;
use App\Services\Industrial\RunningHoursSchedule;
use App\Traits\AuthorizesSiteAccess;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * V7 / CAFM Industrial, S4: a machine's running-hours counter.
 *
 *   GET  /assets/{id}/meter-readings   the machine, its latest readings and where each of its plans stands
 *   POST /assets/{id}/meter-readings   record a reading (a unit or component records its machine's)
 *   POST /meter-readings/round         several machines at once (a line round); each row stands alone
 */
class MeterReadingController extends Controller
{
    use AuthorizesSiteAccess;

    public function __construct(private RunningHoursSchedule $schedule)
    {
        $this->middleware('permission:'.PermissionEnum::ASSETS_VIEW_DETAILS.'|'.PermissionEnum::ASSET_METERS_RECORD)->only('index');
        $this->middleware('permission:'.PermissionEnum::ASSET_METERS_RECORD)->only(['store', 'round']);
    }

    public function index(string $id): JsonResponse
    {
        $machine = $this->schedule->machineOf($this->asset($id));

        $readings = AssetMeterReading::query()
            ->where('asset_id', $machine->id)
            ->with(['recordedByUser', 'workOrder:id,wo_number'])
            ->orderByDesc('read_at')->orderByDesc('id')
            ->limit(50)
            ->get();
        $current = $readings->first()?->reading;

        $plans = $this->schedule->schedulesForMachine($machine)
            ->map(fn (AssetPpmSchedule $row) => $this->planRow($this->schedule->ensureStarted($row), $current))
            ->values();

        return response()->json([
            'message' => 'Meter readings retrieved successfully',
            'data' => [
                'machine' => ['id' => $machine->id, 'serial_number' => $machine->serial_number, 'name' => $machine->getTranslations('name')],
                'current_hours' => $current,
                'readings' => $readings->map(fn (AssetMeterReading $r) => [
                    'id' => $r->id,
                    'reading' => $r->reading,
                    'read_at' => $r->read_at?->toIso8601String(),
                    'source' => $r->source,
                    'source_label' => MeterReadingSourceEnum::labels()[$r->source] ?? '',
                    'work_order' => $r->workOrder ? ['id' => $r->workOrder->id, 'wo_number' => $r->workOrder->wo_number] : null,
                    'recorded_by' => $r->recordedByUser ? ['id' => $r->recordedByUser->id, 'name' => $r->recordedByUser->full_name] : null,
                    'note' => $r->note,
                ])->values(),
                'plans' => $plans,
            ],
        ]);
    }

    public function store(Request $request, string $id): JsonResponse
    {
        $asset = $this->asset($id);
        $data = $this->validateReading($request->all());

        if (! empty($data['work_order_id'])) {
            $this->assertFinishingWorkOrder((int) $data['work_order_id'], $asset);
        }

        $row = $this->schedule->record($asset, (float) $data['reading'], $request->user(), $data);

        return response()->json([
            'message' => 'Reading recorded',
            'data' => ['id' => $row->id, 'asset_id' => $row->asset_id, 'reading' => $row->reading, 'read_at' => $row->read_at?->toIso8601String(), 'source' => $row->source],
        ], 201);
    }

    public function round(Request $request): JsonResponse
    {
        $data = $request->validate([
            'read_at' => ['nullable', 'date', 'before_or_equal:now'],
            'readings' => ['required', 'array', 'min:1', 'max:200'],
            'readings.*.asset_id' => ['required', 'integer'],
            'readings.*.reading' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'readings.*.note' => ['nullable', 'string', 'max:255'],
        ]);

        $results = [];
        foreach ($data['readings'] as $line) {
            try {
                $asset = $this->asset((string) $line['asset_id']);
                $row = $this->schedule->record($asset, (float) $line['reading'], $request->user(), [
                    'read_at' => $data['read_at'] ?? null,
                    'note' => $line['note'] ?? null,
                ]);
                $results[] = ['asset_id' => (int) $line['asset_id'], 'ok' => true, 'reading_id' => $row->id];
            } catch (ValidationException $e) {
                $results[] = ['asset_id' => (int) $line['asset_id'], 'ok' => false, 'error' => collect($e->errors())->flatten()->first()];
            } catch (AuthorizationException $e) {
                $results[] = ['asset_id' => (int) $line['asset_id'], 'ok' => false, 'error' => 'Not allowed'];
            } catch (HttpException $e) {
                $results[] = ['asset_id' => (int) $line['asset_id'], 'ok' => false, 'error' => $e->getMessage() ?: 'Not allowed'];
            }
        }

        $saved = count(array_filter($results, fn ($r) => $r['ok']));

        return response()->json([
            'message' => "{$saved} of ".count($results).' readings recorded',
            'data' => $results,
        ]);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function validateReading(array $input): array
    {
        return validator($input, [
            'reading' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'read_at' => ['nullable', 'date', 'before_or_equal:now'],
            'note' => ['nullable', 'string', 'max:255', 'required_if:meter_replaced,true,1'],
            'meter_replaced' => ['sometimes', 'boolean'],
            'work_order_id' => ['nullable', 'integer'],
        ], [
            'note.required_if' => 'Say why the counter was replaced.',
        ])->validate();
    }

    /** The reading given when a PPM is finished must be for that PPM's machine. */
    private function assertFinishingWorkOrder(int $workOrderId, Asset $asset): void
    {
        $workOrder = WorkOrder::query()->find($workOrderId);
        $ok = $workOrder
            && (int) $workOrder->work_order_type === WorkOrderTypeEnum::PPM
            && $workOrder->asset_id
            && $this->schedule->machineOf(Asset::query()->findOrFail($workOrder->asset_id))->id === $this->schedule->machineOf($asset)->id;
        if (! $ok) {
            throw ValidationException::withMessages(['work_order_id' => 'This PPM is not on this machine.']);
        }
    }

    private function asset(string $id): Asset
    {
        $asset = Asset::query()->find($id);
        if (! $asset) {
            abort(404, 'Asset not found');
        }
        $this->authorizeSiteAccessFor($asset);

        return $asset;
    }

    /**
     * @return array<string, mixed>
     */
    private function planRow(AssetPpmSchedule $row, ?float $current): array
    {
        $plan = $row->plan;
        $open = $this->schedule->openWorkOrder($row);

        return [
            'schedule_id' => $row->id,
            'plan' => ['id' => $plan->id, 'plan_number' => $plan->plan_number, 'name' => $plan->getTranslations('name'), 'status' => $plan->status],
            'asset' => ['id' => $row->asset->id, 'serial_number' => $row->asset->serial_number, 'name' => $row->asset->getTranslations('name')],
            'trigger' => RunningHoursSchedule::triggerLabel($plan),
            'hours_interval' => $plan->hours_interval,
            'calendar_every' => $plan->calendar_every,
            'frequency' => $plan->frequency,
            'last_done_at' => $row->last_done_at?->toDateString(),
            'last_done_hours' => $row->last_done_hours,
            'due_hours' => $row->due_hours,
            'due_date' => $row->due_date?->toDateString(),
            'hours_left' => $row->due_hours !== null && $current !== null ? round($row->due_hours - $current, 1) : null,
            'open_work_order' => $open ? ['id' => $open->id, 'wo_number' => $open->wo_number, 'status' => $open->status] : null,
        ];
    }
}
