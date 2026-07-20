<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . auth()->id(),
            'phone' => 'nullable|string|max:20',
            'preferences' => 'nullable|array',
            'preferences.dietary' => 'nullable|string|max:255',
            'preferences.languages' => 'nullable|array',
            'preferences.travel_style' => 'nullable|string|max:255',
            'preferences.budget_range' => 'nullable|string|max:255',
        ];
    }
}
