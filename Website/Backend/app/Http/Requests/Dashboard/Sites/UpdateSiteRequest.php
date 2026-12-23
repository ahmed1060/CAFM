<?php

namespace App\Http\Requests\Dashboard\Sites;

use App\Enums\ContractTypeEnum;
use App\Enums\SiteDomainEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\SiteTypeEnum;
use App\Enums\WorkingHoursTypeEnum;
use App\Models\Site;
use App\Support\ActiveExists;
use App\Traits\AuthorizesSiteAccess;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Site update payload. {@see \App\Models\Site::$site_manager_id} may be set or cleared (optional, nullable).
 */
class UpdateSiteRequest extends FormRequest
{
    use AuthorizesSiteAccess;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $managerRules = ['nullable', 'integer'];
        if ($this->filled('site_manager_id')) {
            $site = Site::query()->find($this->route('site'));
            if ($site !== null) {
                $this->authorizeSiteAccessFor($site);
                $companyId = $this->integer('company_id') ?: $site->company_id;
                $managerRules[] = ActiveExists::siteManager($companyId);
            }
        }

        return [
            // Company
            // P1-34 (INT-19): a site stays in its company. The edit form may send the same company.
            'company_id' => ['sometimes', 'required', 'integer', ActiveExists::live('companies'), function (string $attribute, mixed $value, \Closure $fail): void {
                $currentCompanyId = Site::query()->whereKey($this->route('site'))->value('company_id');
                if ($currentCompanyId !== null && (int) $value !== (int) $currentCompanyId) {
                    $fail('A site stays in its company and can\'t be moved to another company.');
                }
            }],

            // Basic Information
            'name' => ['sometimes', 'required', 'array'],
            'name.en' => ['required_with:name', 'string', 'max:255'],
            'name.ar' => ['required_with:name', 'string', 'max:255'],
            'client_name' => ['nullable', 'array'],
            'client_name.en' => ['nullable', 'string', 'max:255'],
            'client_name.ar' => ['nullable', 'string', 'max:255'],
            'site_type' => ['nullable', 'integer', 'in:' . implode(',', SiteTypeEnum::all())],
            // Owner decision (Dec 22): chosen when the site is created; none given means Facility.
            'site_domain' => ['sometimes', 'integer', 'in:' . implode(',', SiteDomainEnum::all())],
            'status' => ['nullable', 'integer', 'in:' . implode(',', SiteStatusEnum::all())],

            // Location
            'address' => ['nullable', 'array'],
            'address.en' => ['nullable', 'string'],
            'address.ar' => ['nullable', 'string'],
            'city' => ['nullable', 'string', 'max:255'],
            'country' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'qr_scan_radius_meters' => ['nullable', 'integer', 'min:1', 'max:500000'],

            // Site Manager
            'site_manager_id' => $managerRules,

            // SLA Configuration
            'contract_type' => ['nullable', 'integer', 'in:' . implode(',', ContractTypeEnum::all())],
            'working_hours_type' => ['nullable', 'integer', 'in:' . implode(',', WorkingHoursTypeEnum::all())],
            'working_hours_start' => ['nullable', 'date_format:H:i'],
            'working_hours_end' => ['nullable', 'date_format:H:i'],
            'response_time_during_hours' => ['nullable', 'integer', 'min:0'],
            'response_time_after_hours' => ['nullable', 'integer', 'min:0'],
            'resolution_time_during_hours' => ['nullable', 'integer', 'min:0'],
            'resolution_time_after_hours' => ['nullable', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'site_manager_id' => 'Site manager',
        ];
    }
}
