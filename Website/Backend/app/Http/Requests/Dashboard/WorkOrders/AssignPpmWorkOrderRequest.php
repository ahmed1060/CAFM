<?php

namespace App\Http\Requests\Dashboard\WorkOrders;

use App\Enums\WorkOrderTypeEnum;
use App\Models\WorkOrder;
use App\Rules\AssignableTechnicianRule;
use App\Traits\AuthorizesSiteAccess;
use Illuminate\Foundation\Http\FormRequest;

class AssignPpmWorkOrderRequest extends FormRequest
{
    use AuthorizesSiteAccess;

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
        $workOrder = WorkOrder::query()->find($this->route('id'));
        $rules = ['required', 'integer'];
        if ($workOrder?->work_order_type === WorkOrderTypeEnum::PPM) {
            $this->authorizeSiteAccessFor($workOrder);
            $rules[] = new AssignableTechnicianRule($workOrder);
        }

        return ['assigned_to' => $rules];
    }
}
