<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RecommendationLog extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'algorithm',
        'request_type',
        'request_context',
        'recommendations_count',
        'avg_score',
        'clicks_count',
        'bookings_count',
        'click_through_rate',
        'conversion_rate',
        'generation_time_ms',
        'ab_test_group',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'request_context' => 'array',
        'avg_score' => 'decimal:4',
        'click_through_rate' => 'decimal:4',
        'conversion_rate' => 'decimal:4',
    ];

    /**
     * Get the user associated with the log.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope a query to filter by algorithm.
     */
    public function scopeByAlgorithm($query, $algorithm)
    {
        return $query->where('algorithm', $algorithm);
    }

    /**
     * Scope a query to filter by request type.
     */
    public function scopeByRequestType($query, $type)
    {
        return $query->where('request_type', $type);
    }

    /**
     * Scope a query to filter by A/B test group.
     */
    public function scopeByAbTestGroup($query, $group)
    {
        return $query->where('ab_test_group', $group);
    }

    /**
     * Scope a query for recent logs.
     */
    public function scopeRecent($query, $days = 7)
    {
        return $query->where('created_at', '>=', now()->subDays($days));
    }

    /**
     * Calculate performance metrics for an algorithm.
     */
    public static function getAlgorithmPerformance($algorithm, $days = 30)
    {
        return self::byAlgorithm($algorithm)
            ->recent($days)
            ->selectRaw('
                COUNT(*) as total_requests,
                AVG(recommendations_count) as avg_recommendations,
                AVG(avg_score) as avg_score,
                AVG(click_through_rate) as avg_ctr,
                AVG(conversion_rate) as avg_conversion,
                AVG(generation_time_ms) as avg_generation_time
            ')
            ->first();
    }
}
