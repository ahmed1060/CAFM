<?php

namespace App\Http\Requests\Dashboard\Sites;

use App\Enums\ContractTypeEnum;
use App\Enums\SiteDomainEnum;
use App\Enums\SiteStatusEnum;
use App\Enums\SiteTypeEnum;
use App\Enums\WorkingHoursTypeEnum;
use App\Support\ActiveExists;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Site create payload. {@see \App\Models\Site::$site_manager_id} may be set on create (optional, nullable).
 */
class StoreSiteRequest extends FormRequest
{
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
        return [
            // Company
            'company_id' => ['required', 'integer', ActiveExists::live('companies')],

            // Basic Information
            'name' => ['required', 'array'],
            'name.en' => ['required', 'string', 'max:255'],
            'name.ar' => ['required', 'string', 'max:255'],
            'client_name' => ['nullable', 'array'],
            'client_name.en' => ['nullable', 'string', 'max:255'],
            'client_name.ar' => ['nullable', 'string', 'max:255'],
            'site_type' => ['nullable', 'integer', 'in:' . implode(',', SiteTypeEnum::all())],
            // Owner decision (Dec 22): chosen when the site is created; none given means Facility.
            'site_domain' => ['nullable', 'integer', 'in:' . implode(',', SiteDomainEnum::all())],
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

            // Site manager (optional; omit or null to leave unassigned)
            'site_manager_id' => ['nullable', 'integer', ActiveExists::siteManager($this->integer('company_id'))],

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
