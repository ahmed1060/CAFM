<?php

namespace App\Http\Requests\Website\Auth;

use App\Support\ActiveExists;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UpdateCurrentSiteRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $siteId = $this->input('current_site_id');
        if ($siteId === null) {
            return true;
        }

        return Gate::allows('access-site', (int) $siteId);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'current_site_id' => ['nullable', 'integer', ActiveExists::live('sites')],
        ];
    }
}
