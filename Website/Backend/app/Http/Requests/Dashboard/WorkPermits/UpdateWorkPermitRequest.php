<?php

namespace App\Http\Requests\Dashboard\WorkPermits;

use App\Enums\SafetyCategoryEnum;
use App\Enums\WorkPermitWorkTypeEnum;
use App\Support\ActiveExists;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateWorkPermitRequest extends FormRequest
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
        $workPermitId = $this->route('work_permit') ?? $this->route('id');

        return [
            'site_id' => ['sometimes', 'required', 'integer', ActiveExists::live('sites')],
            'asset_category_id' => ['sometimes', 'required', 'integer', ActiveExists::live('asset_categories')],
            'checklist_number' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('work_permits', 'checklist_number')->ignore($workPermitId),
            ],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'category' => ['sometimes', 'required', 'integer', Rule::in(SafetyCategoryEnum::all())],
            'work_type' => ['sometimes', 'nullable', 'integer', Rule::in(WorkPermitWorkTypeEnum::all())],
            'mandatory' => ['sometimes', 'boolean'],
            'last_updated' => ['nullable', 'date'],
            'tasks' => ['sometimes', 'array'],
            'tasks.*.id' => ['sometimes', 'integer', ActiveExists::live('work_permit_tasks')],
            'tasks.*.work_type' => ['sometimes', 'nullable', 'integer', Rule::in(WorkPermitWorkTypeEnum::all())],
            'tasks.*.name' => ['sometimes', 'required', 'array'],
            'tasks.*.name.en' => ['required_with:tasks.*.name', 'string', 'max:255'],
            'tasks.*.name.ar' => ['required_with:tasks.*.name', 'string', 'max:255'],
            'tasks.*.description' => ['sometimes', 'nullable', 'string'],
            'tasks.*.required' => ['sometimes', 'boolean'],
            'tasks.*.order' => ['sometimes', 'integer', 'min:0'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $workPermitId = $this->route('work_permit') ?? $this->route('id');
            $tasks = $this->input('tasks');
            if (! is_array($tasks) || $workPermitId === null) {
                return;
            }

            $ids = [];
            foreach ($tasks as $t) {
                if (is_array($t) && isset($t['id'])) {
                    $ids[] = (int) $t['id'];
                }
            }
            if ($ids === []) {
                return;
            }

            $count = \App\Models\WorkPermitTask::query()
                ->where('work_permit_id', (int) $workPermitId)
                ->whereIn('id', $ids)
                ->count();

            if ($count !== count(array_unique($ids))) {
                $validator->errors()->add('tasks', 'One or more tasks do not belong to this work permit.');
            }
        });
    }
}
