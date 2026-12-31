<?php

namespace App\Http\Controllers\Dashboard\Logs;

use App\Enums\SystemLogAction;
use App\Exports\ActivityLogExport;
use App\Http\Controllers\Controller;
use App\Http\Resources\Dashboard\ActivityLogResource;
use App\Models\SystemLog;
use App\Services\SystemLogService;
use App\Support\Audit\AuditAreas;
use App\Support\Audit\AuditReader;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SystemLogController extends Controller
{
    public function __construct(
        private SystemLogService $systemLogService
    ) {
    }

    /**
     * Paginated system audit log (assets / work orders). For the super admin only (decision A1),
     * whatever a role was given: the lines are of every company.
     */
    public function index(Request $request)
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        $filters = $this->filters($request);

        $logs = $this->systemLogService->list(
            withRelations: ['actor.roles', 'site', 'company'],
            orderBy: 'id',
            orderType: 'desc',
            callback: fn ($query) => $this->applyFilters($query, $filters),
        );
        app(AuditReader::class)->prepare($logs);

        return ActivityLogResource::collection($logs);
    }

    /** The lines the screen shows, in an Excel file. The export leaves a line of its own. */
    public function export(Request $request, ActivityLogExport $export): BinaryFileResponse
    {
        abort_unless($request->user()->isSuperAdmin(), 403);
        $query = SystemLog::query();
        $this->applyFilters($query, $this->filters($request));

        return response()->download($export->build($query), 'activity_log_'.now()->format('Y-m-d_His').'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    public function show(Request $request, SystemLog $system_log)
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        $this->systemLogService->loadRelations($system_log, ['actor.roles', 'site', 'company']);

        app(AuditReader::class)->prepare([$system_log]);

        return ActivityLogResource::make($system_log);
    }

    /** @return array<string, mixed> */
    private function filters(Request $request): array
    {
        return $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'area' => ['nullable', Rule::in(AuditAreas::names())],
            'record' => ['nullable', 'string', 'max:50'],
            'record_id' => ['nullable', 'integer'],
            'actor_id' => ['nullable', 'integer'],
            'site_id' => ['nullable', 'integer'],
            'company_id' => ['nullable', 'integer'],
            'action' => ['nullable', 'string', 'max:100'],
            'search' => ['nullable', 'string', 'max:100'],
            'with_notifications' => ['nullable', 'boolean'],
        ]);
    }

    /** @param  array<string, mixed>  $filters */
    private function applyFilters(Builder $query, array $filters): void
    {
        $filters = array_filter($filters, fn ($value) => $value !== null && $value !== '');

        // P1-39 (PERF-07c): plain range on created_at so the created_at index is used.
        if (isset($filters['start_date'])) {
            $query->where('created_at', '>=', Carbon::parse($filters['start_date'])->startOfDay());
        }
        if (isset($filters['end_date'])) {
            $query->where('created_at', '<=', Carbon::parse($filters['end_date'])->endOfDay());
        }
        foreach (['actor_id', 'site_id', 'company_id', 'action'] as $column) {
            if (isset($filters[$column])) {
                $query->where($column, $filters[$column]);
            }
        }
        if (isset($filters['area'])) {
            AuditAreas::filter($query, $filters['area']);
        }
        if (isset($filters['record'])) {
            $query->where('subject_type', AuditAreas::record($filters['record']) ?? $filters['record']);
        }
        if (isset($filters['record_id'])) {
            $query->where('subject_id', $filters['record_id']);
        }
        if (isset($filters['search'])) {
            $like = '%'.addcslashes($filters['search'], '%_\\').'%';
            $query->where(fn (Builder $any) => $any
                ->whereRaw("json_unquote(json_extract(metadata, '$.name')) like ?", [$like])
                ->orWhereRaw("json_unquote(json_extract(metadata, '$.email')) like ?", [$like])
                ->orWhereRaw("json_unquote(json_extract(new_values, '$.wo_number')) like ?", [$like])
                ->orWhereRaw("json_unquote(json_extract(new_values, '$.serial_number')) like ?", [$like]));
        }
        // Decision A2: notifications are kept and shown only when asked for.
        if (! filter_var($filters['with_notifications'] ?? false, FILTER_VALIDATE_BOOL)) {
            $query->where('action', '!=', SystemLogAction::NOTIFICATION_CREATED);
        }
    }
}
