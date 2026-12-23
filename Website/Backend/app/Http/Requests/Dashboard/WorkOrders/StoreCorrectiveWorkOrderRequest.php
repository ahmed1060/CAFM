<?php

namespace App\Http\Requests\Dashboard\WorkOrders;

use App\Enums\MaintenanceCategoryEnum;
use App\Enums\ServiceTypeEnum;
use App\Enums\UserRoleEnum;
use App\Enums\WorkOrderPriorityEnum;
use App\Http\Requests\Concerns\MapsLegacyServiceType;
use App\Support\ActiveExists;
use App\Support\LocationHierarchy;
use App\Traits\HandlesSiteScoping;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreCorrectiveWorkOrderRequest extends FormRequest
{
    use HandlesSiteScoping;
    use MapsLegacyServiceType;

    protected function prepareForValidation(): void
    {
        $user = $this->user();
        $requested = $this->input('site_id');

        if ($user->isSuperAdmin() && $requested === null) {
            return;
        }

        if ($user->isSuperAdminOrCompanyAdmin() && $requested !== null && filter_var($requested, FILTER_VALIDATE_INT) === false) {
            return;
        }

        $siteId = $this->resolveAuthorizedSiteId(
            $user->isSuperAdminOrCompanyAdmin() && $requested !== null ? (int) $requested : null
        );

        $this->merge(['site_id' => $siteId]);

        // P1-31 (D1): old app versions send service_type / maintenance_category.
        $this->mapLegacyServiceType($siteId !== null ? (int) $siteId : null);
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
        $user = $this->user();
        $siteId = $this->integer('site_id') ?: null;
        $departmentId = $this->integer('department_id') ?: null;

        $rules = [
            'site_id' => [
                Rule::requiredIf(fn () => $user->isSuperAdmin()),
                'nullable',
                'integer',
                ActiveExists::site(),
            ],
            // P1-19 (owner decision 2026-12-15): a client user must choose the department.
            'department_id' => [
                Rule::requiredIf(fn () => $user->hasRole(UserRoleEnum::CLIENT_USER)),
                'nullable',
                'integer',
                // P1-30 (D2) + P1-31 (D1): a department of the site's company that the site offers.
                ActiveExists::departmentAtSite($siteId),
            ],
            // P1-31 (D1): the category, from the chosen department's own list.
            'department_category_id' => ['nullable', 'integer', ActiveExists::departmentCategory($departmentId)],
            'building_id' => ['nullable', 'integer', ActiveExists::live('buildings')],
            'floor_id' => ['nullable', 'integer', ActiveExists::live('floors')],
            'unit_id' => ['nullable', 'integer', ActiveExists::live('units')],
            'sub_location' => ['nullable', 'string', 'max:255'],
            // P1-31 (D1): kept only for app versions already installed; mapped to department_id above.
            'service_type' => ['sometimes', 'nullable', 'integer', Rule::in(ServiceTypeEnum::all())],
            // P1-29 (WO-04e): only real priorities, same rule as update.
            'priority' => ['required', 'integer', Rule::in(WorkOrderPriorityEnum::all())],
            'description' => ['required', 'string'],
            'asset_id' => ['nullable', 'integer', ActiveExists::requestAsset($siteId)],
            // Owner decision #11 (Dec 22): asked only on a Both site with no asset (SiteDomainGuard).
            'request_domain' => ['nullable', 'integer', 'in:'.implode(',', \App\Enums\AssetDomainEnum::all())],
            'external_request_id' => ['nullable', 'string', 'max:255'],
            'external_source' => ['nullable', 'string', 'max:255'],
            'photos' => ['nullable', 'array'],
            'photos.*' => ['string'], // URLs or identifiers from media upload
        ];

        $rules['maintenance_category'] = ['sometimes', 'nullable', 'integer', Rule::in(MaintenanceCategoryEnum::all())];

        return $rules;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            LocationHierarchy::validateWorkOrderLocation($validator, $this->all());

            if (! $validator->errors()->has('department_id') && $this->needsCategory($this->integer('department_id') ?: null)) {
                $validator->errors()->add('department_category_id', 'Choose a category.');
            }
            if ($this->legacyMaintenanceCategoryMissing()) {
                $validator->errors()->add('maintenance_category', 'Choose a category.');
            }
        });
    }
}
