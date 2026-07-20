<?php

namespace App\Http\Requests\Vendor;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->isVendor();
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . auth()->id(),
            'phone' => 'required|string|max:20',
            'business_name' => 'required|string|max:255',
            'business_description' => 'required|string|max:1000',
            'business_address' => 'nullable|string|max:500',
            'business_license' => 'nullable|string|max:255',
            'preferences' => 'nullable|array',
        ];
    }
}
