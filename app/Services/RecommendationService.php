<?php

namespace App\Services;

use App\Models\User;
use App\Models\Package;
use App\Models\UserRecommendation;
use App\Models\UserPreference;
use App\Models\PackageSimilarity;
use App\Models\RecommendationLog;
use App\Models\AbTestExperiment;
use App\Models\AbTestAssignment;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class RecommendationService
{
    protected string $apiUrl;
    protected int $cacheTtl;
    protected bool $useCache;

    public function __construct()
    {
        $this->apiUrl = config('services.recommendation.url', 'http://localhost:8000');
        $this->cacheTtl = config('services.recommendation.cache_ttl', 3600);
        $this->useCache = config('services.recommendation.use_cache', true);
    }

    /**
     * Get personalized recommendations for a user.
     */
    public function getRecommendationsForUser(int $userId, array $options = []): array
    {
        $algorithm = $options['algorithm'] ?? 'hybrid';
        $limit = $options['limit'] ?? 10;
        $requestType = $options['request_type'] ?? 'homepage';
        $forceRefresh = $options['force_refresh'] ?? false;

        $cacheKey = "recommendations:{$userId}:{$algorithm}:{$requestType}:{$limit}";

        // Return cached recommendations if available
        if ($this->useCache && !$forceRefresh && Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        // Check for A/B test assignment
        $abTestGroup = $this->getAbTestGroup($userId, $requestType);
        if ($abTestGroup) {
            $algorithm = $abTestGroup['algorithm'] ?? $algorithm;
        }

        try {
            // Call Python microservice
            $response = Http::timeout(10)->get("{$this->apiUrl}/api/recommendations/user/{$userId}", [
                'algorithm' => $algorithm,
                'limit' => $limit,
                'request_type' => $requestType,
                'ab_test_group' => $abTestGroup['name'] ?? null,
            ]);

            if (!$response->successful()) {
                Log::error("Recommendation API error", [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                return $this->getFallbackRecommendations($userId, $limit);
            }

            $data = $response->json();

            // Enrich with package details
            $recommendations = $this->enrichRecommendations($data['recommendations'] ?? []);

            // Cache the results
            if ($this->useCache) {
                Cache::put($cacheKey, $recommendations, $this->cacheTtl);
            }

            return [
                'user_id' => $userId,
                'algorithm' => $algorithm,
                'count' => count($recommendations),
                'avg_score' => $data['avg_score'] ?? 0,
                'generation_time_ms' => $data['generation_time_ms'] ?? 0,
                'ab_test_group' => $abTestGroup['name'] ?? null,
                'recommendations' => $recommendations,
            ];

        } catch (\Exception $e) {
            Log::error("Recommendation service error", [
                'error' => $e->getMessage(),
                'user_id' => $userId,
            ]);
            return $this->getFallbackRecommendations($userId, $limit);
        }
    }

    /**
     * Get packages similar to a given package.
     */
    public function getSimilarPackages(int $packageId, int $limit = 10): array
    {
        $cacheKey = "similar_packages:{$packageId}:{$limit}";

        if ($this->useCache && Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        try {
            $response = Http::timeout(10)->get("{$this->apiUrl}/api/recommendations/package/{$packageId}/similar", [
                'limit' => $limit,
            ]);

            if (!$response->successful()) {
                return $this->getFallbackSimilarPackages($packageId, $limit);
            }

            $data = $response->json();
            $similarPackages = $this->enrichRecommendations($data['similar_packages'] ?? []);

            if ($this->useCache) {
                Cache::put($cacheKey, $similarPackages, $this->cacheTtl);
            }

            return [
                'package_id' => $packageId,
                'count' => count($similarPackages),
                'similar_packages' => $similarPackages,
            ];

        } catch (\Exception $e) {
            Log::error("Similar packages error", [
                'error' => $e->getMessage(),
                'package_id' => $packageId,
            ]);
            return $this->getFallbackSimilarPackages($packageId, $limit);
        }
    }

    /**
     * Get trending packages.
     */
    public function getTrendingPackages(int $limit = 10): array
    {
        $cacheKey = "trending_packages:{$limit}";

        if ($this->useCache && Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        try {
            $response = Http::timeout(10)->get("{$this->apiUrl}/api/recommendations/trending", [
                'limit' => $limit,
            ]);

            if (!$response->successful()) {
                return $this->getFallbackTrendingPackages($limit);
            }

            $data = $response->json();
            $trendingPackages = $this->enrichRecommendations($data['trending_packages'] ?? []);

            if ($this->useCache) {
                Cache::put($cacheKey, $trendingPackages, $this->cacheTtl / 2); // Shorter cache for trending
            }

            return [
                'count' => count($trendingPackages),
                'trending_packages' => $trendingPackages,
            ];

        } catch (\Exception $e) {
            Log::error("Trending packages error", [
                'error' => $e->getMessage(),
            ]);
            return $this->getFallbackTrendingPackages($limit);
        }
    }

    /**
     * Track recommendation click.
     */
    public function trackClick(int $userId, int $packageId): void
    {
        try {
            Http::timeout(5)->post("{$this->apiUrl}/api/recommendations/user/{$userId}/click", [
                'package_id' => $packageId,
            ]);

            // Update local database
            $recommendation = UserRecommendation::where('user_id', $userId)
                ->where('package_id', $packageId)
                ->first();

            if ($recommendation) {
                $recommendation->markAsClicked();
            }

            // Update A/B test metrics if applicable
            $this->trackAbTestClick($userId, $packageId);

        } catch (\Exception $e) {
            Log::error("Track click error", [
                'error' => $e->getMessage(),
                'user_id' => $userId,
                'package_id' => $packageId,
            ]);
        }
    }

    /**
     * Track recommendation booking.
     */
    public function trackBooking(int $userId, int $packageId): void
    {
        try {
            Http::timeout(5)->post("{$this->apiUrl}/api/recommendations/user/{$userId}/book", [
                'package_id' => $packageId,
            ]);

            // Update local database
            $recommendation = UserRecommendation::where('user_id', $userId)
                ->where('package_id', $packageId)
                ->first();

            if ($recommendation) {
                $recommendation->markAsBooked();
            }

            // Update A/B test metrics if applicable
            $this->trackAbTestConversion($userId, $packageId);

        } catch (\Exception $e) {
            Log::error("Track booking error", [
                'error' => $e->getMessage(),
                'user_id' => $userId,
                'package_id' => $packageId,
            ]);
        }
    }

    /**
     * Get user preferences.
     */
    public function getUserPreferences(int $userId): array
    {
        try {
            $response = Http::timeout(5)->get("{$this->apiUrl}/api/recommendations/user/{$userId}/preferences");

            if ($response->successful()) {
                return $response->json();
            }

            return $this->getLocalUserPreferences($userId);

        } catch (\Exception $e) {
            Log::error("Get user preferences error", [
                'error' => $e->getMessage(),
                'user_id' => $userId,
            ]);
            return $this->getLocalUserPreferences($userId);
        }
    }

    /**
     * Update user preferences.
     */
    public function updateUserPreferences(int $userId, array $preferences): bool
    {
        try {
            $response = Http::timeout(5)->post("{$this->apiUrl}/api/recommendations/user/{$userId}/preferences", $preferences);

            if ($response->successful()) {
                // Clear cache
                $this->clearUserCache($userId);
                return true;
            }

            return $this->updateLocalUserPreferences($userId, $preferences);

        } catch (\Exception $e) {
            Log::error("Update user preferences error", [
                'error' => $e->getMessage(),
                'user_id' => $userId,
            ]);
            return $this->updateLocalUserPreferences($userId, $preferences);
        }
    }

    /**
     * Extract preferences from natural language.
     */
    public function extractPreferencesFromText(int $userId, string $text): array
    {
        try {
            $response = Http::timeout(15)->post("{$this->apiUrl}/api/recommendations/user/{$userId}/preferences/natural", [
                'text' => $text,
            ]);

            if ($response->successful()) {
                // Clear cache
                $this->clearUserCache($userId);
                return $response->json();
            }

            return ['error' => 'Failed to extract preferences'];

        } catch (\Exception $e) {
            Log::error("Extract preferences error", [
                'error' => $e->getMessage(),
                'user_id' => $userId,
            ]);
            return ['error' => 'Failed to extract preferences'];
        }
    }

    /**
     * Trigger batch recommendation generation.
     */
    public function triggerBatchGeneration(string $algorithm = 'hybrid', int $limit = 10): array
    {
        try {
            $response = Http::timeout(30)->post("{$this->apiUrl}/api/batch/generate-all", [
                'algorithm' => $algorithm,
                'limit' => $limit,
            ]);

            return $response->json() ?? ['status' => 'error'];

        } catch (\Exception $e) {
            Log::error("Batch generation error", [
                'error' => $e->getMessage(),
            ]);
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    /**
     * Get batch processing status.
     */
    public function getBatchStatus(): array
    {
        try {
            $response = Http::timeout(5)->get("{$this->apiUrl}/api/batch/status");
            return $response->json() ?? [];

        } catch (\Exception $e) {
            Log::error("Batch status error", [
                'error' => $e->getMessage(),
            ]);
            return $this->getLocalBatchStatus();
        }
    }

    /**
     * Enrich recommendations with package details.
     */
    protected function enrichRecommendations(array $recommendations): array
    {
        $packageIds = collect($recommendations)->pluck('package_id')->unique()->toArray();
        $packages = Package::whereIn('id', $packageIds)
            ->with(['primaryImage', 'destination'])
            ->get()
            ->keyBy('id');

        return collect($recommendations)->map(function ($rec) use ($packages) {
            $package = $packages->get($rec['package_id']);
            if (!$package) {
                return null;
            }

            return [
                'package_id' => $package->id,
                'title' => $package->title,
                'slug' => $package->slug,
                'description' => $package->description,
                'price' => $package->display_price,
                'original_price' => $package->price,
                'discount_percentage' => $package->discount_percentage,
                'currency' => $package->currency,
                'duration_days' => $package->duration_days,
                'duration_nights' => $package->duration_nights,
                'destination_id' => $package->destination_id,
                'destination_name' => $package->destination?->name,
                'primary_image' => $package->primaryImage?->url,
                'score' => $rec['score'] ?? 0,
                'reason' => $rec['reason'] ?? 'Recommended for you',
                'algorithms' => $rec['algorithms'] ?? [],
            ];
        })->filter()->values()->toArray();
    }

    /**
     * Get fallback recommendations when API is unavailable.
     */
    protected function getFallbackRecommendations(int $userId, int $limit): array
    {
        // Get user's booked packages
        $user = User::find($userId);
        if (!$user) {
            return $this->getFallbackTrendingPackages($limit);
        }

        $bookedDestinations = $user->bookings()
            ->with('package.destination')
            ->get()
            ->pluck('package.destination_id')
            ->unique()
            ->filter()
            ->toArray();

        if (empty($bookedDestinations)) {
            return $this->getFallbackTrendingPackages($limit);
        }

        // Get popular packages in similar destinations
        $packages = Package::whereIn('destination_id', $bookedDestinations)
            ->published()
            ->whereNotIn('id', $user->bookings()->pluck('package_id')->toArray())
            ->orderByDesc('bookings_count')
            ->limit($limit)
            ->with(['primaryImage', 'destination'])
            ->get();

        return [
            'user_id' => $userId,
            'algorithm' => 'fallback',
            'count' => $packages->count(),
            'avg_score' => 0.5,
            'generation_time_ms' => 0,
            'recommendations' => $packages->map(function ($package) {
                return [
                    'package_id' => $package->id,
                    'title' => $package->title,
                    'slug' => $package->slug,
                    'description' => $package->description,
                    'price' => $package->display_price,
                    'currency' => $package->currency,
                    'duration_days' => $package->duration_days,
                    'duration_nights' => $package->duration_nights,
                    'destination_id' => $package->destination_id,
                    'destination_name' => $package->destination?->name,
                    'primary_image' => $package->primaryImage?->url,
                    'score' => 0.5,
                    'reason' => 'Popular in destinations you\'ve visited',
                    'algorithms' => ['fallback'],
                ];
            })->toArray(),
        ];
    }

    /**
     * Get fallback similar packages.
     */
    protected function getFallbackSimilarPackages(int $packageId, int $limit): array
    {
        $package = Package::find($packageId);
        if (!$package) {
            return ['package_id' => $packageId, 'count' => 0, 'similar_packages' => []];
        }

        $similar = Package::where('destination_id', $package->destination_id)
            ->where('id', '!=', $packageId)
            ->published()
            ->orderByRaw('ABS(price - ?) ASC', [$package->price])
            ->limit($limit)
            ->with(['primaryImage', 'destination'])
            ->get();

        return [
            'package_id' => $packageId,
            'count' => $similar->count(),
            'similar_packages' => $similar->map(function ($pkg) {
                return [
                    'package_id' => $pkg->id,
                    'title' => $pkg->title,
                    'slug' => $pkg->slug,
                    'price' => $pkg->display_price,
                    'destination_id' => $pkg->destination_id,
                    'primary_image' => $pkg->primaryImage?->url,
                    'score' => 0.5,
                    'method' => 'fallback',
                ];
            })->toArray(),
        ];
    }

    /**
     * Get fallback trending packages.
     */
    protected function getFallbackTrendingPackages(int $limit): array
    {
        $packages = Package::published()
            ->orderByDesc('bookings_count')
            ->limit($limit)
            ->with(['primaryImage', 'destination'])
            ->get();

        return [
            'count' => $packages->count(),
            'trending_packages' => $packages->map(function ($package) {
                return [
                    'package_id' => $package->id,
                    'title' => $package->title,
                    'slug' => $package->slug,
                    'price' => $package->display_price,
                    'destination_id' => $package->destination_id,
                    'destination_name' => $package->destination?->name,
                    'primary_image' => $package->primaryImage?->url,
                    'bookings_count' => $package->bookings_count,
                    'score' => 0.7,
                ];
            })->toArray(),
        ];
    }

    /**
     * Get A/B test group for user.
     */
    protected function getAbTestGroup(int $userId, string $requestType): ?array
    {
        $experiment = AbTestExperiment::running()
            ->whereHas('variants')
            ->first();

        if (!$experiment) {
            return null;
        }

        try {
            $assignment = AbTestAssignment::getOrCreateAssignment($experiment->id, $userId);
            $variant = $assignment->variant;

            return [
                'experiment_id' => $experiment->id,
                'name' => $variant->name,
                'algorithm' => $variant->algorithm_config['algorithm'] ?? null,
            ];
        } catch (\Exception $e) {
            Log::error("A/B test assignment error", [
                'error' => $e->getMessage(),
                'user_id' => $userId,
            ]);
            return null;
        }
    }

    /**
     * Track A/B test click.
     */
    protected function trackAbTestClick(int $userId, int $packageId): void
    {
        $assignments = AbTestAssignment::where('user_id', $userId)
            ->whereHas('variant.experiment', function ($q) {
                $q->where('status', 'running');
            })
            ->get();

        foreach ($assignments as $assignment) {
            if (!$assignment->has_converted) {
                $assignment->variant->incrementClicks();
            }
        }
    }

    /**
     * Track A/B test conversion.
     */
    protected function trackAbTestConversion(int $userId, int $packageId): void
    {
        $assignments = AbTestAssignment::where('user_id', $userId)
            ->whereHas('variant.experiment', function ($q) {
                $q->where('status', 'running');
            })
            ->get();

        foreach ($assignments as $assignment) {
            if (!$assignment->has_converted) {
                $package = Package::find($packageId);
                $value = $package ? $package->price : 0;
                $assignment->markAsConverted($value);
            }
        }
    }

    /**
     * Get local user preferences.
     */
    protected function getLocalUserPreferences(int $userId): array
    {
        $pref = UserPreference::where('user_id', $userId)->first();
        
        return [
            'user_id' => $userId,
            'preferences' => $pref ? [
                'preferred_destinations' => $pref->preferred_destinations,
                'preferred_activities' => $pref->preferred_activities,
                'min_price' => $pref->min_price,
                'max_price' => $pref->max_price,
                'travel_style' => $pref->travel_style,
                'group_type' => $pref->group_type,
            ] : null,
        ];
    }

    /**
     * Update local user preferences.
     */
    protected function updateLocalUserPreferences(int $userId, array $preferences): bool
    {
        try {
            $pref = UserPreference::firstOrCreate(['user_id' => $userId]);
            $pref->fill($preferences);
            $pref->last_calculated_at = now();
            $pref->save();

            $this->clearUserCache($userId);
            return true;
        } catch (\Exception $e) {
            Log::error("Update local preferences error", [
                'error' => $e->getMessage(),
                'user_id' => $userId,
            ]);
            return false;
        }
    }

    /**
     * Get local batch status.
     */
    protected function getLocalBatchStatus(): array
    {
        return [
            'recommendations' => [
                'total' => UserRecommendation::count(),
                'active' => UserRecommendation::active()->count(),
                'expired' => UserRecommendation::expired()->count(),
            ],
            'similarities' => [
                'total' => PackageSimilarity::count(),
            ],
            'preferences' => [
                'total' => UserPreference::count(),
            ],
            'performance' => [
                'click_through_rate' => UserRecommendation::where('is_clicked', true)->count() / max(UserRecommendation::count(), 1),
                'conversion_rate' => UserRecommendation::where('is_booked', true)->count() / max(UserRecommendation::count(), 1),
            ],
        ];
    }

    /**
     * Clear user-specific cache.
     */
    protected function clearUserCache(int $userId): void
    {
        $pattern = "recommendations:{$userId}:*";
        Cache::forget($pattern);
    }

    /**
     * Clear all recommendation cache.
     */
    public function clearAllCache(): void
    {
        Cache::forget('trending_packages:*');
        Cache::forget('similar_packages:*');
    }
}
