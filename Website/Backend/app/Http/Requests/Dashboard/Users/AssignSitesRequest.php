<?php

namespace App\Http\Requests\Dashboard\Users;

use App\Enums\UserRoleEnum;
use App\Models\User;
use App\Support\ActiveExists;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class AssignSitesRequest extends FormRequest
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
            'site_ids' => ['required', 'array'],
            'site_ids.*' => ['required', 'integer', ActiveExists::live('sites')],
        ];
    }

    /**
     * P1-34 (INT-09): the same rule as the user form. A technician or client works at one site.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $user = User::query()->find($this->route('id'));
            $siteIds = array_unique(array_map('intval', (array) $this->input('site_ids', [])));
            if ($user !== null
                && count($siteIds) > 1
                && $user->hasAnyRole([UserRoleEnum::TECHNICIAN, UserRoleEnum::CLIENT_USER])) {
                $validator->errors()->add('site_ids', 'A technician or client can belong to one site only.');
            }
        });
    }
}
