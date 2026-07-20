<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\UserRecommendation;
use Illuminate\Support\Facades\Log;

class CleanupExpiredRecommendations extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'recommendations:cleanup';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clean up expired recommendations from the database';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info("Cleaning up expired recommendations...");

        try {
            $deleted = UserRecommendation::expired()->delete();

            $this->info("Deleted {$deleted} expired recommendations");
            
            Log::info('Expired recommendations cleanup completed', [
                'deleted_count' => $deleted,
            ]);

            return self::SUCCESS;

        } catch (\Exception $e) {
            $this->error("Error cleaning up recommendations: {$e->getMessage()}");
            Log::error('Recommendation cleanup error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return self::FAILURE;
        }
    }
}
