<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PricingRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'package_id',
        'rule_type',
        'name',
        'description',
        'discount_percentage',
        'surcharge_percentage',
        'min_days_before',
        'max_days_before',
        'min_travelers',
        'max_travelers',
        'start_date',
        'end_date',
        'is_active',
        'priority',
        'conditions',
    ];

    protected $casts = [
        'discount_percentage' => 'decimal:5,2',
        'surcharge_percentage' => 'decimal:5,2',
        'min_days_before' => 'integer',
        'max_days_before' => 'integer',
        'min_travelers' => 'integer',
        'max_travelers' => 'integer',
        'start_date' => 'date',
        'end_date' => 'date',
        'is_active' => 'boolean',
        'priority' => 'integer',
        'conditions' => 'array',
    ];

    public function package()
    {
        return $this->belongsTo(Package::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByType($query, $type)
    {
        return $query->where('rule_type', $type);
    }

    public function scopeForPackage($query, $packageId)
    {
        return $query->where('package_id', $packageId)->orWhereNull('package_id');
    }

    public function scopeForDate($query, $date)
    {
        return $query->where(function ($q) use ($date) {
            $q->whereNull('start_date')
                ->orWhereNull('end_date')
                ->orWhereBetween('start_date', [$date, $date])
                ->orWhereBetween('end_date', [$date, $date])
                ->orWhere(function ($q) use ($date) {
                    $q->where('start_date', '<=', $date)
                        ->where('end_date', '>=', $date);
                });
        });
    }

    public function scopeOrderedByPriority($query)
    {
        return $query->orderBy('priority', 'desc');
    }
}
