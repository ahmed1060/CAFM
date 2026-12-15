<?php

namespace App\Http\Requests\Website\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class ResetPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'email'],
            'reset_token' => ['nullable', 'string', 'required_with:password,password_confirmation'],
            'password' => ['nullable', 'string', Password::defaults(), 'confirmed', 'required_with:reset_token'],
        ];
    }
}
