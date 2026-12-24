<?php

namespace App\Http\Requests\Dashboard\OpenPpms;

use App\Enums\PpmHoldReasonEnum;
use Illuminate\Foundation\Http\FormRequest;

/** A supervisor approves or rejects a PPM hold, or more time on it (CC-23). */
class DecidePpmHoldRequest extends FormRequest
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
            'approve' => ['required', 'boolean'],
            'note' => ['required_if:approve,false,0', 'nullable', 'string', 'max:1000'],
            'expected_until' => [
                'nullable',
                'date',
                'after:now',
                'before_or_equal:'.now()->addDays(PpmHoldReasonEnum::MAX_DAYS)->toDateTimeString(),
            ],
        ];
    }
}
