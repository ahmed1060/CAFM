<?php

namespace App\Http\Controllers\Dashboard\Companies;

use App\Enums\PermissionEnum;
use App\Enums\UserRoleEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\Companies\UpdateCompanyDefaultSlasRequest;
use App\Models\Company;
use App\Models\CompanyDefaultSla;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/**
 * P1-29 (WO-05, INT-10): a company's default SLA per priority.
 * Used when a site has no SLA of its own for the request's service type and priority.
 */
class CompanyDefaultSlaController extends Controller
{
    public function __construct()
    {
        // A company setting: company admins hold settings.general (sites.edit is super-admin only).
        $this->middleware('permission:'.PermissionEnum::SETTINGS_VIEW.'|'.PermissionEnum::COMPANIES_VIEW_LIST)->only(['index']);
        $this->middleware('permission:'.PermissionEnum::SETTINGS_GENERAL)->only(['update']);
    }

    public function index(string $company): JsonResponse
    {
        $model = Company::query()->find($company);
        if (! $model) {
            return $this->showMessage('Company not found', 404);
        }

        abort_unless($this->canView(request()->user(), $model), 403, 'You do not have access to this company.');

        return response()->json(['data' => $this->payload($model)]);
    }

    public function update(UpdateCompanyDefaultSlasRequest $request, string $company): JsonResponse
    {
        $model = Company::query()->find($company);
        if (! $model) {
            return $this->showMessage('Company not found', 404);
        }

        abort_unless($this->canEdit($request->user(), $model), 403, 'Only a super admin or this company\'s admin can change its default SLA.');

        $rows = $request->validated()['slas'];

        DB::transaction(function () use ($model, $rows) {
            $priorities = array_map(fn (array $row) => (int) $row['priority'], $rows);

            CompanyDefaultSla::query()
                ->where('company_id', $model->id)
                ->when($priorities !== [], fn ($q) => $q->whereNotIn('priority', $priorities))
                ->delete();

            foreach ($rows as $row) {
                CompanyDefaultSla::query()->updateOrCreate(
                    ['company_id' => $model->id, 'priority' => (int) $row['priority']],
                    [
                        'response_time_during_minutes' => (int) $row['response_time_during_minutes'],
                        'resolution_time_during_minutes' => (int) $row['resolution_time_during_minutes'],
                        'response_time_after_minutes' => (int) $row['response_time_after_minutes'],
                        'resolution_time_after_minutes' => (int) $row['resolution_time_after_minutes'],
                    ]
                );
            }
        });

        return response()->json([
            'message' => 'Default SLA saved',
            'data' => $this->payload($model),
        ]);
    }

    /**
     * @return list<array<string, int>>
     */
    private function payload(Company $company): array
    {
        return CompanyDefaultSla::query()
            ->where('company_id', $company->id)
            ->orderBy('priority')
            ->get()
            ->map(fn (CompanyDefaultSla $sla) => [
                'priority' => $sla->priority,
                'response_time_during_minutes' => $sla->response_time_during_minutes,
                'resolution_time_during_minutes' => $sla->resolution_time_during_minutes,
                'response_time_after_minutes' => $sla->response_time_after_minutes,
                'resolution_time_after_minutes' => $sla->resolution_time_after_minutes,
            ])
            ->values()
            ->all();
    }

    private function canEdit(User $user, Company $company): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->isCompanyAdmin()
            && in_array((int) $company->id, $this->companyIdsOf($user), true);
    }

    private function canView(User $user, Company $company): bool
    {
        if ($this->canEdit($user, $company)) {
            return true;
        }

        return $user->hasRole(UserRoleEnum::SITE_MANAGER)
            && in_array((int) $company->id, $this->companyIdsOf($user), true);
    }

    /**
     * @return list<int>
     */
    private function companyIdsOf(User $user): array
    {
        $ids = array_map('intval', $user->getCompanyIdsFromAssignedSites());
        $context = $user->resolveCompanyIdFromContext();
        if ($context !== null) {
            $ids[] = (int) $context;
        }

        return array_values(array_unique($ids));
    }
}
