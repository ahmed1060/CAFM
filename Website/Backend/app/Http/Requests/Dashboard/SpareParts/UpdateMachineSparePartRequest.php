<?php

namespace App\Http\Requests\Dashboard\SpareParts;

use Illuminate\Foundation\Http\FormRequest;

/** Change a part on the machine's list. The maker and part number stay: they name the part. */
class UpdateMachineSparePartRequest extends FormRequest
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
        return array_diff_key(SparePartPlaceRules::fields(), ['maker' => true]);
    }
}
