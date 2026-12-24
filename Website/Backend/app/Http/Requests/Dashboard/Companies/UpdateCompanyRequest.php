<?php

namespace App\Http\Requests\Dashboard\Companies;

use App\Support\ActiveExists;
use Illuminate\Foundation\Http\FormRequest;

class UpdateCompanyRequest extends FormRequest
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
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'admin_id' => ['nullable', 'integer', ActiveExists::live('users')],
            'two_factor_required' => ['sometimes', 'boolean'],
            'lock_late_ppm_assignment' => ['sometimes', 'boolean'],
            'type' => ['sometimes', 'required', 'integer', 'in:' . implode(',', \App\Enums\CompanyTypeEnum::all())],
            'industry' => ['nullable', 'integer', 'in:' . implode(',', \App\Enums\CompanyIndustryEnum::all())],
            'headquarters' => ['nullable', 'string'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'procurement_email' => ['nullable', 'email', 'max:255'],
            'backoffice_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:255'],
            'enable_multi_site_management' => ['nullable', 'boolean'],
            'require_sla_configuration' => ['nullable', 'boolean'],
            'enable_procurement_integration' => ['nullable', 'boolean'],
            'notification_settings' => ['nullable', 'array'],
            'notification_settings.email' => ['nullable', 'boolean'],
            'notification_settings.push' => ['nullable', 'boolean'],
            'notification_settings.sla_breach_alerts' => ['nullable', 'boolean'],
            'notification_settings.daily_summary' => ['nullable', 'boolean'],
            'notification_settings.weekly_report' => ['nullable', 'boolean'],
            'max_sites' => ['nullable', 'integer', 'min:0'],
            'max_assets' => ['nullable', 'integer', 'min:0'],
            'max_users' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
