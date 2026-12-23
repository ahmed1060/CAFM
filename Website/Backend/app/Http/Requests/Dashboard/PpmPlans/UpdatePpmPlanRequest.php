<?php

namespace App\Http\Requests\Dashboard\PpmPlans;

use App\Enums\FrequencyEnum;
use App\Enums\PpmPlanStatusEnum;
use App\Enums\ServiceClassEnum;
use App\Models\PpmPlan;
use App\Rules\FitsPpmCycle;
use App\Support\ActiveExists;
use App\Support\PpmDueWindow;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePpmPlanRequest extends FormRequest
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
        $planId = $this->route('ppm_plan') ?? $this->route('ppm-plans') ?? $this->route('id');

        $savedFrequency = $this->has('frequency') ? null : (int) PpmPlan::query()->whereKey($planId)->value('frequency');

        return [
            'plan_number' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('ppm_plans', 'plan_number')->ignore($planId),
            ],
            'name' => ['sometimes', 'required', 'array'],
            'name.en' => ['required_with:name', 'string', 'max:255'],
            'name.ar' => ['required_with:name', 'string', 'max:255'],
            'frequency' => ['sometimes', 'required', 'integer', Rule::in(FrequencyEnum::all())],
            'status' => ['sometimes', 'required', 'integer', Rule::in(PpmPlanStatusEnum::all())],
            'start_date' => ['nullable', 'date'],
            'next_due' => ['nullable', 'date'],
            'last_completed' => ['nullable', 'date'],
            'estimated_duration' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'assign_due_days' => ['sometimes', 'nullable', 'integer', 'min:1', new FitsPpmCycle($savedFrequency)],
            'description' => ['sometimes', 'nullable', 'array'],
            'description.en' => ['required_with:description', 'string'],
            'description.ar' => ['required_with:description', 'string'],
            // P1-34 (INT-11): a plan always keeps a site.
            'site_id' => ['sometimes', 'required', 'integer', ActiveExists::live('sites')],
            // P1-32 (D3): checked against the plan's site once it is known (App\Support\PpmPlanDepartment).
            'department_id' => ['sometimes', 'required', 'integer'],
            'department_category_id' => ['sometimes', 'nullable', 'integer'],
            'service_class' => ['sometimes', 'nullable', 'integer', Rule::in(ServiceClassEnum::all())],
            'asset_ids' => ['nullable', 'array'],
            'asset_ids.*' => ['integer', ActiveExists::live('assets')],
            'checklist_ids' => ['nullable', 'array'],
            'checklist_ids.*' => ['integer', ActiveExists::live('ppm_checklists')],
        ];
    }

    /** A new frequency sent alone is checked against the days the plan already has. */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if (! $this->has('frequency') || $this->has('assign_due_days') || $validator->errors()->has('frequency')) {
                return;
            }

            $planId = $this->route('ppm_plan') ?? $this->route('ppm-plans') ?? $this->route('id');
            $days = PpmPlan::query()->whereKey($planId)->value('assign_due_days');
            $max = PpmDueWindow::maxDays((int) $this->input('frequency'));

            if ($days !== null && (int) $days > $max) {
                $validator->errors()->add('assign_due_days', __('validation.custom.assign_due_days.cycle', ['max' => $max]));
            }
        });
    }
}
