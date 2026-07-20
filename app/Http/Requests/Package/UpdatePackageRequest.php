<?php

namespace App\Http\Requests\Package;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePackageRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $package = $this->route('package');
        return auth()->check() && 
               auth()->user()->isVendor() && 
               auth()->user()->isApproved() &&
               $package->vendor_id === auth()->id();
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        $package = $this->route('package');
        
        return [
            'title' => 'required|string|max:255',
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('packages', 'slug')->ignore($package->id)],
            'description' => 'required|string',
            'highlights' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'discount_price' => 'nullable|numeric|min:0|lt:price',
            'currency' => 'required|string|size:3',
            'duration_days' => 'required|integer|min:1',
            'duration_nights' => 'required|integer|min:0',
            'start_date' => 'nullable|date|after_or_equal:today',
            'end_date' => 'nullable|date|after:start_date',
            'max_capacity' => 'required|integer|min:1',
            'min_participants' => 'required|integer|min:1|lte:max_capacity',
            'destination_id' => 'nullable|exists:destinations,id',
            'status' => 'required|in:draft,published,archived,sold_out',
            'featured' => 'boolean',
            'meta_data' => 'nullable|array',
            
            // Images validation
            'images' => 'nullable|array',
            'images.*' => 'image|mimes:jpeg,png,jpg,gif,webp|max:5120',
            'primary_image' => 'nullable|integer|exists:package_images,id',
            
            // Inclusions validation
            'inclusions' => 'nullable|array',
            'inclusions.*.title' => 'required|string|max:255',
            'inclusions.*.description' => 'nullable|string',
            'inclusions.*.sort_order' => 'nullable|integer|min:0',
            
            // Exclusions validation
            'exclusions' => 'nullable|array',
            'exclusions.*.title' => 'required|string|max:255',
            'exclusions.*.description' => 'nullable|string',
            'exclusions.*.sort_order' => 'nullable|integer|min:0',
            
            // Itinerary validation
            'itinerary' => 'nullable|array',
            'itinerary.*.day_number' => 'required|integer|min:1',
            'itinerary.*.title' => 'required|string|max:255',
            'itinerary.*.description' => 'required|string',
            'itinerary.*.activities' => 'nullable|string',
            'itinerary.*.start_time' => 'nullable|date_format:H:i',
            'itinerary.*.end_time' => 'nullable|date_format:H:i|after:start_time',
            'itinerary.*.location' => 'nullable|string|max:255',
            'itinerary.*.latitude' => 'nullable|string|max:50',
            'itinerary.*.longitude' => 'nullable|string|max:50',
            'itinerary.*.meal_info' => 'nullable|array',
            'itinerary.*.transport_info' => 'nullable|array',
            'itinerary.*.sort_order' => 'nullable|integer|min:0',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'title.required' => 'The package title is required.',
            'description.required' => 'The package description is required.',
            'price.required' => 'The package price is required.',
            'price.numeric' => 'The price must be a number.',
            'price.min' => 'The price must be greater than 0.',
            'discount_price.lt' => 'The discount price must be less than the regular price.',
            'start_date.after_or_equal' => 'The start date must be today or in the future.',
            'end_date.after' => 'The end date must be after the start date.',
            'min_participants.lte' => 'The minimum participants must be less than or equal to maximum capacity.',
            'images.*.image' => 'Each file must be an image.',
            'images.*.mimes' => 'Images must be JPEG, PNG, JPG, GIF, or WebP format.',
            'images.*.max' => 'Images must not exceed 5MB.',
            'itinerary.*.end_time.after' => 'The end time must be after the start time.',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Generate slug from title if not provided
        if (!$this->slug && $this->title) {
            $this->merge([
                'slug' => \Str::slug($this->title) . '-' . time(),
            ]);
        }
    }
}
