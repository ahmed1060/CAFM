<?php

namespace App\Http\Requests\Dashboard\MaintenanceTasks;

use Illuminate\Foundation\Http\FormRequest;

class UpdateMaintenanceTaskRequest extends FormRequest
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
            'checklist_id' => ['sometimes', 'required', 'integer', 'exists:ppm_checklists,id'],
            'task_group_id' => ['sometimes', 'nullable', 'integer', 'exists:checklist_task_groups,id'],
            'name' => ['sometimes', 'required', 'array'],
            'name.en' => ['required_with:name', 'string', 'max:255'],
            'name.ar' => ['required_with:name', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'required' => ['sometimes', 'boolean'],
            'order' => ['sometimes', 'integer', 'min:0'],
        ];
    }
}
