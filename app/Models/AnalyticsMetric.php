<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AnalyticsMetric extends Model
{
    use HasFactory;

    protected $fillable = [
        'date',
        'total_bookings',
        'total_revenue',
        'unique_visitors',
        'conversion_count',
        'conversion_rate',
        'avg_order_value',
        'confirmed_bookings',
        'pending_bookings',
        'cancelled_bookings',
        'completed_bookings',
        'metrics_by_category',
        'metrics_by_destination',
        'metrics_by_vendor',
    ];

    protected $casts = [
        'date' => 'date',
        'total_revenue' => 'decimal:2',
        'conversion_rate' => 'decimal:2',
        'avg_order_value' => 'decimal:2',
        'metrics_by_category' => 'array',
        'metrics_by_destination' => 'array',
        'metrics_by_vendor' => 'array',
    ];

    public function scopeDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('date', [$startDate, $endDate]);
    }

    public function scopeForVendor($query, $vendorId)
    {
        return $query->whereJsonContains('metrics_by_vendor->vendor_id', $vendorId);
    }
}
