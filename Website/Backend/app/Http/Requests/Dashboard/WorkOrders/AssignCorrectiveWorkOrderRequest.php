<?php

namespace App\Http\Requests\Dashboard\WorkOrders;

use App\Models\WorkOrder;
use App\Rules\AssignableTechnicianRule;
use App\Traits\AuthorizesSiteAccess;
use Illuminate\Foundation\Http\FormRequest;

class AssignCorrectiveWorkOrderRequest extends FormRequest
{
    use AuthorizesSiteAccess;

    private ?WorkOrder $workOrder = null;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $this->workOrder = WorkOrder::query()->find($this->route('id'));
        $rules = ['required', 'integer'];
        if ($this->workOrder !== null) {
            $this->authorizeSiteAccessFor($this->workOrder);
            $rules[] = new AssignableTechnicianRule($this->workOrder);
        }

        return ['assigned_to' => $rules];
    }
}
