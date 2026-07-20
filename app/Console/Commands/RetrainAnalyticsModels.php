<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class RetrainAnalyticsModels extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'analytics:retrain-models';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Trigger retraining of analytics prediction models';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $analyticsEngineUrl = env('ANALYTICS_ENGINE_URL', 'http://localhost:8001');
        
        $this->info('Triggering model retraining...');
        
        try {
            $response = Http::timeout(120)->post("{$analyticsEngineUrl}/api/analytics/retrain");
            
            if ($response->successful()) {
                $this->info('Model retraining initiated successfully');
                $this->info('The models will be retrained in the background');
                return Command::SUCCESS;
            } else {
                $this->error('Failed to initiate retraining: ' . $response->body());
                return Command::FAILURE;
            }
        } catch (\Exception $e) {
            $this->error('Error connecting to analytics engine: ' . $e->getMessage());
            $this->warn('Make sure the analytics engine is running at ' . $analyticsEngineUrl);
            return Command::FAILURE;
        }
    }
}
