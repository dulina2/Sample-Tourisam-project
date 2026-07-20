<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Translation extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'translatable_type',
        'translatable_id',
        'field',
        'language',
        'translation',
        'original_text',
        'confidence_score',
        'is_manual',
        'is_approved',
        'approved_by',
        'quality_flags',
    ];

    protected $casts = [
        'confidence_score' => 'decimal:2',
        'is_manual' => 'boolean',
        'is_approved' => 'boolean',
    ];

    /**
     * Get the parent translatable model.
     */
    public function translatable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Get the admin who approved this translation.
     */
    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Get all reports for this translation.
     */
    public function reports()
    {
        return $this->hasMany(TranslationReport::class);
    }

    /**
     * Scope a query to only include approved translations.
     */
    public function scopeApproved($query)
    {
        return $query->where('is_approved', true);
    }

    /**
     * Scope a query to only include high-confidence translations.
     */
    public function scopeHighConfidence($query, float $threshold = 0.7)
    {
        return $query->where('confidence_score', '>=', $threshold);
    }

    /**
     * Scope a query to only include manual translations.
     */
    public function scopeManual($query)
    {
        return $query->where('is_manual', true);
    }

    /**
     * Check if translation should be flagged for review.
     */
    public function needsReview(): bool
    {
        return $this->confidence_score < config('languages.quality.min_confidence') 
            || $this->quality_flags >= config('languages.quality.max_flags');
    }

    /**
     * Increment quality flags.
     */
    public function flag(): void
    {
        $this->increment('quality_flags');
        
        if ($this->needsReview()) {
            $this->update(['is_approved' => false]);
        }
    }

    /**
     * Approve translation.
     */
    public function approve(?int $adminId = null): void
    {
        $this->update([
            'is_approved' => true,
            'approved_by' => $adminId,
            'quality_flags' => 0,
        ]);
    }
}
