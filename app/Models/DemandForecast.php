<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DemandForecast extends Model
{
    use HasFactory;

    protected $fillable = [
        'forecast_date',
        'forecast_days',
        'predictions',
        'confidence_intervals',
        'trend_components',
        'seasonal_components',
        'mape',
        'peak_periods',
        'pricing_recommendations',
        'model_version',
        'generated_at',
    ];

    protected $casts = [
        'forecast_date' => 'date',
        'predictions' => 'array',
        'confidence_intervals' => 'array',
        'trend_components' => 'array',
        'seasonal_components' => 'array',
        'mape' => 'decimal:2',
        'peak_periods' => 'array',
        'pricing_recommendations' => 'array',
        'generated_at' => 'datetime',
    ];

    public function scopeLatestForecast($query)
    {
        return $query->orderBy('generated_at', 'desc');
    }

    public function scopeForPeriod($query, $days)
    {
        return $query->where('forecast_days', $days);
    }
}
