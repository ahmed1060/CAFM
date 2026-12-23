<?php

namespace App\Http\Requests\Dashboard\Sites;

use App\Models\Site;
use App\Support\ActiveExists;
use App\Traits\AuthorizesSiteAccess;
use Illuminate\Foundation\Http\FormRequest;

class AssignSiteManagerRequest extends FormRequest
{
    use AuthorizesSiteAccess;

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
        $site = Site::query()->find($this->route('id'));
        $rules = ['required', 'integer'];
        if ($site !== null) {
            $this->authorizeSiteAccessFor($site);
            $rules[] = ActiveExists::siteManager($site->company_id);
        }

        return ['site_manager_id' => $rules];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array
     */
    public function messages(): array
    {
        return [
            'site_manager_id.required' => 'Site manager is required.',
            'site_manager_id.exists' => 'Select an active site manager from this company.',
        ];
    }
}
