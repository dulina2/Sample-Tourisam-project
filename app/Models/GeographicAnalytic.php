<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GeographicAnalytic extends Model
{
    use HasFactory;

    protected $fillable = [
        'destination_id',
        'latitude',
        'longitude',
        'booking_count',
        'total_revenue',
        'avg_booking_value',
        'visitor_count',
        'analytics_date',
        'heat_data',
    ];

    protected $casts = [
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'total_revenue' => 'decimal:2',
        'avg_booking_value' => 'decimal:2',
        'analytics_date' => 'date',
        'heat_data' => 'array',
    ];

    public function destination()
    {
        return $this->belongsTo(Destination::class);
    }

    public function scopeForDate($query, $date)
    {
        return $query->where('analytics_date', $date);
    }

    public function scopeDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('analytics_date', [$startDate, $endDate]);
    }

    public function scopePopularDestinations($query, $limit = 10)
    {
        return $query->orderBy('booking_count', 'desc')->limit($limit);
    }
}
