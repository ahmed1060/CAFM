<?php

namespace App\Http\Requests\Dashboard\WorkOrders;

use Illuminate\Foundation\Http\FormRequest;

/** A9: only the super admin deletes a request, and says why. */
class DeleteCorrectiveWorkOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isSuperAdmin();
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'max:500']];
    }
}
