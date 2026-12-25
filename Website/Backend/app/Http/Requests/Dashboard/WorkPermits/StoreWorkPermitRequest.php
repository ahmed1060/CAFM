<?php

namespace App\Http\Requests\Dashboard\WorkPermits;

use App\Enums\SafetyCategoryEnum;
use App\Enums\WorkPermitWorkTypeEnum;
use App\Support\ActiveExists;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWorkPermitRequest extends FormRequest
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
            'site_id' => [
                Rule::requiredIf(fn () => $this->user()?->isSuperAdmin()),
                'nullable',
                'integer',
                ActiveExists::live('sites'),
            ],
            'asset_category_id' => ['required', 'integer', ActiveExists::live('asset_categories')],
            'checklist_number' => ['nullable', 'string', 'max:255', 'unique:work_permits,checklist_number'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'category' => ['required', 'integer', Rule::in(SafetyCategoryEnum::all())],
            // CLS-07: optional here, so an older client still saves; the web form asks for it.
            'work_type' => ['nullable', 'integer', Rule::in(WorkPermitWorkTypeEnum::all())],
            'mandatory' => ['sometimes', 'boolean'],
            'last_updated' => ['nullable', 'date'],
            'tasks' => ['sometimes', 'array'],
            'tasks.*.work_type' => ['nullable', 'integer', Rule::in(WorkPermitWorkTypeEnum::all())],
            'tasks.*.name' => ['required_with:tasks', 'array'],
            'tasks.*.name.en' => ['required_with:tasks.*.name', 'string', 'max:255'],
            'tasks.*.name.ar' => ['required_with:tasks.*.name', 'string', 'max:255'],
            'tasks.*.description' => ['nullable', 'string'],
            'tasks.*.required' => ['sometimes', 'boolean'],
            'tasks.*.order' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
