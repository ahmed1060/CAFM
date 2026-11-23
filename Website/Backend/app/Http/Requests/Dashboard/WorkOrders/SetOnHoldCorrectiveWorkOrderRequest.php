<?php

namespace App\Http\Requests\Dashboard\WorkOrders;

use Illuminate\Foundation\Http\FormRequest;

class SetOnHoldCorrectiveWorkOrderRequest extends FormRequest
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
            'reason' => ['required', 'string'],
            // API field name is `remarks`, but it is stored in DB as `on_hold_comments`.
            'remarks' => ['required', 'string'],
        ];
    }
}
