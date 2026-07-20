<?php

namespace App\Http\Controllers;

use App\Models\Package;
use App\Models\Destination;
use App\Models\SearchLog;
use App\Models\SearchAnalytics;
use App\Services\NaturalLanguageParser;
use App\Services\OpenAIEmbeddingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SearchController extends Controller
{
    protected NaturalLanguageParser $nlpParser;
    protected OpenAIEmbeddingService $embeddingService;

    public function __construct(
        NaturalLanguageParser $nlpParser,
        OpenAIEmbeddingService $embeddingService
    ) {
        $this->nlpParser = $nlpParser;
        $this->embeddingService = $embeddingService;
    }

    /**
     * Main search endpoint with natural language processing.
     */
    public function search(Request $request)
    {
        $request->validate([
            'query' => 'required|string|max:500',
            'page' => 'nullable|integer|min:1',
            'per_page' => 'nullable|integer|min:1|max:100',
            'sort_by' => 'nullable|in:relevance,price_low,price_high,duration,rating,popularity',
            'filters' => 'nullable|array',
        ]);

        $query = $request->input('query');
        $page = $request->input('page', 1);
        $perPage = $request->input('per_page', 12);
        $sortBy = $request->input('sort_by', 'relevance');
        $manualFilters = $request->input('filters', []);

        // Parse natural language query
        $parsedFilters = $this->nlpParser->parseQuery($query);

        // Merge with manual filters
        $allFilters = array_merge($parsedFilters, $manualFilters);

        // Build search query
        $searchQuery = $this->nlpParser->buildSearchQuery($parsedFilters);

        // Perform search
        $results = $this->performSearch($searchQuery, $allFilters, $page, $perPage, $sortBy);

        // Log search
        $this->logSearch($request, $query, $parsedFilters, $allFilters, $results['total']);

        // Update analytics
        $this->updateSearchAnalytics($query, $results['total']);

        return response()->json([
            'success' => true,
            'data' => [
                'query' => $query,
                'parsed_filters' => $parsedFilters,
                'applied_filters' => $allFilters,
                'results' => $results['data'],
                'pagination' => [
                    'current_page' => $results['current_page'],
                    'per_page' => $results['per_page'],
                    'total' => $results['total'],
                    'last_page' => $results['last_page'],
                ],
                'facets' => $this->getFacets($allFilters),
            ],
        ]);
    }

    /**
     * Perform the actual search with filters.
     */
    protected function performSearch(
        string $searchQuery,
        array $filters,
        int $page,
        int $perPage,
        string $sortBy
    ): array {
        $cacheKey = 'search:' . md5(json_encode([
            'query' => $searchQuery,
            'filters' => $filters,
            'page' => $page,
            'per_page' => $perPage,
            'sort_by' => $sortBy,
        ]));

        return Cache::remember($cacheKey, 300, function () use ($searchQuery, $filters, $page, $perPage, $sortBy) {
            // Start with published packages
            $query = Package::published()->available();

            // Apply text search using Scout
            if (!empty($searchQuery)) {
                $query = $query->search($searchQuery);
            }

            // Apply location filter
            if ($filters['location']) {
                $destination = Destination::where('name', 'like', '%' . $filters['location'] . '%')
                    ->orWhere('region', 'like', '%' . $filters['location'] . '%')
                    ->first();

                if ($destination) {
                    $query->where('destination_id', $destination->id);
                }
            }

            // Apply price filter
            if ($filters['min_price']) {
                $query->where('price', '>=', $filters['min_price']);
            }
            if ($filters['max_price']) {
                $query->where('price', '<=', $filters['max_price']);
            }

            // Apply duration filter
            if ($filters['duration']) {
                $query->where('duration_days', $filters['duration']);
            }

            // Apply accommodation type filter
            if ($filters['accommodation']) {
                $query->where('accommodation_type', $filters['accommodation']);
            }

            // Apply meal plan filter
            if ($filters['meal_plan']) {
                $query->where('meal_plan', $filters['meal_plan']);
            }

            // Apply activities filter
            if (!empty($filters['activities'])) {
                foreach ($filters['activities'] as $activity) {
                    $query->whereJsonContains('activities', $activity);
                }
            }

            // Apply sorting
            switch ($sortBy) {
                case 'price_low':
                    $query->orderBy('display_price', 'asc');
                    break;
                case 'price_high':
                    $query->orderBy('display_price', 'desc');
                    break;
                case 'duration':
                    $query->orderBy('duration_days', 'asc');
                    break;
                case 'rating':
                    $query->withAvg('reviews as rating', 'rating')
                        ->orderBy('rating', 'desc');
                    break;
                case 'popularity':
                    $query->orderBy('bookings_count', 'desc')
                        ->orderBy('views_count', 'desc');
                    break;
                default:
                    // Relevance (default Scout ordering)
                    break;
            }

            // Paginate
            $results = $query->paginate($perPage, ['*'], 'page', $page);

            // Load relationships
            $results->load(['destination', 'primaryImage', 'vendor']);

            return [
                'data' => $results->items(),
                'current_page' => $results->currentPage(),
                'per_page' => $results->perPage(),
                'total' => $results->total(),
                'last_page' => $results->lastPage(),
            ];
        });
    }

    /**
     * Semantic search using embeddings.
     */
    public function semanticSearch(Request $request)
    {
        $request->validate([
            'query' => 'required|string|max:500',
            'limit' => 'nullable|integer|min:1|max:50',
        ]);

        $query = $request->input('query');
        $limit = $request->input('limit', 10);

        // Generate embedding for query
        $queryEmbedding = $this->embeddingService->generateEmbedding($query);

        // Get all published packages with embeddings
        $packages = Package::published()
            ->available()
            ->whereNotNull('embedding')
            ->get(['id', 'title', 'embedding', 'price', 'discount_price', 'duration_days']);

        // Calculate similarities
        $similarities = [];
        foreach ($packages as $package) {
            $similarity = $this->embeddingService->cosineSimilarity(
                $queryEmbedding,
                $package->embedding
            );
            if ($similarity > 0.5) { // Threshold for relevance
                $similarities[] = [
                    'package' => $package,
                    'similarity' => $similarity,
                ];
            }
        }

        // Sort by similarity
        usort($similarities, function ($a, $b) {
            return $b['similarity'] <=> $a['similarity'];
        });

        // Get top results
        $topResults = array_slice($similarities, 0, $limit);

        // Load full package data
        $packageIds = array_column($topResults, 'package');
        $packages = Package::whereIn('id', $packageIds)
            ->with(['destination', 'primaryImage', 'vendor'])
            ->get()
            ->keyBy('id');

        // Format results with similarity scores
        $results = [];
        foreach ($topResults as $item) {
            $package = $packages->get($item['package']->id);
            if ($package) {
                $results[] = [
                    'package' => $package,
                    'similarity_score' => round($item['similarity'] * 100, 2),
                ];
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'query' => $query,
                'results' => $results,
            ],
        ]);
    }

    /**
     * Get search suggestions/autocomplete.
     */
    public function suggestions(Request $request)
    {
        $request->validate([
            'query' => 'required|string|min:2|max:100',
        ]);

        $query = $request->input('query');

        $cacheKey = 'suggestions:' . md5($query);
        $suggestions = Cache::remember($cacheKey, 300, function () use ($query) {
            $suggestions = [];

            // Destination suggestions
            $destinations = Destination::where('name', 'like', '%' . $query . '%')
                ->orWhere('region', 'like', '%' . $query . '%')
                ->limit(5)
                ->get(['name', 'region']);

            foreach ($destinations as $destination) {
                $suggestions[] = [
                    'type' => 'destination',
                    'text' => $destination->name,
                    'subtitle' => $destination->region,
                ];
            }

            // Package title suggestions
            $packages = Package::published()
                ->where('title', 'like', '%' . $query . '%')
                ->limit(5)
                ->get(['title', 'destination_id']);

            foreach ($packages as $package) {
                $suggestions[] = [
                    'type' => 'package',
                    'text' => $package->title,
                    'subtitle' => $package->destination?->name ?? '',
                ];
            }

            // Activity suggestions
            $activities = Package::published()
                ->whereJsonContains('activities', $query)
                ->limit(5)
                ->get(['activities']);

            foreach ($activities as $package) {
                foreach ($package->activities as $activity) {
                    if (stripos($activity, $query) !== false) {
                        $suggestions[] = [
                            'type' => 'activity',
                            'text' => $activity,
                            'subtitle' => 'Activity',
                        ];
                    }
                }
            }

            // Popular search terms from analytics
            $popularSearches = SearchAnalytics::where('search_term', 'like', '%' . $query . '%')
                ->orderBy('search_count', 'desc')
                ->limit(5)
                ->get(['search_term', 'search_count']);

            foreach ($popularSearches as $search) {
                $suggestions[] = [
                    'type' => 'popular',
                    'text' => $search->search_term,
                    'subtitle' => $search->search_count . ' searches',
                ];
            }

            return array_slice($suggestions, 0, 10);
        });

        return response()->json([
            'success' => true,
            'data' => $suggestions,
        ]);
    }

    /**
     * Get facets for filtering.
     */
    protected function getFacets(array $currentFilters): array
    {
        $cacheKey = 'facets:' . md5(json_encode($currentFilters));
        
        return Cache::remember($cacheKey, 300, function () use ($currentFilters) {
            $query = Package::published()->available();

            // Apply current filters except the one we're faceting
            if ($currentFilters['location']) {
                $destination = Destination::where('name', 'like', '%' . $currentFilters['location'] . '%')
                    ->orWhere('region', 'like', '%' . $currentFilters['location'] . '%')
                    ->first();
                if ($destination) {
                    $query->where('destination_id', $destination->id);
                }
            }

            // Price ranges
            $priceRanges = [
                ['min' => 0, 'max' => 100, 'label' => 'Under $100'],
                ['min' => 100, 'max' => 300, 'label' => '$100 - $300'],
                ['min' => 300, 'max' => 500, 'label' => '$300 - $500'],
                ['min' => 500, 'max' => 1000, 'label' => '$500 - $1000'],
                ['min' => 1000, 'max' => null, 'label' => '$1000+'],
            ];

            $priceFacets = [];
            foreach ($priceRanges as $range) {
                $countQuery = clone $query;
                if ($range['min']) {
                    $countQuery->where('price', '>=', $range['min']);
                }
                if ($range['max']) {
                    $countQuery->where('price', '<=', $range['max']);
                }
                $priceFacets[] = [
                    'label' => $range['label'],
                    'min' => $range['min'],
                    'max' => $range['max'],
                    'count' => $countQuery->count(),
                ];
            }

            // Duration ranges
            $durationRanges = [
                ['min' => 1, 'max' => 3, 'label' => '1-3 days'],
                ['min' => 4, 'max' => 7, 'label' => '4-7 days'],
                ['min' => 8, 'max' => 14, 'label' => '8-14 days'],
                ['min' => 15, 'max' => null, 'label' => '15+ days'],
            ];

            $durationFacets = [];
            foreach ($durationRanges as $range) {
                $countQuery = clone $query;
                $countQuery->whereBetween('duration_days', [$range['min'], $range['max'] ?? 999]);
                $durationFacets[] = [
                    'label' => $range['label'],
                    'min' => $range['min'],
                    'max' => $range['max'],
                    'count' => $countQuery->count(),
                ];
            }

            // Accommodation types
            $accommodationTypes = ['luxury', 'budget', 'eco'];
            $accommodationFacets = [];
            foreach ($accommodationTypes as $type) {
                $countQuery = clone $query;
                $countQuery->where('accommodation_type', $type);
                $accommodationFacets[] = [
                    'label' => ucfirst($type),
                    'value' => $type,
                    'count' => $countQuery->count(),
                ];
            }

            // Meal plans
            $mealPlans = ['full_board', 'half_board', 'breakfast_only'];
            $mealPlanFacets = [];
            foreach ($mealPlans as $plan) {
                $countQuery = clone $query;
                $countQuery->where('meal_plan', $plan);
                $mealPlanFacets[] = [
                    'label' => str_replace('_', ' ', ucfirst($plan)),
                    'value' => $plan,
                    'count' => $countQuery->count(),
                ];
            }

            // Activities
            $allActivities = Package::published()
                ->whereNotNull('activities')
                ->pluck('activities')
                ->flatten()
                ->unique()
                ->take(10);

            $activityFacets = [];
            foreach ($allActivities as $activity) {
                $countQuery = clone $query;
                $countQuery->whereJsonContains('activities', $activity);
                $activityFacets[] = [
                    'label' => ucfirst($activity),
                    'value' => $activity,
                    'count' => $countQuery->count(),
                ];
            }

            return [
                'price_ranges' => $priceFacets,
                'duration_ranges' => $durationFacets,
                'accommodation_types' => $accommodationFacets,
                'meal_plans' => $mealPlanFacets,
                'activities' => $activityFacets,
            ];
        });
    }

    /**
     * Log search to database.
     */
    protected function logSearch(
        Request $request,
        string $query,
        array $parsedFilters,
        array $appliedFilters,
        int $resultsCount
    ): void {
        SearchLog::create([
            'user_id' => auth()->id(),
            'query' => $query,
            'parsed_filters' => $parsedFilters,
            'applied_filters' => $appliedFilters,
            'results_count' => $resultsCount,
            'page' => $request->input('page', 1),
            'sort_by' => $request->input('sort_by', 'relevance'),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);
    }

    /**
     * Update search analytics.
     */
    protected function updateSearchAnalytics(string $query, int $resultsCount): void
    {
        $analytics = SearchAnalytics::firstOrCreate(
            ['search_term' => strtolower(trim($query))],
            [
                'search_count' => 0,
                'zero_result_count' => 0,
                'click_count' => 0,
                'booking_count' => 0,
                'conversion_rate' => 0,
            ]
        );

        $analytics->increment('search_count');
        $analytics->touch('last_searched_at');

        if ($resultsCount === 0) {
            $analytics->increment('zero_result_count');
        }
    }

    /**
     * Track click on search result.
     */
    public function trackClick(Request $request)
    {
        $request->validate([
            'package_id' => 'required|exists:packages,id',
            'search_query' => 'required|string',
        ]);

        $searchTerm = strtolower(trim($request->input('search_query')));
        
        $analytics = SearchAnalytics::where('search_term', $searchTerm)->first();
        if ($analytics) {
            $analytics->increment('click_count');
            $this->recalculateConversionRate($analytics);
        }

        return response()->json(['success' => true]);
    }

    /**
     * Track booking from search.
     */
    public function trackBooking(Request $request)
    {
        $request->validate([
            'package_id' => 'required|exists:packages,id',
            'search_query' => 'required|string',
        ]);

        $searchTerm = strtolower(trim($request->input('search_query')));
        
        $analytics = SearchAnalytics::where('search_term', $searchTerm)->first();
        if ($analytics) {
            $analytics->increment('booking_count');
            $this->recalculateConversionRate($analytics);
        }

        return response()->json(['success' => true]);
    }

    /**
     * Recalculate conversion rate.
     */
    protected function recalculateConversionRate(SearchAnalytics $analytics): void
    {
        if ($analytics->click_count > 0) {
            $analytics->conversion_rate = ($analytics->booking_count / $analytics->click_count) * 100;
            $analytics->save();
        }
    }

    /**
     * Geo-location based search (near me).
     */
    public function nearMe(Request $request)
    {
        $request->validate([
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
            'radius' => 'nullable|numeric|min:1|max:500', // km
        ]);

        $latitude = $request->input('latitude');
        $longitude = $request->input('longitude');
        $radius = $request->input('radius', 50); // default 50km

        // Haversine formula for distance calculation
        $packages = Package::published()
            ->available()
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->select('*')
            ->selectRaw(
                "(6371 * acos(cos(radians(?)) * cos(radians(latitude)) * cos(radians(longitude) - radians(?)) + sin(radians(?)) * sin(radians(latitude)))) AS distance",
                [$latitude, $longitude, $latitude]
            )
            ->having('distance', '<=', $radius)
            ->orderBy('distance')
            ->with(['destination', 'primaryImage', 'vendor'])
            ->paginate(12);

        return response()->json([
            'success' => true,
            'data' => [
                'location' => [
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'radius' => $radius,
                ],
                'results' => $packages->items(),
                'pagination' => [
                    'current_page' => $packages->currentPage(),
                    'per_page' => $packages->perPage(),
                    'total' => $packages->total(),
                    'last_page' => $packages->lastPage(),
                ],
            ],
        ]);
    }
}
