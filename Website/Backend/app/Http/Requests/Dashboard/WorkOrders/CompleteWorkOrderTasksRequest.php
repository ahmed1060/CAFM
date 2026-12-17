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
            // P1-33 (INT-14): must be a task already on the work order; checked in the controller.
            'tasks.*.maintenance_task_id' => ['required', 'integer', 'distinct'],
            'tasks.*.completed' => ['required', 'boolean'],
            'tasks.*.notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
