<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AbTestAssignment extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'experiment_id',
        'variant_id',
        'user_id',
        'assigned_at',
        'has_converted',
        'converted_at',
        'conversion_value',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'assigned_at' => 'datetime',
        'converted_at' => 'datetime',
        'conversion_value' => 'decimal:2',
        'has_converted' => 'boolean',
    ];

    /**
     * Get the experiment for the assignment.
     */
    public function experiment()
    {
        return $this->belongsTo(AbTestExperiment::class, 'experiment_id');
    }

    /**
     * Get the variant for the assignment.
     */
    public function variant()
    {
        return $this->belongsTo(AbTestVariant::class, 'variant_id');
    }

    /**
     * Get the user for the assignment.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Mark the assignment as converted.
     */
    public function markAsConverted(float $value = 0): void
    {
        $this->update([
            'has_converted' => true,
            'converted_at' => now(),
            'conversion_value' => $value,
        ]);

        // Update variant metrics
        $this->variant->incrementConversions($value);
    }

    /**
     * Get or create assignment for a user in an experiment.
     */
    public static function getOrCreateAssignment(int $experimentId, int $userId): self
    {
        $assignment = self::where('experiment_id', $experimentId)
            ->where('user_id', $userId)
            ->first();

        if ($assignment) {
            return $assignment;
        }

        // Assign to a variant based on traffic percentage
        $experiment = AbTestExperiment::find($experimentId);
        if (!$experiment) {
            throw new \Exception('Experiment not found');
        }

        $variant = self::assignVariant($experiment);
        
        return self::create([
            'experiment_id' => $experimentId,
            'variant_id' => $variant->id,
            'user_id' => $userId,
            'assigned_at' => now(),
        ]);
    }

    /**
     * Assign a variant based on traffic percentage.
     */
    private static function assignVariant(AbTestExperiment $experiment): AbTestVariant
    {
        $variants = $experiment->variants()->get();
        $totalPercentage = $variants->sum('traffic_percentage');
        
        // Normalize percentages
        $random = mt_rand(0, 100);
        $cumulative = 0;

        foreach ($variants as $variant) {
            $cumulative += ($variant->traffic_percentage / $totalPercentage) * 100;
            if ($random <= $cumulative) {
                $variant->incrementImpressions();
                return $variant;
            }
        }

        // Fallback to last variant
        $variants->last()->incrementImpressions();
        return $variants->last();
    }
}
