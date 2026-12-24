<?php

namespace App\Http\Requests\Dashboard\Incidents;

use App\Enums\ContributingFactorEnum;
use App\Enums\IncidentClassificationEnum;
use App\Enums\IncidentSeverityEnum;
use App\Enums\IncidentStatusEnum;
use App\Enums\IncidentTypeEnum;
use App\Models\Incident;
use App\Support\ActiveExists;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateIncidentRequest extends FormRequest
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
        $incidentId = $this->route('incident') ?? $this->route('id');
        // An incident saved with free text before IC-12 may keep it.
        $types = array_merge(IncidentTypeEnum::all(), Incident::query()->whereKey($incidentId)->pluck('type')->all());

        return [
            'incident_number' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('incidents', 'incident_number')->ignore($incidentId),
            ],
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'type' => ['sometimes', 'required', 'string', Rule::in($types)],
            'classification' => ['sometimes', 'required', 'integer', Rule::in(IncidentClassificationEnum::all())],
            // CLS-05: optional; App\Services\IncidentLinks checks them against the site.
            'asset_id' => ['nullable', 'integer'],
            'building_id' => ['nullable', 'integer'],
            'floor_id' => ['nullable', 'integer'],
            'severity' => ['sometimes', 'required', 'integer', Rule::in(IncidentSeverityEnum::all())],
            'status' => ['sometimes', 'required', 'integer', Rule::in(IncidentStatusEnum::all())],
            'site_id' => ['sometimes', 'required', 'integer', ActiveExists::live('sites')],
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
            'media' => ['sometimes', 'nullable', 'array'],
            'media.*' => ['string', 'max:2048'],
            'removed_media_ids' => ['sometimes', 'array'],
            'removed_media_ids.*' => ['integer'],
        ];
    }
}
