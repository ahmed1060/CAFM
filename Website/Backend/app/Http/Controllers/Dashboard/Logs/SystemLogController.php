<?php

namespace App\Http\Controllers\Dashboard\Logs;

use App\Http\Controllers\Controller;
use App\Http\Resources\Dashboard\SystemLogResource;
use App\Models\SystemLog;
use App\Services\SystemLogService;
use Illuminate\Http\Request;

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

        $callback = function ($query) use ($request) {
            if ($request->filled('start_date')) {
                $query->whereDate('created_at', '>=', $request->input('start_date'));
            }
            if ($request->filled('end_date')) {
                $query->whereDate('created_at', '<=', $request->input('end_date'));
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
