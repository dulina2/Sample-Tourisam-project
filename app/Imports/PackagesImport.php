<?php

namespace App\Imports;

use App\Models\Package;
use App\Models\PackageImage;
use App\Models\PackageInclusion;
use App\Models\PackageItinerary;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class PackagesImport implements ToModel, WithHeadingRow, WithValidation
{
    protected $vendorId;

    public function __construct($vendorId)
    {
        $this->vendorId = $vendorId;
    }

    /**
     * @param array $row
     *
     * @return \Illuminate\Database\Eloquent\Model|null
     */
    public function model(array $row)
    {
        // Skip if required fields are missing
        if (empty($row['title']) || empty($row['price'])) {
            return null;
        }

        $package = Package::create([
            'vendor_id' => $this->vendorId,
            'title' => $row['title'],
            'slug' => Str::slug($row['title']) . '-' . time(),
            'description' => $row['description'] ?? '',
            'highlights' => $row['highlights'] ?? null,
            'price' => $row['price'],
            'discount_price' => $row['discount_price'] ?? null,
            'currency' => $row['currency'] ?? 'USD',
            'duration_days' => $row['duration_days'] ?? 1,
            'duration_nights' => $row['duration_nights'] ?? 0,
            'start_date' => $row['start_date'] ?? null,
            'end_date' => $row['end_date'] ?? null,
            'max_capacity' => $row['max_capacity'] ?? 10,
            'min_participants' => $row['min_participants'] ?? 1,
            'status' => 'draft',
            'featured' => false,
            'views_count' => 0,
            'bookings_count' => 0,
        ]);

        return $package;
    }

    /**
     * @return array
     */
    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'discount_price' => 'nullable|numeric|min:0',
            'currency' => 'nullable|string|size:3',
            'duration_days' => 'nullable|integer|min:1',
            'duration_nights' => 'nullable|integer|min:0',
            'max_capacity' => 'nullable|integer|min:1',
            'min_participants' => 'nullable|integer|min:1',
        ];
    }

    /**
     * @return array
     */
    public function customValidationMessages(): array
    {
        return [
            'title.required' => 'Title is required',
            'price.required' => 'Price is required',
            'price.numeric' => 'Price must be a number',
            'price.min' => 'Price must be greater than 0',
        ];
    }
}
