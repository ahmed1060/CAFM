<?php

namespace App\Http\Requests\Dashboard\OpenPpms;

use App\Enums\PpmHoldReasonEnum;
use Illuminate\Foundation\Http\FormRequest;

/** The technician asks for a later expected end on a PPM hold (CC-23). */
class ExtendPpmHoldRequest extends FormRequest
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
            'expected_until' => [
                'required',
                'date',
                'after:now',
                'before_or_equal:'.now()->addDays(PpmHoldReasonEnum::MAX_DAYS)->toDateTimeString(),
            ],
            'note' => ['required', 'string', 'max:1000'],
        ];
    }
}
