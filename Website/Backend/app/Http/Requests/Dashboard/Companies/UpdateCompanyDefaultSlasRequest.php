<?php

namespace App\Http\Requests\Dashboard\Companies;

use App\Enums\WorkOrderPriorityEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * P1-29: replace a company's default SLAs. One entry per priority; a priority left out has no default.
 */
class UpdateCompanyDefaultSlasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'slas' => ['present', 'array', 'max:'.count(WorkOrderPriorityEnum::all())],
            'slas.*.priority' => ['required', 'integer', Rule::in(WorkOrderPriorityEnum::all()), 'distinct'],
            'slas.*.response_time_during_minutes' => ['required', 'integer', 'min:1'],
            'slas.*.resolution_time_during_minutes' => ['required', 'integer', 'min:1'],
            'slas.*.response_time_after_minutes' => ['required', 'integer', 'min:1'],
            'slas.*.resolution_time_after_minutes' => ['required', 'integer', 'min:1'],
        ];
    }
}
