<?php

namespace App\Http\Controllers\Dashboard\Logs;

use App\Http\Controllers\Controller;
use App\Http\Resources\Dashboard\SystemLogResource;
use App\Models\SystemLog;
use App\Services\SystemLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class SystemLogController extends Controller
{
    public function __construct(
        private SystemLogService $systemLogService
    ) {
    }

    /**
     * Paginated system audit log (assets / work orders). Requires `view system logs` permission.
     */
    public function index(Request $request)
    {
        abort_unless($request->user()->can('view system logs'), 403);
        $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
        ]);

        $callback = function ($query) use ($request) {
            // P1-39 (PERF-07c): plain range on created_at so the created_at index is used.
            if ($request->filled('start_date')) {
                $query->where('created_at', '>=', Carbon::parse($request->input('start_date'))->startOfDay());
            }
            if ($request->filled('end_date')) {
                $query->where('created_at', '<=', Carbon::parse($request->input('end_date'))->endOfDay());
            }
        };

        $logs = $this->systemLogService->list(
            withRelations: ['actor.roles', 'site', 'company'],
            orderBy: 'id',
            orderType: 'desc',
            callback: $callback,
        );

        return SystemLogResource::collection($logs);
    }

    public function show(Request $request, SystemLog $system_log)
    {
        abort_unless($request->user()->can('view system logs'), 403);

        $this->systemLogService->loadRelations($system_log, ['actor.roles', 'site', 'company']);

        return SystemLogResource::make($system_log);
    }
}
