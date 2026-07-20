<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AbTestVariant extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'experiment_id',
        'name',
        'description',
        'algorithm_config',
        'traffic_percentage',
        'impressions',
        'clicks',
        'conversions',
        'click_rate',
        'conversion_rate',
        'revenue',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'algorithm_config' => 'array',
        'click_rate' => 'decimal:4',
        'conversion_rate' => 'decimal:4',
        'revenue' => 'decimal:2',
    ];

    /**
     * Get the experiment for the variant.
     */
    public function experiment()
    {
        return $this->belongsTo(AbTestExperiment::class, 'experiment_id');
    }

    /**
     * Get the assignments for the variant.
     */
    public function assignments()
    {
        return $this->hasMany(AbTestAssignment::class, 'variant_id');
    }

    /**
     * Increment impressions counter.
     */
    public function incrementImpressions(): void
    {
        $this->increment('impressions');
        $this->recalculateRates();
    }

    /**
     * Increment clicks counter.
     */
    public function incrementClicks(): void
    {
        $this->increment('clicks');
        $this->recalculateRates();
    }

    /**
     * Increment conversions counter.
     */
    public function incrementConversions(float $revenue = 0): void
    {
        $this->increment('conversions');
        if ($revenue > 0) {
            $this->increment('revenue', $revenue);
        }
        $this->recalculateRates();
    }

    /**
     * Recalculate click and conversion rates.
     */
    public function recalculateRates(): void
    {
        $this->click_rate = $this->impressions > 0 
            ? $this->clicks / $this->impressions 
            : 0;
        
        $this->conversion_rate = $this->impressions > 0 
            ? $this->conversions / $this->impressions 
            : 0;
        
        $this->save();
    }

    /**
     * Get performance metrics.
     */
    public function getPerformanceMetrics(): array
    {
        return [
            'impressions' => $this->impressions,
            'clicks' => $this->clicks,
            'conversions' => $this->conversions,
            'click_rate' => round($this->click_rate * 100, 2) . '%',
            'conversion_rate' => round($this->conversion_rate * 100, 2) . '%',
            'revenue' => $this->revenue,
            'revenue_per_impression' => $this->impressions > 0 
                ? round($this->revenue / $this->impressions, 2) 
                : 0,
        ];
    }
}
