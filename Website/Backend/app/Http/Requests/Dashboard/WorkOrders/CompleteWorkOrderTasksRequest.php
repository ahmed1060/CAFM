<?php

namespace App\Http\Requests\Dashboard\WorkOrders;

use Illuminate\Foundation\Http\FormRequest;

class CompleteWorkOrderTasksRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'tasks' => ['required', 'array', 'min:1'],
            'tasks.*.maintenance_task_id' => ['required', 'integer', 'exists:maintenance_tasks,id'],
            'tasks.*.completed' => ['required', 'boolean'],
            'tasks.*.notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
