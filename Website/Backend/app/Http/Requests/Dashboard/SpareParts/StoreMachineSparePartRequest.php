<?php

namespace App\Http\Requests\Dashboard\SpareParts;

use Illuminate\Foundation\Http\FormRequest;

/** The form under the machine: add a part to the machine's list (spare_parts.manage, by route). */
class StoreMachineSparePartRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'part_number' => ['required', 'string', 'max:100'],
            'asset_id' => ['nullable', 'integer'],
        ] + SparePartPlaceRules::fields();
    }
}
