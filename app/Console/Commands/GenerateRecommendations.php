<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\RecommendationService;
use App\Models\User;
use Illuminate\Support\Facades\Log;

class GenerateRecommendations extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'recommendations:generate 
                            {--algorithm=hybrid : Algorithm to use (content_based, collaborative, hybrid)}
                            {--limit=10 : Number of recommendations per user}
                            {--batch-size=100 : Number of users to process per batch}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate recommendations for all users via the Python microservice';

    protected RecommendationService $recommendationService;

    public function __construct(RecommendationService $recommendationService)
    {
        parent::__construct();
        $this->recommendationService = $recommendationService;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $algorithm = $this->option('algorithm');
        $limit = (int) $this->option('limit');
        $batchSize = (int) $this->option('batch-size');

        $this->info("Starting recommendation generation...");
        $this->info("Algorithm: {$algorithm}");
        $this->info("Limit: {$limit} recommendations per user");
        $this->info("Batch size: {$batchSize}");

        try {
            // Trigger batch generation in Python service
            $result = $this->recommendationService->triggerBatchGeneration($algorithm, $limit);

            if ($result['status'] === 'started') {
                $this->info("Batch generation started successfully");
                $this->info("Total users: {$result['total_users']}");
                $this->info("The process will run in the background");
                
                return self::SUCCESS;
            } else {
                $this->error("Failed to start batch generation");
                $this->error(json_encode($result));
                
                return self::FAILURE;
            }

        } catch (\Exception $e) {
            $this->error("Error generating recommendations: {$e->getMessage()}");
            Log::error('Recommendation generation error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return self::FAILURE;
        }
    }
}
