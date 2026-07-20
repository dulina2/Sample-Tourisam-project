<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RevenueForecast extends Model
{
    use HasFactory;

    protected $fillable = [
        'forecast_date',
        'period',
        'predictions',
        'confidence_intervals',
        'revenue_by_category',
        'revenue_by_destination',
        'revenue_leakage_points',
        'top_performing_categories',
        'marketing_roi',
        'growth_rate',
        'model_version',
        'generated_at',
    ];

    protected $casts = [
        'forecast_date' => 'date',
        'predictions' => 'array',
        'confidence_intervals' => 'array',
        'revenue_by_category' => 'array',
        'revenue_by_destination' => 'array',
        'revenue_leakage_points' => 'array',
        'top_performing_categories' => 'array',
        'marketing_roi' => 'array',
        'growth_rate' => 'decimal:2',
        'generated_at' => 'datetime',
    ];

    public function scopeForPeriod($query, $period)
    {
        return $query->where('period', $period);
    }

    public function scopeLatestForecast($query)
    {
        return $query->orderBy('generated_at', 'desc');
    }
}
