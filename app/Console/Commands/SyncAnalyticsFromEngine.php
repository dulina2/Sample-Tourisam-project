<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\DemandForecast;
use App\Models\RevenueForecast;
use App\Models\CustomerPrediction;
use App\Models\AnalyticsInsight;
use App\Models\GeographicAnalytic;
use Illuminate\Support\Facades\Http;
use Carbon\Carbon;

class SyncAnalyticsFromEngine extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'analytics:sync-from-engine';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync analytics data from Python analytics engine';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $analyticsEngineUrl = env('ANALYTICS_ENGINE_URL', 'http://localhost:8001');
        
        $this->info('Syncing analytics data from engine...');
        
        try {
            // Sync demand forecast
            $this->info('Syncing demand forecast...');
            $demandResponse = Http::timeout(30)->post("{$analyticsEngineUrl}/api/analytics/forecast/demand", ['days' => 90]);
            if ($demandResponse->successful()) {
                $data = $demandResponse->json();
                DemandForecast::create([
                    'forecast_date' => now(),
                    'forecast_days' => 90,
                    'predictions' => $data['predictions'],
                    'confidence_intervals' => $data['confidence_intervals'] ?? null,
                    'mape' => $data['mape'],
                    'peak_periods' => $data['peak_periods'] ?? null,
                    'pricing_recommendations' => $data['pricing_recommendations'] ?? null,
                    'generated_at' => now(),
                ]);
                $this->info('Demand forecast synced successfully');
            }
            
            // Sync revenue forecast
            $this->info('Syncing revenue forecast...');
            $revenueResponse = Http::timeout(30)->post("{$analyticsEngineUrl}/api/analytics/forecast/revenue", ['period' => 'monthly']);
            if ($revenueResponse->successful()) {
                $data = $revenueResponse->json();
                RevenueForecast::create([
                    'forecast_date' => now(),
                    'period' => 'monthly',
                    'predictions' => $data['predictions'],
                    'confidence_intervals' => $data['confidence_intervals'] ?? null,
                    'generated_at' => now(),
                ]);
                $this->info('Revenue forecast synced successfully');
            }
            
            // Sync customer predictions
            $this->info('Syncing customer predictions...');
            $customerResponse = Http::timeout(30)->get("{$analyticsEngineUrl}/api/analytics/customers/predictions");
            if ($customerResponse->successful()) {
                $predictions = $customerResponse->json();
                foreach ($predictions as $pred) {
                    CustomerPrediction::updateOrCreate(
                        ['user_id' => $pred['user_id']],
                        [
                            'booking_likelihood' => $pred['booking_likelihood'],
                            'churn_probability' => $pred['churn_probability'],
                            'predicted_lifetime_value' => $pred['predicted_lifetime_value'],
                            'predicted_next_purchase_days' => $pred['predicted_next_purchase_days'],
                            'predicted_at' => now(),
                        ]
                    );
                }
                $this->info('Customer predictions synced successfully');
            }
            
            // Sync insights
            $this->info('Syncing insights...');
            $insightsResponse = Http::timeout(30)->get("{$analyticsEngineUrl}/api/analytics/insights");
            if ($insightsResponse->successful()) {
                $insights = $insightsResponse->json();
                foreach ($insights as $insight) {
                    AnalyticsInsight::create([
                        'insight_type' => $insight['insight_type'],
                        'insight_text' => $insight['insight_text'],
                        'metrics' => $insight['metrics'],
                        'impact_score' => $insight['impact_score'],
                        'severity' => $insight['severity'],
                        'recommendations' => $insight['recommendations'],
                        'insight_date' => now(),
                    ]);
                }
                $this->info('Insights synced successfully');
            }
            
            // Sync geographic data
            $this->info('Syncing geographic data...');
            $geoResponse = Http::timeout(30)->get("{$analyticsEngineUrl}/api/analytics/geographic");
            if ($geoResponse->successful()) {
                $geoData = $geoResponse->json();
                foreach ($geoData as $geo) {
                    GeographicAnalytic::updateOrCreate(
                        [
                            'destination_id' => $geo['destination_id'],
                            'analytics_date' => now()->toDateString()
                        ],
                        [
                            'latitude' => $geo['latitude'],
                            'longitude' => $geo['longitude'],
                            'booking_count' => $geo['booking_count'],
                            'total_revenue' => $geo['total_revenue'],
                            'avg_booking_value' => $geo['avg_booking_value'],
                            'heat_data' => $geo['heat_data'] ?? null,
                        ]
                    );
                }
                $this->info('Geographic data synced successfully');
            }
            
            $this->info('All analytics data synced successfully');
            return Command::SUCCESS;
            
        } catch (\Exception $e) {
            $this->error('Error syncing analytics: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}
