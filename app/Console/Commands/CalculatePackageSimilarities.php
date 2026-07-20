<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\RecommendationService;
use Illuminate\Support\Facades\Log;

class CalculatePackageSimilarities extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'recommendations:calculate-similarities';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Calculate similarity scores for all package pairs';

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
        $this->info("Calculating package similarities...");

        try {
            // This would call the Python service
            // For now, we'll implement a placeholder that logs the action
            $this->info("Package similarity calculation should be triggered via Python service");
            $this->info("Use the batch API endpoint: POST /api/batch/calculate-similarities");
            
            Log::info('Package similarity calculation requested');
            
            return self::SUCCESS;

        } catch (\Exception $e) {
            $this->error("Error calculating similarities: {$e->getMessage()}");
            Log::error('Package similarity calculation error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return self::FAILURE;
        }
    }
}
