<?php

namespace App\Http\Requests\Dashboard\Incidents;

use App\Enums\ContributingFactorEnum;
use App\Enums\IncidentClassificationEnum;
use App\Enums\IncidentSeverityEnum;
use App\Enums\IncidentTypeEnum;
use App\Support\ActiveExists;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreIncidentRequest extends FormRequest
{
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
        return [
            'incident_number' => ['nullable', 'string', 'max:255', 'unique:incidents,incident_number'],
            'site_id' => ['nullable', 'integer', ActiveExists::live('sites')],
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', Rule::in(IncidentTypeEnum::all())],
            // The type carries it; only "Other" needs one (CLS-05).
            'classification' => [
                Rule::requiredIf(IncidentTypeEnum::classificationOf($this->input('type')) === null),
                'nullable',
                'integer',
                Rule::in(IncidentClassificationEnum::all()),
            ],
            // CLS-05: optional; App\Services\IncidentLinks checks them against the site.
            'asset_id' => ['nullable', 'integer'],
            'building_id' => ['nullable', 'integer'],
            'floor_id' => ['nullable', 'integer'],
            'severity' => ['required', 'integer', Rule::in(IncidentSeverityEnum::all())],
            // Status is not collected on create; IncidentService defaults to Reported.
            'description' => ['nullable', 'string'],
            'specific_location' => ['nullable', 'string', 'max:500'],
            'injured_affected_persons' => ['nullable', 'array'],
            'injured_affected_persons.*' => ['string', 'max:255'],
            'witnesses' => ['nullable', 'array'],
            'witnesses.*' => ['string', 'max:255'],
            'immediate_actions_taken' => ['nullable', 'string'],
            'contributing_factors' => ['nullable', 'array'],
            'contributing_factors.*' => ['string', Rule::in(ContributingFactorEnum::all())],
            'additional_comments' => ['nullable', 'string'],
            'violation' => ['nullable', 'boolean'],
            'escalation_required' => ['nullable', 'boolean'],
            'occurred_at' => ['nullable', 'date'],
            'media' => ['nullable', 'array'],
            'media.*' => ['string', 'max:2048'],
        ];
    }
}
