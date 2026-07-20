<?php

namespace App\Http\Controllers;

use App\Services\RecommendationService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class RecommendationController extends Controller
{
    protected RecommendationService $recommendationService;

    public function __construct(RecommendationService $recommendationService)
    {
        $this->recommendationService = $recommendationService;
    }

    /**
     * Get personalized recommendations for the authenticated user.
     */
    public function index(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        $request->validate([
            'algorithm' => 'nullable|in:content_based,collaborative,hybrid',
            'limit' => 'nullable|integer|min:1|max:50',
            'request_type' => 'nullable|string',
            'force_refresh' => 'nullable|boolean',
        ]);

        $recommendations = $this->recommendationService->getRecommendationsForUser(
            $user->id,
            [
                'algorithm' => $request->input('algorithm', 'hybrid'),
                'limit' => $request->input('limit', 10),
                'request_type' => $request->input('request_type', 'homepage'),
                'force_refresh' => $request->boolean('force_refresh', false),
            ]
        );

        return response()->json($recommendations);
    }

    /**
     * Get recommendations for a specific user (admin only).
     */
    public function forUser(Request $request, int $userId): JsonResponse
    {
        $this->authorize('viewAny', User::class);

        $request->validate([
            'algorithm' => 'nullable|in:content_based,collaborative,hybrid',
            'limit' => 'nullable|integer|min:1|max:50',
            'request_type' => 'nullable|string',
        ]);

        $recommendations = $this->recommendationService->getRecommendationsForUser(
            $userId,
            [
                'algorithm' => $request->input('algorithm', 'hybrid'),
                'limit' => $request->input('limit', 10),
                'request_type' => $request->input('request_type', 'homepage'),
            ]
        );

        return response()->json($recommendations);
    }

    /**
     * Get packages similar to a given package.
     */
    public function similar(Request $request, int $packageId): JsonResponse
    {
        $request->validate([
            'limit' => 'nullable|integer|min:1|max:50',
        ]);

        $similar = $this->recommendationService->getSimilarPackages(
            $packageId,
            $request->input('limit', 10)
        );

        return response()->json($similar);
    }

    /**
     * Get trending packages.
     */
    public function trending(Request $request): JsonResponse
    {
        $request->validate([
            'limit' => 'nullable|integer|min:1|max:50',
        ]);

        $trending = $this->recommendationService->getTrendingPackages(
            $request->input('limit', 10)
        );

        return response()->json($trending);
    }

    /**
     * Track recommendation click.
     */
    public function trackClick(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        $request->validate([
            'package_id' => 'required|integer|exists:packages,id',
        ]);

        $this->recommendationService->trackClick(
            $user->id,
            $request->input('package_id')
        );

        return response()->json(['status' => 'recorded']);
    }

    /**
     * Track recommendation booking.
     */
    public function trackBooking(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        $request->validate([
            'package_id' => 'required|integer|exists:packages,id',
        ]);

        $this->recommendationService->trackBooking(
            $user->id,
            $request->input('package_id')
        );

        return response()->json(['status' => 'recorded']);
    }

    /**
     * Get user preferences.
     */
    public function getPreferences(): JsonResponse
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        $preferences = $this->recommendationService->getUserPreferences($user->id);

        return response()->json($preferences);
    }

    /**
     * Update user preferences.
     */
    public function updatePreferences(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        $request->validate([
            'preferred_destinations' => 'nullable|array',
            'preferred_destinations.*' => 'integer',
            'preferred_activities' => 'nullable|array',
            'preferred_activities.*' => 'string',
            'min_price' => 'nullable|numeric|min:0',
            'max_price' => 'nullable|numeric|min:0',
            'min_duration' => 'nullable|integer|min:1',
            'max_duration' => 'nullable|integer|min:1',
            'travel_style' => 'nullable|string|in:adventure,relaxation,cultural,luxury,budget,family,romantic,solo',
            'group_type' => 'nullable|string|in:solo,couple,family,group,friends',
        ]);

        $success = $this->recommendationService->updateUserPreferences(
            $user->id,
            $request->only([
                'preferred_destinations',
                'preferred_activities',
                'min_price',
                'max_price',
                'min_duration',
                'max_duration',
                'travel_style',
                'group_type',
            ])
        );

        if ($success) {
            return response()->json(['status' => 'updated']);
        }

        return response()->json(['error' => 'Failed to update preferences'], 500);
    }

    /**
     * Extract preferences from natural language.
     */
    public function extractPreferences(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        $request->validate([
            'text' => 'required|string|max:500',
        ]);

        $result = $this->recommendationService->extractPreferencesFromText(
            $user->id,
            $request->input('text')
        );

        return response()->json($result);
    }

    /**
     * Trigger batch recommendation generation (admin only).
     */
    public function triggerBatch(Request $request): JsonResponse
    {
        $this->authorize('viewAny', User::class);

        $request->validate([
            'algorithm' => 'nullable|in:content_based,collaborative,hybrid',
            'limit' => 'nullable|integer|min:1|max:50',
        ]);

        $result = $this->recommendationService->triggerBatchGeneration(
            $request->input('algorithm', 'hybrid'),
            $request->input('limit', 10)
        );

        return response()->json($result);
    }

    /**
     * Get batch processing status (admin only).
     */
    public function batchStatus(): JsonResponse
    {
        $this->authorize('viewAny', User::class);

        $status = $this->recommendationService->getBatchStatus();

        return response()->json($status);
    }

    /**
     * Clear recommendation cache (admin only).
     */
    public function clearCache(): JsonResponse
    {
        $this->authorize('viewAny', User::class);

        $this->recommendationService->clearAllCache();

        return response()->json(['status' => 'cleared']);
    }
}
