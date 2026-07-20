<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AvailabilityBlock extends Model
{
    use HasFactory;

    protected $fillable = [
        'package_id',
        'block_date',
        'block_type',
        'reason',
        'notes',
    ];

    protected $casts = [
        'block_date' => 'date',
    ];

    public function package()
    {
        return $this->belongsTo(Package::class);
    }

    public function scopeForPackage($query, $packageId)
    {
        return $query->where('package_id', $packageId);
    }

    public function scopeForDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('block_date', [$startDate, $endDate]);
    }

    public function scopeByType($query, $type)
    {
        return $query->where('block_type', $type);
    }
}
