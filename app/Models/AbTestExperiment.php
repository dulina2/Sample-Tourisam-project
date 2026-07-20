<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AbTestExperiment extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'description',
        'status',
        'started_at',
        'ended_at',
        'sample_size',
        'config',
        'results',
        'winning_variant',
        'statistical_significance',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'config' => 'array',
        'results' => 'array',
        'statistical_significance' => 'decimal:4',
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
    ];

    /**
     * Get the variants for the experiment.
     */
    public function variants()
    {
        return $this->hasMany(AbTestVariant::class, 'experiment_id');
    }

    /**
     * Get the assignments for the experiment.
     */
    public function assignments()
    {
        return $this->hasMany(AbTestAssignment::class, 'experiment_id');
    }

    /**
     * Scope a query to only include running experiments.
     */
    public function scopeRunning($query)
    {
        return $query->where('status', 'running');
    }

    /**
     * Scope a query to only include completed experiments.
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    /**
     * Scope a query to only include draft experiments.
     */
    public function scopeDraft($query)
    {
        return $query->where('status', 'draft');
    }

    /**
     * Check if the experiment is currently running.
     */
    public function isRunning(): bool
    {
        return $this->status === 'running' && 
               $this->started_at && 
               now()->gte($this->started_at) && 
               (!$this->ended_at || now()->lt($this->ended_at));
    }

    /**
     * Start the experiment.
     */
    public function start(): void
    {
        $this->update([
            'status' => 'running',
            'started_at' => now(),
        ]);
    }

    /**
     * Pause the experiment.
     */
    public function pause(): void
    {
        $this->update(['status' => 'paused']);
    }

    /**
     * Complete the experiment.
     */
    public function complete(): void
    {
        $this->update([
            'status' => 'completed',
            'ended_at' => now(),
        ]);
    }

    /**
     * Get the winning variant based on performance.
     */
    public function determineWinner(): ?AbTestVariant
    {
        if (!$this->isRunning()) {
            return null;
        }

        return $this->variants()
            ->orderByDesc('conversion_rate')
            ->first();
    }

    /**
     * Calculate statistical significance using chi-square test.
     */
    public function calculateStatisticalSignificance(): float
    {
        $variants = $this->variants()->get();
        
        if ($variants->count() < 2) {
            return 0.0;
        }

        $totalConversions = $variants->sum('conversions');
        $totalImpressions = $variants->sum('impressions');

        if ($totalImpressions == 0) {
            return 0.0;
        }

        // Simple chi-square calculation
        $expectedConversionRate = $totalConversions / $totalImpressions;
        $chiSquare = 0;

        foreach ($variants as $variant) {
            $expected = $variant->impressions * $expectedConversionRate;
            $observed = $variant->conversions;
            
            if ($expected > 0) {
                $chiSquare += pow($observed - $expected, 2) / $expected;
            }
        }

        // Convert chi-square to p-value (simplified)
        // For 1 degree of freedom, chi-square of 3.84 corresponds to p=0.05
        $significance = min(1.0, $chiSquare / 3.84);
        
        $this->update(['statistical_significance' => $significance]);
        
        return $significance;
    }
}
