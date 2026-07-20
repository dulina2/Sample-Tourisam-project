<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->isAdmin();
    }

    public function rules(): array
    {
        $userId = $this->route('user')?->id;

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,'.$userId],
            'password' => ['nullable', 'confirmed', Password::min(8)],
            'role' => ['required', 'in:Admin,Vendor,Customer'],
            'phone' => ['nullable', 'string', 'max:20'],
            'approval_status' => ['nullable', 'in:pending,approved,rejected'],
        ];

        if ($this->input('role') === 'Vendor') {
            $rules['phone'] = ['required', 'string', 'max:20'];
            $rules['business_name'] = ['required', 'string', 'max:255'];
            $rules['business_description'] = ['nullable', 'string', 'max:1000'];
            $rules['approval_status'] = ['required', 'in:pending,approved,rejected'];
        }

        return $rules;
    }
}
