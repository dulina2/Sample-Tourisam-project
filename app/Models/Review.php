<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Review extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'package_id',
        'booking_id',
        'rating',
        'value_rating',
        'service_rating',
        'cleanliness_rating',
        'location_rating',
        'comment',
        'sentiment_score',
        'sentiment_label',
        'key_phrases',
        'is_flagged',
        'flag_reason',
        'vendor_response',
        'vendor_response_at',
        'helpful_count',
        'not_helpful_count',
        'is_verified_purchase',
        'verified_at',
        'status',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'rating' => 'integer',
        'value_rating' => 'integer',
        'service_rating' => 'integer',
        'cleanliness_rating' => 'integer',
        'location_rating' => 'integer',
        'sentiment_score' => 'decimal:3',
        'key_phrases' => 'array',
        'is_flagged' => 'boolean',
        'is_verified_purchase' => 'boolean',
        'vendor_response_at' => 'datetime',
        'verified_at' => 'datetime',
    ];

    /**
     * Get the user that owns the review.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the package that owns the review.
     */
    public function package()
    {
        return $this->belongsTo(Package::class);
    }

    /**
     * Get the booking associated with the review.
     */
    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    /**
     * Get the photos for the review.
     */
    public function photos()
    {
        return $this->hasMany(ReviewPhoto::class)->orderBy('sort_order');
    }

    /**
     * Get the votes for the review.
     */
    public function votes()
    {
        return $this->hasMany(ReviewVote::class);
    }

    /**
     * Check if user has voted on this review.
     */
    public function hasUserVoted($userId): bool
    {
        return $this->votes()->where('user_id', $userId)->exists();
    }

    /**
     * Get user's vote type for this review.
     */
    public function getUserVote($userId): ?string
    {
        $vote = $this->votes()->where('user_id', $userId)->first();
        return $vote ? $vote->vote_type : null;
    }

    /**
     * Scope a query to only include approved reviews.
     */
    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    /**
     * Scope a query to only include verified purchases.
     */
    public function scopeVerified($query)
    {
        return $query->where('is_verified_purchase', true);
    }

    /**
     * Scope a query to only include flagged reviews.
     */
    public function scopeFlagged($query)
    {
        return $query->where('is_flagged', true);
    }

    /**
     * Scope a query to filter by sentiment.
     */
    public function scopeBySentiment($query, $sentiment)
    {
        return $query->where('sentiment_label', $sentiment);
    }

    /**
     * Calculate average rating for individual aspects.
     */
    public function getAverageAspectRating(): float
    {
        $ratings = [
            $this->value_rating,
            $this->service_rating,
            $this->cleanliness_rating,
            $this->location_rating,
        ];
        
        $ratings = array_filter($ratings, fn($r) => $r !== null);
        
        if (empty($ratings)) {
            return 0;
        }
        
        return round(array_sum($ratings) / count($ratings), 1);
    }

    /**
     * Mark review as verified purchase.
     */
    public function markAsVerified(): void
    {
        $this->update([
            'is_verified_purchase' => true,
            'verified_at' => now(),
        ]);
    }

    /**
     * Add vendor response.
     */
    public function addVendorResponse(string $response): void
    {
        $this->update([
            'vendor_response' => $response,
            'vendor_response_at' => now(),
        ]);
    }

    /**
     * Flag review as inappropriate.
     */
    public function flagReview(string $reason): void
    {
        $this->update([
            'is_flagged' => true,
            'flag_reason' => $reason,
            'status' => 'flagged',
        ]);
    }

    /**
     * Increment helpful count.
     */
    public function incrementHelpful(): void
    {
        $this->increment('helpful_count');
    }

    /**
     * Increment not helpful count.
     */
    public function incrementNotHelpful(): void
    {
        $this->increment('not_helpful_count');
    }
}
