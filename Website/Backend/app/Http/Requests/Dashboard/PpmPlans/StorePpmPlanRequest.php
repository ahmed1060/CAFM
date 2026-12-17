<?php

namespace App\Http\Requests\Dashboard\PpmPlans;

use App\Enums\FrequencyEnum;
use App\Enums\PpmPlanStatusEnum;
use App\Enums\ServiceClassEnum;
use App\Support\ActiveExists;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePpmPlanRequest extends FormRequest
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
            'plan_number' => ['nullable', 'string', 'max:255', 'unique:ppm_plans,plan_number'],
            'name' => ['required', 'array'],
            'name.en' => ['required', 'string', 'max:255'],
            'name.ar' => ['required', 'string', 'max:255'],
            'frequency' => ['required', 'integer', Rule::in(FrequencyEnum::all())],
            'status' => ['required', 'integer', Rule::in(PpmPlanStatusEnum::all())],
            'start_date' => ['nullable', 'date'],
            'next_due' => ['nullable', 'date'],
            'last_completed' => ['nullable', 'date'],
            'estimated_duration' => ['nullable', 'numeric', 'min:0'],
            'assign_due_days' => ['nullable', 'integer', 'min:0', 'max:3660'],
            'description' => ['nullable', 'array'],
            'description.en' => ['required_with:description', 'string'],
            'description.ar' => ['required_with:description', 'string'],
            'site_id' => ['nullable', 'integer', ActiveExists::live('sites')],
            // P1-32 (D3): the department that does the plan's work. Checked against the plan's
            // site once the site is known (App\Support\PpmPlanDepartment).
            'department_id' => ['required', 'integer'],
            'department_category_id' => ['nullable', 'integer'],
            'service_class' => ['nullable', 'integer', Rule::in(ServiceClassEnum::all())],
            'asset_ids' => ['nullable', 'array'],
            'asset_ids.*' => ['integer', ActiveExists::live('assets')],
            'checklist_ids' => ['nullable', 'array'],
            'checklist_ids.*' => ['integer', ActiveExists::live('ppm_checklists')],
        ];
    }
}
