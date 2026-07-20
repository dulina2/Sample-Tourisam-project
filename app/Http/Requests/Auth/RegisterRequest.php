<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'role' => ['required', 'in:Customer,Vendor'],
            'phone' => ['nullable', 'string', 'max:20'],
        ];

        if ($this->input('role') === 'Vendor') {
            $rules['phone'] = ['required', 'string', 'max:20'];
            $rules['business_name'] = ['required', 'string', 'max:255'];
            $rules['business_description'] = ['required', 'string', 'max:1000'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'role.required' => 'Please select whether you are a customer or vendor.',
            'role.in' => 'Invalid account type selected.',
            'phone.required' => 'Phone number is required for vendor accounts.',
            'business_name.required' => 'Business name is required for vendor accounts.',
            'business_description.required' => 'Business description is required for vendor accounts.',
        ];
    }

    public function userData(): array
    {
        $data = [
            'name' => $this->input('name'),
            'email' => $this->input('email'),
            'password' => $this->input('password'),
            'role' => $this->input('role'),
            'phone' => $this->input('phone'),
        ];

        if ($this->input('role') === 'Vendor') {
            $data['business_name'] = $this->input('business_name');
            $data['business_description'] = $this->input('business_description');
            $data['approval_status'] = 'pending';
        } else {
            $data['approval_status'] = 'approved';
            $data['approved_at'] = now();
        }

        return $data;
    }
}
