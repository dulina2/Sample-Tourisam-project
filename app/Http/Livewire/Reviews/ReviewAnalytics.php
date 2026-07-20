<?php

namespace App\Http\Livewire\Reviews;

use Livewire\Component;
use App\Models\Review;
use App\Models\Package;
use App\Services\ReviewSentimentService;
use Illuminate\Support\Facades\Auth;

class ReviewAnalytics extends Component
{
    public $packageId;
    public $selectedPeriod = '30'; // days
    public $analytics = [];
    public $keywords = [];
    public $summary = [];

    protected $sentimentService;

    public function mount($packageId = null)
    {
        $this->packageId = $packageId;
        $this->sentimentService = app(ReviewSentimentService::class);
        $this->loadAnalytics();
    }

    public function updatedSelectedPeriod()
    {
        $this->loadAnalytics();
    }

    public function loadAnalytics()
    {
        $startDate = now()->subDays($this->selectedPeriod)->startOfDay();
        
        $query = Review::where('status', 'approved')
            ->where('created_at', '>=', $startDate);

        if ($this->packageId) {
            $query->where('package_id', $this->packageId);
        }

        $reviews = $query->get();

        // Basic statistics
        $this->analytics = [
            'total_reviews' => $reviews->count(),
            'average_rating' => $reviews->avg('rating') ? round($reviews->avg('rating), 1) : 0,
            'verified_reviews' => $reviews->where('is_verified_purchase', true)->count(),
            'with_photos' => $reviews->where('photos', '!=', null)->count(),
            'with_vendor_response' => $reviews->where('vendor_response', '!=', null)->count(),
            'total_helpful_votes' => $reviews->sum('helpful_count'),
            'total_not_helpful_votes' => $reviews->sum('not_helpful_count'),
        ];

        // Sentiment distribution
        $this->analytics['sentiment_distribution'] = [
            'positive' => $reviews->where('sentiment_label', 'positive')->count(),
            'neutral' => $reviews->where('sentiment_label', 'neutral')->count(),
            'negative' => $reviews->where('sentiment_label', 'negative')->count(),
        ];

        // Rating breakdown
        $this->analytics['rating_breakdown'] = [
            5 => $reviews->where('rating', 5)->count(),
            4 => $reviews->where('rating', 4)->count(),
            3 => $reviews->where('rating', 3)->count(),
            2 => $reviews->where('rating', 2)->count(),
            1 => $reviews->where('rating', 1)->count(),
        ];

        // Aspect ratings averages
        $this->analytics['aspect_ratings'] = [
            'value' => $reviews->whereNotNull('value_rating')->avg('value_rating') ? round($reviews->whereNotNull('value_rating')->avg('value_rating'), 1) : 0,
            'service' => $reviews->whereNotNull('service_rating')->avg('service_rating') ? round($reviews->whereNotNull('service_rating')->avg('service_rating'), 1) : 0,
            'cleanliness' => $reviews->whereNotNull('cleanliness_rating')->avg('cleanliness_rating') ? round($reviews->whereNotNull('cleanliness_rating')->avg('cleanliness_rating'), 1) : 0,
            'location' => $reviews->whereNotNull('location_rating')->avg('location_rating') ? round($reviews->whereNotNull('location_rating')->avg('location_rating'), 1) : 0,
        ];

        // Rating trend over time
        $this->analytics['rating_trend'] = $reviews
            ->groupBy(function($review) {
                return $review->created_at->format('Y-m-d');
            })
            ->map(function($dayReviews) {
                return [
                    'date' => $dayReviews->first()->created_at->format('M j'),
                    'average_rating' => round($dayReviews->avg('rating'), 1),
                    'count' => $dayReviews->count(),
                ];
            })
            ->sortBy('date')
            ->values()
            ->take(30) // Last 30 data points
            ->toArray();

        // Vendor response metrics
        $reviewsWithResponse = $reviews->where('vendor_response', '!=', null);
        if ($reviewsWithResponse->count() > 0) {
            $this->analytics['response_metrics'] = [
                'response_rate' => round(($reviewsWithResponse->count() / $reviews->count()) * 100, 1),
                'avg_response_time' => $reviewsWithResponse->avg(function($review) {
                    return $review->vendor_response_at->diffInHours($review->created_at);
                }),
            ];
        } else {
            $this->analytics['response_metrics'] = [
                'response_rate' => 0,
                'avg_response_time' => 0,
            ];
        }

        // Generate AI summary
        $this->summary = $this->sentimentService->generateReviewSummary($reviews->toArray());

        // Extract keywords for word cloud
        $this->keywords = $this->sentimentService->extractKeywords($reviews->toArray(), 30);
    }

    public function getPackagesProperty()
    {
        if (Auth::user()->hasRole('vendor')) {
            return Package::where('vendor_id', Auth::id())->get();
        }
        
        return Package::all();
    }

    public function render()
    {
        return view('livewire.reviews.review-analytics', [
            'packages' => $this->packages,
        ]);
    }
}
