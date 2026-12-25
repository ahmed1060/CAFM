<?php

namespace App\Http\Requests\Mobile\Incidents;

use App\Enums\IncidentClassificationEnum;
use App\Enums\IncidentSeverityEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMobileIncidentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Mobile create incident (based on the screen):
     * - incident_type (one of IncidentTypeEnum; older builds send a classification's label or number)
     * - classification (optional; used only when the type is "Other")
     * - asset_id (optional; an Industrial machine at the user's site)
     * - severity (enum int)
     * - location (optional free text; maps to specific_location)
     * - description (what happened) (required)
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'incident_type' => ['required', 'string', 'max:100'],
            'classification' => ['nullable', 'integer', Rule::in(IncidentClassificationEnum::all())],
            'asset_id' => ['nullable', 'integer'],
            'severity' => ['required', 'integer', Rule::in(IncidentSeverityEnum::all())],
            'location' => ['nullable', 'string', 'max:500'],
            'description' => ['required', 'string'],
            'occurred_at' => ['nullable', 'date'],
        ];
    }
}
