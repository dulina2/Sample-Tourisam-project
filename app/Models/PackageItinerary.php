<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PackageItinerary extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'package_id',
        'day_number',
        'title',
        'description',
        'activities',
        'start_time',
        'end_time',
        'location',
        'latitude',
        'longitude',
        'meal_info',
        'transport_info',
        'sort_order',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'start_time' => 'datetime:H:i',
        'end_time' => 'datetime:H:i',
        'meal_info' => 'array',
        'transport_info' => 'array',
    ];

    /**
     * Get the package that owns the itinerary.
     */
    public function package()
    {
        return $this->belongsTo(Package::class);
    }

    /**
     * Scope a query to order by day number.
     */
    public function scopeOrderByDay($query)
    {
        return $query->orderBy('day_number');
    }

    /**
     * Get the formatted time range.
     */
    public function getTimeRangeAttribute(): ?string
    {
        if (!$this->start_time && !$this->end_time) {
            return null;
        }
        
        $start = $this->start_time ? $this->start_time->format('g:i A') : 'TBD';
        $end = $this->end_time ? $this->end_time->format('g:i A') : 'TBD';
        
        return "{$start} - {$end}";
    }
}
