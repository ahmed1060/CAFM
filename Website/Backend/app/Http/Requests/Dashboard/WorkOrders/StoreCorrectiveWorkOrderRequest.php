<?php

namespace App\Http\Requests\Dashboard\WorkOrders;

use App\Enums\MaintenanceCategoryEnum;
use App\Enums\ServiceTypeEnum;
use App\Enums\UserRoleEnum;
use App\Enums\WorkOrderPriorityEnum;
use App\Models\Site;
use App\Support\ActiveExists;
use App\Support\LocationHierarchy;
use App\Traits\HandlesSiteScoping;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreCorrectiveWorkOrderRequest extends FormRequest
{
    use HandlesSiteScoping;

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
        // P1-30 (D2): the department must belong to the site's company.
        $companyId = $siteId !== null ? Site::withoutGlobalScopes()->whereKey($siteId)->value('company_id') : null;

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
                ActiveExists::department($companyId !== null ? [(int) $companyId] : []),
            ],
            'building_id' => ['nullable', 'integer', 'exists:buildings,id'],
            'floor_id' => ['nullable', 'integer', 'exists:floors,id'],
            'unit_id' => ['nullable', 'integer', 'exists:units,id'],
            'sub_location' => ['nullable', 'string', 'max:255'],
            'service_type' => ['required', 'integer', Rule::in(ServiceTypeEnum::all())],
            // P1-29 (WO-04e): only real priorities, same rule as update.
            'priority' => ['required', 'integer', Rule::in(WorkOrderPriorityEnum::all())],
            'description' => ['required', 'string'],
            'asset_id' => ['nullable', 'integer', ActiveExists::asset($siteId)],
            'external_request_id' => ['nullable', 'string', 'max:255'],
            'external_source' => ['nullable', 'string', 'max:255'],
            'photos' => ['nullable', 'array'],
            'photos.*' => ['string'], // URLs or identifiers from media upload
        ];

        $rules['maintenance_category'] = [
            Rule::requiredIf(fn () => $this->input('service_type') == ServiceTypeEnum::MAINTENANCE),
            'nullable',
            'integer',
            Rule::in(MaintenanceCategoryEnum::all()),
        ];

        return $rules;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            LocationHierarchy::validateWorkOrderLocation($validator, $this->all());
        });
    }
}
