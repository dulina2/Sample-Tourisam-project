<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AbTestExperiment;
use App\Models\AbTestVariant;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\Rule;

class AbTestController extends Controller
{
    /**
     * List all A/B test experiments.
     */
    public function index(): JsonResponse
    {
        $experiments = AbTestExperiment::with('variants')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($experiments);
    }

    /**
     * Get a specific experiment.
     */
    public function show(int $id): JsonResponse
    {
        $experiment = AbTestExperiment::with(['variants', 'assignments'])
            ->findOrFail($id);

        return response()->json($experiment);
    }

    /**
     * Create a new A/B test experiment.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'sample_size' => 'nullable|integer|min:1',
            'config' => 'nullable|array',
            'variants' => 'required|array|min:2',
            'variants.*.name' => 'required|string|max:255',
            'variants.*.description' => 'nullable|string',
            'variants.*.algorithm_config' => 'nullable|array',
            'variants.*.traffic_percentage' => 'required|integer|min:1|max:100',
        ]);

        // Validate that traffic percentages sum to 100
        $totalTraffic = collect($request->input('variants'))->sum('traffic_percentage');
        if ($totalTraffic !== 100) {
            return response()->json([
                'error' => 'Variant traffic percentages must sum to 100',
                'total' => $totalTraffic
            ], 422);
        }

        $experiment = AbTestExperiment::create([
            'name' => $request->input('name'),
            'description' => $request->input('description'),
            'sample_size' => $request->input('sample_size'),
            'config' => $request->input('config'),
            'status' => 'draft',
        ]);

        // Create variants
        foreach ($request->input('variants') as $variantData) {
            $experiment->variants()->create([
                'name' => $variantData['name'],
                'description' => $variantData['description'] ?? null,
                'algorithm_config' => $variantData['algorithm_config'] ?? null,
                'traffic_percentage' => $variantData['traffic_percentage'],
            ]);
        }

        return response()->json($experiment->load('variants'), 201);
    }

    /**
     * Update an experiment.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $experiment = AbTestExperiment::findOrFail($id);

        if ($experiment->status === 'running') {
            return response()->json(['error' => 'Cannot update running experiment'], 422);
        }

        $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'sample_size' => 'nullable|integer|min:1',
            'config' => 'nullable|array',
        ]);

        $experiment->update($request->only(['name', 'description', 'sample_size', 'config']));

        return response()->json($experiment->load('variants'));
    }

    /**
     * Start an experiment.
     */
    public function start(int $id): JsonResponse
    {
        $experiment = AbTestExperiment::findOrFail($id);

        if ($experiment->status !== 'draft') {
            return response()->json(['error' => 'Only draft experiments can be started'], 422);
        }

        if ($experiment->variants()->count() < 2) {
            return response()->json(['error' => 'Experiment must have at least 2 variants'], 422);
        }

        $experiment->start();

        return response()->json(['status' => 'started', 'experiment' => $experiment]);
    }

    /**
     * Pause an experiment.
     */
    public function pause(int $id): JsonResponse
    {
        $experiment = AbTestExperiment::findOrFail($id);

        if (!$experiment->isRunning()) {
            return response()->json(['error' => 'Only running experiments can be paused'], 422);
        }

        $experiment->pause();

        return response()->json(['status' => 'paused', 'experiment' => $experiment]);
    }

    /**
     * Complete an experiment.
     */
    public function complete(int $id): JsonResponse
    {
        $experiment = AbTestExperiment::findOrFail($id);

        if (!$experiment->isRunning() && $experiment->status !== 'paused') {
            return response()->json(['error' => 'Only running or paused experiments can be completed'], 422);
        }

        // Calculate statistical significance
        $significance = $experiment->calculateStatisticalSignificance();
        
        // Determine winner
        $winner = $experiment->determineWinner();
        if ($winner) {
            $experiment->winning_variant = $winner->name;
        }

        $experiment->complete();

        return response()->json([
            'status' => 'completed',
            'experiment' => $experiment->load('variants'),
            'statistical_significance' => $significance,
            'winning_variant' => $winner?->name,
        ]);
    }

    /**
     * Delete an experiment.
     */
    public function destroy(int $id): JsonResponse
    {
        $experiment = AbTestExperiment::findOrFail($id);

        if ($experiment->status === 'running') {
            return response()->json(['error' => 'Cannot delete running experiment'], 422);
        }

        $experiment->delete();

        return response()->json(['status' => 'deleted']);
    }

    /**
     * Get experiment results.
     */
    public function results(int $id): JsonResponse
    {
        $experiment = AbTestExperiment::with('variants')->findOrFail($id);

        $results = [
            'experiment' => [
                'id' => $experiment->id,
                'name' => $experiment->name,
                'status' => $experiment->status,
                'started_at' => $experiment->started_at,
                'ended_at' => $experiment->ended_at,
                'sample_size' => $experiment->sample_size,
                'total_assignments' => $experiment->assignments()->count(),
                'statistical_significance' => $experiment->statistical_significance,
                'winning_variant' => $experiment->winning_variant,
            ],
            'variants' => $experiment->variants->map(function ($variant) {
                return [
                    'id' => $variant->id,
                    'name' => $variant->name,
                    'traffic_percentage' => $variant->traffic_percentage,
                    'impressions' => $variant->impressions,
                    'clicks' => $variant->clicks,
                    'conversions' => $variant->conversions,
                    'click_rate' => $variant->click_rate,
                    'conversion_rate' => $variant->conversion_rate,
                    'revenue' => $variant->revenue,
                    'metrics' => $variant->getPerformanceMetrics(),
                ];
            }),
        ];

        return response()->json($results);
    }
}
