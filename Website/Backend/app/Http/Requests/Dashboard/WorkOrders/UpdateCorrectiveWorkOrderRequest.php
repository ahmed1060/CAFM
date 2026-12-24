<?php

namespace App\Http\Requests\Dashboard\WorkOrders;

use App\Enums\MaintenanceCategoryEnum;
use App\Enums\PermissionEnum;
use App\Enums\ServiceTypeEnum;
use App\Enums\WorkOrderPriorityEnum;
use App\Enums\WorkOrderStatusEnum;
use App\Http\Requests\Concerns\MapsLegacyServiceType;
use App\Models\Department;
use App\Models\Site;
use App\Models\WorkOrder;
use App\Support\ActiveExists;
use App\Support\CorrectiveWorkOrderDepartmentScope;
use App\Support\LocationHierarchy;
use App\Traits\HandlesSiteScoping;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateCorrectiveWorkOrderRequest extends FormRequest
{
    use HandlesSiteScoping;
    use MapsLegacyServiceType;

    /**
     * P1-31 (D1): old app versions send service_type / maintenance_category.
     */
    protected function prepareForValidation(): void
    {
        $order = WorkOrder::query()->find($this->route('corrective_work_order'));
        if ($order === null) {
            return;
        }

        $siteId = (int) $order->site_id;
        if ($this->user()->isSuperAdminOrCompanyAdmin() && filter_var($this->input('site_id'), FILTER_VALIDATE_INT) !== false) {
            $siteId = (int) $this->input('site_id');
        }

        if ($this->has('service_type') || $this->has('maintenance_category')) {
            $this->mapLegacyServiceType($siteId, $order->department_id !== null ? (int) $order->department_id : null);
        }
    }

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $order = WorkOrder::query()->find($this->route('corrective_work_order'));
        $siteId = $order?->site_id;

        if ($order !== null) {
            $this->authorizeSiteAccessFor($order);
            abort_unless(
                CorrectiveWorkOrderDepartmentScope::canAccess($this->user(), $order),
                403,
                'You do not have access to this corrective work order.',
            );
            if ($this->user()->isSuperAdminOrCompanyAdmin() && $this->integer('site_id') > 0) {
                $siteId = $this->resolveAuthorizedSiteId($this->integer('site_id'));
            }
        }

        $rules = [
            'site_id' => ['sometimes', 'integer', ActiveExists::site()],
            // P1-29 (WO-02): a corrective always has a department, so it can be changed but not cleared.
            // P1-30 (D2) + P1-31 (D1): only to a department of the request's company that the site offers.
            'department_id' => ['sometimes', 'required', 'integer', ActiveExists::departmentAtSite($siteId)],
            // P1-31 (D1): a category of the request's (new or current) department.
            'department_category_id' => ['nullable', 'integer', ActiveExists::departmentCategory(
                $this->filled('department_id') ? $this->integer('department_id') : ($order?->department_id !== null ? (int) $order->department_id : null)
            )],
            'building_id' => ['sometimes', 'integer', ActiveExists::live('buildings')],
            'floor_id' => ['nullable', 'integer', ActiveExists::live('floors')],
            'unit_id' => ['nullable', 'integer', ActiveExists::live('units')],
            'sub_location' => ['nullable', 'string', 'max:255'],
            // P1-31 (D1): kept only for app versions already installed; mapped to department_id.
            'service_type' => ['sometimes', 'nullable', 'integer', Rule::in(ServiceTypeEnum::all())],
            'priority' => ['sometimes', 'integer', Rule::in(WorkOrderPriorityEnum::all())],
            'description' => ['sometimes', 'string'],
            'asset_id' => ['nullable', 'integer', ActiveExists::requestAsset($siteId)],
            // Owner decision #11 (Dec 22): asked only on a Both site with no asset (SiteDomainGuard).
            'request_domain' => ['nullable', 'integer', 'in:'.implode(',', \App\Enums\AssetDomainEnum::all())],
        ];

        $rules['maintenance_category'] = ['sometimes', 'nullable', 'integer', Rule::in(MaintenanceCategoryEnum::all())];

        return $rules;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $data = $this->all();
            if (! $this->user()->isSuperAdminOrCompanyAdmin() || ! isset($data['site_id'])) {
                $data['site_id'] = WorkOrder::query()->whereKey($this->route('corrective_work_order'))->value('site_id');
            }

            LocationHierarchy::validateWorkOrderLocation($validator, $data);

            $this->validateDepartmentAndPriority($validator);
        });
    }

    /**
     * @return list<int>
     */
    private function siteCompanyIds(?int $siteId): array
    {
        if ($siteId === null) {
            return [];
        }

        $companyId = Site::withoutGlobalScopes()->whereKey($siteId)->value('company_id');

        return $companyId !== null ? [(int) $companyId] : [];
    }

    /**
     * P1-29 (WO-04b, FRM-26): a department-scoped user (company admin, supervisor) may only move
     * a request into one of their own departments, and only users who hold
     * corrective_requests.change_priority may change the priority.
     * CC-25: while the request is still waiting for a technician it may go to any department
     * the site offers, so a request raised to the wrong department reaches the right one.
     */
    private function validateDepartmentAndPriority(Validator $validator): void
    {
        $order = WorkOrder::query()->find($this->route('corrective_work_order'));
        if ($order === null) {
            return;
        }
        $user = $this->user();

        if ($this->filled('department_id') && (int) $this->input('department_id') !== (int) $order->department_id
            && (int) $order->status !== WorkOrderStatusEnum::SUBMITTED
            && CorrectiveWorkOrderDepartmentScope::mustScopeByDepartment($user)
            && ! in_array((int) $this->input('department_id'), $user->getAssignedDepartmentIds(), true)) {
            $validator->errors()->add('department_id', 'You can only move a request to one of your own departments.');
        }

        // P1-30 (D2): moving a request to another company's site needs a department of that company.
        // P1-31 (D1): and one that the new site offers.
        if (! $this->filled('department_id') && $order->department_id !== null) {
            $data = $this->all();
            $siteId = ($user->isSuperAdminOrCompanyAdmin() && isset($data['site_id'])) ? (int) $data['site_id'] : (int) $order->site_id;
            $companyIds = $this->siteCompanyIds($siteId);
            $departmentCompany = Department::withTrashed()->whereKey($order->department_id)->value('company_id');
            if ($companyIds !== [] && $departmentCompany !== null && ! in_array((int) $departmentCompany, $companyIds, true)) {
                $validator->errors()->add('department_id', 'Choose a department of the new site\'s company.');
            } elseif ($siteId !== (int) $order->site_id && ! DB::table('department_site')
                ->where('site_id', $siteId)->where('department_id', $order->department_id)->exists()) {
                $validator->errors()->add('department_id', 'The new site does not offer this department. Choose another one.');
            }
        }

        // P1-31 (D1): moving to a department with categories needs one of them.
        if ($this->filled('department_id') && (int) $this->input('department_id') !== (int) $order->department_id
            && ! $validator->errors()->has('department_id') && $this->needsCategory($this->integer('department_id'))) {
            $validator->errors()->add('department_category_id', 'Choose a category.');
        }
        if ($this->legacyMaintenanceCategoryMissing()) {
            $validator->errors()->add('maintenance_category', 'Choose a category.');
        }

        if ($this->filled('priority') && (int) $this->input('priority') !== (int) $order->priority
            && ! $user->can(PermissionEnum::CORRECTIVE_CHANGE_PRIORITY)) {
            $validator->errors()->add('priority', 'You do not have permission to change the priority.');
        }
    }
}
