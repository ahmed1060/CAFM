<?php

namespace App\Http\Requests\Dashboard\WorkOrders;

use App\Enums\PpmHoldReasonEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Hold on an open PPM (CC-23). New callers send reason_code and expected_until; `reason` stays
 * for the older app builds, whose free text is kept as an "other" hold that needs approval.
 */
class SetOnHoldOpenPpmWorkOrderRequest extends FormRequest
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
            'reason_code' => ['nullable', 'string', Rule::in(PpmHoldReasonEnum::all())],
            'expected_until' => [
                'required_with:reason_code',
                'nullable',
                'date',
                'after:now',
                'before_or_equal:'.now()->addDays(PpmHoldReasonEnum::MAX_DAYS)->toDateTimeString(),
            ],
            'reason' => ['required_without:reason_code', 'nullable', 'string', 'max:255'],
            // API field name is `remarks`, but it is stored in DB as `on_hold_comments`.
            'remarks' => ['required', 'string'],
        ];
    }

    /** The text kept in work_orders.on_hold_reason. */
    public function reasonText(): string
    {
        $reason = trim((string) $this->input('reason', ''));
        if ($reason !== '') {
            return $reason;
        }

        return PpmHoldReasonEnum::label((string) $this->input('reason_code'))['en'];
    }
}
