<?php

namespace App\Services;

use OpenAI\Laravel\Facades\OpenAI;
use Illuminate\Support\Facades\Cache;

class OpenAIEmbeddingService
{
    protected string $model = 'text-embedding-3-small';
    protected int $dimensions = 1536;
    protected int $cacheTtl = 300; // 5 minutes

    /**
     * Generate embedding for a single text.
     */
    public function generateEmbedding(string $text): array
    {
        $cacheKey = 'embedding:' . md5($text);

        return Cache::remember($cacheKey, $this->cacheTtl, function () use ($text) {
            $response = OpenAI::embeddings()->create([
                'model' => $this->model,
                'input' => $text,
            ]);

            return $response->data[0]->embedding;
        });
    }

    /**
     * Generate embeddings for multiple texts (batch).
     */
    public function generateBatchEmbeddings(array $texts): array
    {
        $embeddings = [];
        $cacheKeys = [];
        
        // Check cache first
        foreach ($texts as $index => $text) {
            $cacheKey = 'embedding:' . md5($text);
            $cacheKeys[$index] = $cacheKey;
            
            $cached = Cache::get($cacheKey);
            if ($cached !== null) {
                $embeddings[$index] = $cached;
            }
        }

        // Generate embeddings for uncached texts
        $uncachedTexts = [];
        $uncachedIndices = [];
        
        foreach ($texts as $index => $text) {
            if (!isset($embeddings[$index])) {
                $uncachedTexts[] = $text;
                $uncachedIndices[] = $index;
            }
        }

        if (!empty($uncachedTexts)) {
            $response = OpenAI::embeddings()->create([
                'model' => $this->model,
                'input' => $uncachedTexts,
            ]);

            foreach ($response->data as $i => $data) {
                $originalIndex = $uncachedIndices[$i];
                $embeddings[$originalIndex] = $data->embedding;
                Cache::put($cacheKeys[$originalIndex], $data->embedding, $this->cacheTtl);
            }
        }

        // Sort by original index
        ksort($embeddings);
        
        return array_values($embeddings);
    }

    /**
     * Calculate cosine similarity between two embeddings.
     */
    public function cosineSimilarity(array $embedding1, array $embedding2): float
    {
        $dotProduct = 0;
        $magnitude1 = 0;
        $magnitude2 = 0;

        for ($i = 0; $i < count($embedding1); $i++) {
            $dotProduct += $embedding1[$i] * $embedding2[$i];
            $magnitude1 += $embedding1[$i] ** 2;
            $magnitude2 += $embedding2[$i] ** 2;
        }

        $magnitude1 = sqrt($magnitude1);
        $magnitude2 = sqrt($magnitude2);

        if ($magnitude1 == 0 || $magnitude2 == 0) {
            return 0;
        }

        return $dotProduct / ($magnitude1 * $magnitude2);
    }

    /**
     * Find most similar embeddings from a list.
     */
    public function findMostSimilar(array $queryEmbedding, array $candidateEmbeddings, int $topK = 5): array
    {
        $similarities = [];

        foreach ($candidateEmbeddings as $index => $embedding) {
            $similarity = $this->cosineSimilarity($queryEmbedding, $embedding);
            $similarities[$index] = $similarity;
        }

        // Sort by similarity (descending)
        arsort($similarities);

        // Return top K
        return array_slice($similarities, 0, $topK, true);
    }

    /**
     * Generate embedding for a package.
     */
    public function generatePackageEmbedding(array $packageData): array
    {
        $text = implode(' ', [
            $packageData['title'] ?? '',
            $packageData['description'] ?? '',
            $packageData['highlights'] ?? '',
            $packageData['destination_name'] ?? '',
            $packageData['destination_region'] ?? '',
            implode(' ', $packageData['search_tags'] ?? []),
            implode(' ', $packageData['activities'] ?? []),
            $packageData['accommodation_type'] ?? '',
            $packageData['meal_plan'] ?? '',
        ]);

        return $this->generateEmbedding($text);
    }

    /**
     * Clear embedding cache.
     */
    public function clearCache(): void
    {
        // This would need a more sophisticated cache clearing strategy
        // For now, we'll just let the cache expire naturally
        Cache::flush();
    }
}
