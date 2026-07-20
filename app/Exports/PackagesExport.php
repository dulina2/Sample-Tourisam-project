<?php

namespace App\Exports;

use App\Models\Package;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class PackagesExport implements FromCollection, WithHeadings, WithMapping
{
    protected $vendorId;
    protected $filters;

    public function __construct($vendorId, $filters = [])
    {
        $this->vendorId = $vendorId;
        $this->filters = $filters;
    }

    /**
     * @return \Illuminate\Support\Collection
     */
    public function collection()
    {
        $query = Package::byVendor($this->vendorId);

        if (!empty($this->filters['status']) && $this->filters['status'] !== 'all') {
            $query->where('status', $this->filters['status']);
        }

        if (!empty($this->filters['destination_id'])) {
            $query->where('destination_id', $this->filters['destination_id']);
        }

        return $query->with(['destination', 'vendor'])->get();
    }

    /**
     * @var Package $package
     */
    public function map($package): array
    {
        return [
            $package->id,
            $package->title,
            $package->slug,
            $package->description,
            $package->highlights,
            $package->price,
            $package->discount_price,
            $package->currency,
            $package->duration_days,
            $package->duration_nights,
            $package->start_date,
            $package->end_date,
            $package->max_capacity,
            $package->min_participants,
            $package->status,
            $package->featured ? 'Yes' : 'No',
            $package->destination->name ?? 'N/A',
            $package->vendor->name,
            $package->views_count,
            $package->bookings_count,
            $package->created_at,
            $package->updated_at,
        ];
    }

    /**
     * @return array
     */
    public function headings(): array
    {
        return [
            'ID',
            'Title',
            'Slug',
            'Description',
            'Highlights',
            'Price',
            'Discount Price',
            'Currency',
            'Duration Days',
            'Duration Nights',
            'Start Date',
            'End Date',
            'Max Capacity',
            'Min Participants',
            'Status',
            'Featured',
            'Destination',
            'Vendor',
            'Views Count',
            'Bookings Count',
            'Created At',
            'Updated At',
        ];
    }
}
