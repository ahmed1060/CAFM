<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * P1-30 (WO-06, decision D2): every department belongs to one company.
 *
 * Owner decision (17 Dec 2026): every company gets a copy of every department that exists
 * today, so nobody's lists change. A deleted department is copied only to the companies whose
 * records still use it.
 *
 * For each department with no company yet:
 * - The first company keeps the existing row (so its id stays); every other company gets a copy.
 * - Work orders move to the copy of their site's company.
 * - A user's department links move to the copies of the user's companies, and the user's
 *   legacy department_id to the copy of their main company.
 *
 * Only departments with no company are touched, so running it again changes nothing. It also
 * runs as-is on a copy of the V1 database at release (plan 7.4).
 */
return new class () extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('departments', 'company_id')) {
            Schema::table('departments', function (Blueprint $table) {
                $table->foreignId('company_id')->nullable()->after('id')->constrained('companies');
                $table->index(['company_id', 'active']);
            });
        }

        $liveCompanyIds = DB::table('companies')->whereNull('deleted_at')->orderBy('id')->pluck('id')
            ->map(fn ($id) => (int) $id)->all();

        $userCompanies = $this->userCompanies();

        $departments = DB::table('departments')->whereNull('company_id')->orderBy('id')->get();

        foreach ($departments as $department) {
            DB::transaction(fn () => $this->split($department, $liveCompanyIds, $userCompanies));
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('departments', 'company_id')) {
            Schema::table('departments', function (Blueprint $table) {
                $table->dropForeign(['company_id']);
            });
            Schema::table('departments', function (Blueprint $table) {
                $table->dropIndex(['company_id', 'active']);
                $table->dropColumn('company_id');
            });
        }
        // The copies stay: each record keeps the department it was moved to.
    }

    /**
     * @param  list<int>  $liveCompanyIds
     * @param  array<int, list<int>>  $userCompanies  user id => company ids
     */
    private function split(object $department, array $liveCompanyIds, array $userCompanies): void
    {
        $id = (int) $department->id;

        $orderCompanies = DB::table('work_orders')
            ->join('sites', 'sites.id', '=', 'work_orders.site_id')
            ->where('work_orders.department_id', $id)
            ->distinct()
            ->pluck('sites.company_id')
            ->map(fn ($companyId) => (int) $companyId)
            ->all();

        $userIds = $this->usersOf($id);

        $usedBy = $orderCompanies;
        foreach ($userIds as $userId) {
            array_push($usedBy, ...($userCompanies[$userId] ?? []));
        }

        $targets = $department->deleted_at === null ? array_merge($liveCompanyIds, $usedBy) : $usedBy;
        $targets = array_values(array_unique(array_filter($targets)));
        sort($targets);

        if ($targets === []) {
            return;
        }

        // The first company keeps the existing row; the others get copies.
        $copies = [$targets[0] => $id];
        DB::table('departments')->where('id', $id)->update(['company_id' => $targets[0]]);

        $now = Carbon::now();
        foreach (array_slice($targets, 1) as $companyId) {
            $copies[$companyId] = (int) DB::table('departments')->insertGetId([
                'company_id' => $companyId,
                'name' => $department->name,
                'description' => $department->description,
                'active' => $department->active,
                'created_at' => $department->created_at ?? $now,
                'updated_at' => $now,
                'deleted_at' => $department->deleted_at,
            ]);
        }

        if (count($copies) === 1) {
            return;
        }

        foreach ($copies as $companyId => $copyId) {
            if ($copyId === $id) {
                continue;
            }

            DB::table('work_orders')
                ->where('department_id', $id)
                ->whereIn('site_id', DB::table('sites')->where('company_id', $companyId)->select('id'))
                ->update(['department_id' => $copyId]);
        }

        foreach ($userIds as $userId) {
            $this->moveUser($userId, $id, $copies, $userCompanies[$userId] ?? [], $now);
        }
    }

    /**
     * @param  array<int, int>  $copies  company id => department id
     * @param  list<int>  $companies  the user's companies, main company first
     */
    private function moveUser(int $userId, int $departmentId, array $copies, array $companies, Carbon $now): void
    {
        $mine = array_values(array_filter(array_map(fn ($companyId) => $copies[$companyId] ?? null, $companies)));
        if ($mine === []) {
            // A user with no company (a super admin, say) keeps the existing row.
            return;
        }

        $hadLink = DB::table('department_user')
            ->where('user_id', $userId)
            ->where('department_id', $departmentId)
            ->exists();

        if ($hadLink) {
            DB::table('department_user')
                ->where('user_id', $userId)
                ->where('department_id', $departmentId)
                ->delete();

            $existing = DB::table('department_user')->where('user_id', $userId)->pluck('department_id')
                ->map(fn ($id) => (int) $id)->all();

            $rows = [];
            foreach (array_unique($mine) as $copyId) {
                if (! in_array($copyId, $existing, true)) {
                    $rows[] = ['user_id' => $userId, 'department_id' => $copyId, 'created_at' => $now, 'updated_at' => $now];
                }
            }
            if ($rows !== []) {
                DB::table('department_user')->insert($rows);
            }
        }

        DB::table('users')
            ->where('id', $userId)
            ->where('department_id', $departmentId)
            ->update(['department_id' => $mine[0]]);
    }

    /**
     * @return list<int>
     */
    private function usersOf(int $departmentId): array
    {
        return DB::table('department_user')->where('department_id', $departmentId)->pluck('user_id')
            ->merge(DB::table('users')->where('department_id', $departmentId)->pluck('id'))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Each user's companies: the company on their account first, then the companies of their
     * current and assigned sites.
     *
     * @return array<int, list<int>>
     */
    private function userCompanies(): array
    {
        $companies = [];

        foreach (DB::table('users')->whereNotNull('company_id')->get(['id', 'company_id']) as $user) {
            $companies[(int) $user->id][] = (int) $user->company_id;
        }

        $current = DB::table('users')
            ->join('sites', 'sites.id', '=', 'users.current_site_id')
            ->get(['users.id', 'sites.company_id']);

        $assigned = DB::table('site_memberships')
            ->join('sites', 'sites.id', '=', 'site_memberships.site_id')
            ->get(['site_memberships.user_id as id', 'sites.company_id']);

        foreach ($current->concat($assigned) as $row) {
            if ($row->company_id !== null) {
                $companies[(int) $row->id][] = (int) $row->company_id;
            }
        }

        return array_map(fn (array $ids) => array_values(array_unique($ids)), $companies);
    }
};
