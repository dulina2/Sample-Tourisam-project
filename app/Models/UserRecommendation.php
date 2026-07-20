<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserRecommendation extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'package_id',
        'algorithm',
        'score',
        'reason',
        'metadata',
        'is_clicked',
        'is_booked',
        'clicked_at',
        'booked_at',
        'expires_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'score' => 'decimal:4',
        'metadata' => 'array',
        'is_clicked' => 'boolean',
        'is_booked' => 'boolean',
        'clicked_at' => 'datetime',
        'booked_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    /**
     * Get the user that owns the recommendation.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the package for the recommendation.
     */
    public function package()
    {
        return $this->belongsTo(Package::class);
    }

    /**
     * Scope a query to only include active recommendations.
     */
    public function scopeActive($query)
    {
        return $query->where('expires_at', '>', now());
    }

    /**
     * Scope a query to only include expired recommendations.
     */
    public function scopeExpired($query)
    {
        return $query->where('expires_at', '<=', now());
    }

    /**
     * Scope a query to filter by algorithm.
     */
    public function scopeByAlgorithm($query, $algorithm)
    {
        return $query->where('algorithm', $algorithm);
    }

    /**
     * Scope a query to only include clicked recommendations.
     */
    public function scopeClicked($query)
    {
        return $query->where('is_clicked', true);
    }

    /**
     * Scope a query to only include booked recommendations.
     */
    public function scopeBooked($query)
    {
        return $query->where('is_booked', true);
    }

    /**
     * Check if the recommendation is expired.
     */
    public function isExpired(): bool
    {
        return $this->expires_at && now()->gt($this->expires_at);
    }

    /**
     * Mark the recommendation as clicked.
     */
    public function markAsClicked(): void
    {
        if (!$this->is_clicked) {
            $this->update([
                'is_clicked' => true,
                'clicked_at' => now(),
            ]);
        }
    }

    /**
     * Mark the recommendation as booked.
     */
    public function markAsBooked(): void
    {
        $this->update([
            'is_booked' => true,
            'booked_at' => now(),
            'is_clicked' => true,
            'clicked_at' => $this->clicked_at ?? now(),
        ]);
    }
}
