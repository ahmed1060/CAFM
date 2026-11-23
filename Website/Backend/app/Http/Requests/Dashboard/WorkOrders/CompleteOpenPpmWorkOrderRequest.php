<?php

namespace App\Http\Requests\Dashboard\WorkOrders;

use App\Models\WorkOrder;
use App\Models\WorkOrderMedia;
use Illuminate\Foundation\Http\FormRequest;

class CompleteOpenPpmWorkOrderRequest extends FormRequest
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
            'notes' => ['nullable', 'string', 'max:65535'],
            'photos' => ['nullable', 'array'],
            'photos.*' => ['string'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $id = $this->route('id');
            if ($id === null) {
                return;
            }

            $workOrder = WorkOrder::query()->find($id);
            if (! $workOrder) {
                return;
            }

            $tasks = $workOrder->maintenanceTasks()->get();
            if ($tasks->isNotEmpty()) {
                foreach ($tasks as $task) {
                    if (! $task->pivot->completed) {
                        $validator->errors()->add(
                            'tasks',
                            'All checklist tasks must be completed before completing the work order.'
                        );

                        break;
                    }
                }
            }

            $incomingPhotos = $this->input('photos', []);
            $hasIncomingPhotos = is_array($incomingPhotos) && count(array_filter($incomingPhotos, fn ($p) => $p !== null && $p !== '')) > 0;

            if ($hasIncomingPhotos) {
                return;
            }

            $mediaQuery = WorkOrderMedia::query()->where('work_order_id', $workOrder->id);
            if ($workOrder->started_at) {
                $mediaQuery->where('created_at', '>=', $workOrder->started_at);
            }

            if ($mediaQuery->count() < 1) {
                $validator->errors()->add(
                    'photos',
                    $workOrder->started_at
                        ? 'At least one image is required (upload in photos or add work order media after start).'
                        : 'At least one image is required before completing the work order.'
                );
            }
        });
    }
}
