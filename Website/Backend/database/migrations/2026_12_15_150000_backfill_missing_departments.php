<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * P1-29 (WO-02, INT-08, owner decision D5): everything with no department belongs to Maintenance.
 *
 * - Corrective work orders with no department get Maintenance, so department-scoped admins
 *   and supervisors can see them again.
 * - Admins, supervisors and technicians with no (live) department get Maintenance.
 *
 * Maintenance is created only when something needs it and it does not exist yet.
 */
return new class () extends Migration {
    private const CORRECTIVE = 2;

    private const STAFF_ROLES = ['admin', 'supervisor', 'technician'];

    public function up(): void
    {
        $orders = DB::table('work_orders')
            ->where('work_order_type', self::CORRECTIVE)
            ->whereNull('department_id');

        $staffIds = $this->staffWithoutDepartment();

        if (! $orders->exists() && $staffIds === []) {
            return;
        }

        $maintenanceId = $this->maintenanceId();

        $orders->update(['department_id' => $maintenanceId]);

        $now = Carbon::now();
        foreach (array_chunk($staffIds, 500) as $chunk) {
            DB::table('department_user')->insert(array_map(fn (int $userId) => [
                'user_id' => $userId,
                'department_id' => $maintenanceId,
                'created_at' => $now,
                'updated_at' => $now,
            ], $chunk));

            DB::table('users')->whereIn('id', $chunk)->update(['department_id' => $maintenanceId]);
        }
    }

    public function down(): void
    {
        // Data backfill: nothing to undo.
    }

    /**
     * The shared Maintenance department, created if missing. This runs before P1-30 gives
     * departments a company, so it looks at every department (kept here, not in app code, so
     * the migration does not change when the app does).
     */
    private function maintenanceId(): int
    {
        $id = DB::table('departments')
            ->whereNull('deleted_at')
            ->whereRaw("LOWER(JSON_UNQUOTE(JSON_EXTRACT(name, '$.en'))) = 'maintenance'")
            ->orderByDesc('active')
            ->orderBy('id')
            ->value('id');

        if ($id !== null) {
            return (int) $id;
        }

        $now = Carbon::now();

        return (int) DB::table('departments')->insertGetId([
            'name' => json_encode(['en' => 'Maintenance', 'ar' => 'الصيانة'], JSON_UNESCAPED_UNICODE),
            'description' => null,
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    /**
     * @return int[]
     */
    private function staffWithoutDepartment(): array
    {
        return DB::table('users')
            ->whereNull('users.deleted_at')
            ->whereExists(function ($q) {
                $q->selectRaw('1')
                    ->from('model_has_roles')
                    ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
                    ->whereColumn('model_has_roles.model_id', 'users.id')
                    ->where('model_has_roles.model_type', 'App\\Models\\User')
                    ->whereIn('roles.name', self::STAFF_ROLES);
            })
            ->whereNotExists(function ($q) {
                $q->selectRaw('1')
                    ->from('department_user')
                    ->join('departments', 'departments.id', '=', 'department_user.department_id')
                    ->whereColumn('department_user.user_id', 'users.id')
                    ->whereNull('departments.deleted_at');
            })
            ->where(function ($q) {
                $q->whereNull('users.department_id')
                    ->orWhereNotExists(function ($d) {
                        $d->selectRaw('1')
                            ->from('departments')
                            ->whereColumn('departments.id', 'users.department_id')
                            ->whereNull('departments.deleted_at');
                    });
            })
            ->pluck('users.id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }
};
