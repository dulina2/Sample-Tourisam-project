<?php

namespace App\Http\Controllers\Analytics;

use App\Http\Controllers\Controller;
use App\Models\AnalyticsMetric;
use App\Models\DemandForecast;
use App\Models\CustomerPrediction;
use App\Models\RevenueForecast;
use App\Models\AnalyticsInsight;
use App\Models\GeographicAnalytic;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Carbon\Carbon;

class AnalyticsController extends Controller
{
    protected $analyticsEngineUrl;
    
    public function __construct()
    {
        $this->analyticsEngineUrl = env('ANALYTICS_ENGINE_URL', 'http://localhost:8001');
    }
    
    /**
     * Display the analytics dashboard
     */
    public function dashboard()
    {
        return view('analytics.dashboard');
    }
    
    /**
     * Get dashboard KPIs
     */
    public function getDashboardKPIs(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::now()->subDays(30)->toDateString());
        $endDate = $request->input('end_date', Carbon::now()->toDateString());
        
        $cacheKey = "analytics:kpis:{$startDate}:{$endDate}";
        
        return Cache::remember($cacheKey, 300, function() use ($startDate, $endDate) {
            $metrics = AnalyticsMetric::dateRange($startDate, $endDate)->get();
            
            $totalBookings = $metrics->sum('total_bookings');
            $totalRevenue = $metrics->sum('total_revenue');
            $totalVisitors = $metrics->sum('unique_visitors');
            $totalConversions = $metrics->sum('conversion_count');
            
            $conversionRate = $totalVisitors > 0 ? ($totalConversions / $totalVisitors) * 100 : 0;
            $avgOrderValue = $totalBookings > 0 ? $totalRevenue / $totalBookings : 0;
            
            // Get previous period for comparison
            $prevStartDate = Carbon::parse($startDate)->subDays(Carbon::parse($endDate)->diffInDays($startDate) + 1)->toDateString();
            $prevEndDate = Carbon::parse($startDate)->subDay()->toDateString();
            
            $prevMetrics = AnalyticsMetric::dateRange($prevStartDate, $prevEndDate)->get();
            $prevBookings = $prevMetrics->sum('total_bookings');
            $prevRevenue = $prevMetrics->sum('total_revenue');
            
            $bookingGrowth = $prevBookings > 0 ? (($totalBookings - $prevBookings) / $prevBookings) * 100 : 0;
            $revenueGrowth = $prevRevenue > 0 ? (($totalRevenue - $prevRevenue) / $prevRevenue) * 100 : 0;
            
            return response()->json([
                'total_bookings' => $totalBookings,
                'total_revenue' => $totalRevenue,
                'conversion_rate' => round($conversionRate, 2),
                'avg_order_value' => round($avgOrderValue, 2),
                'booking_growth' => round($bookingGrowth, 2),
                'revenue_growth' => round($revenueGrowth, 2),
                'confirmed_bookings' => $metrics->sum('confirmed_bookings'),
                'pending_bookings' => $metrics->sum('pending_bookings'),
                'cancelled_bookings' => $metrics->sum('cancelled_bookings'),
                'completed_bookings' => $metrics->sum('completed_bookings'),
            ]);
        });
    }
    
    /**
     * Get booking trends over time
     */
    public function getBookingTrends(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::now()->subDays(30)->toDateString());
        $endDate = $request->input('end_date', Carbon::now()->toDateString());
        
        $cacheKey = "analytics:booking_trends:{$startDate}:{$endDate}";
        
        return Cache::remember($cacheKey, 300, function() use ($startDate, $endDate) {
            $metrics = AnalyticsMetric::dateRange($startDate, $endDate)
                ->orderBy('date')
                ->get();
            
            $data = $metrics->map(function($metric) {
                return [
                    'date' => $metric->date->format('Y-m-d'),
                    'bookings' => $metric->total_bookings,
                    'revenue' => $metric->total_revenue,
                    'confirmed' => $metric->confirmed_bookings,
                    'pending' => $metric->pending_bookings,
                    'cancelled' => $metric->cancelled_bookings,
                ];
            });
            
            return response()->json($data);
        });
    }
    
    /**
     * Get demand forecast
     */
    public function getDemandForecast(Request $request)
    {
        $days = $request->input('days', 90);
        
        // Try to get from database first
        $forecast = DemandForecast::forPeriod($days)->latestForecast()->first();
        
        if ($forecast && $forecast->generated_at->gt(now()->subHours(24))) {
            return response()->json($forecast);
        }
        
        // Fetch from analytics engine
        try {
            $response = Http::timeout(30)->post("{$this->analyticsEngineUrl}/api/analytics/forecast/demand", [
                'days' => $days
            ]);
            
            if ($response->successful()) {
                $data = $response->json();
                
                // Save to database
                DemandForecast::create([
                    'forecast_date' => now(),
                    'forecast_days' => $days,
                    'predictions' => $data['predictions'],
                    'confidence_intervals' => $data['confidence_intervals'] ?? null,
                    'mape' => $data['mape'],
                    'peak_periods' => $data['peak_periods'] ?? null,
                    'pricing_recommendations' => $data['pricing_recommendations'] ?? null,
                    'generated_at' => now(),
                ]);
                
                return response()->json($data);
            }
        } catch (\Exception $e) {
            // Return cached forecast if available
            if ($forecast) {
                return response()->json($forecast);
            }
        }
        
        return response()->json(['error' => 'Unable to generate forecast'], 500);
    }
    
    /**
     * Get revenue forecast
     */
    public function getRevenueForecast(Request $request)
    {
        $period = $request->input('period', 'monthly');
        
        // Try to get from database first
        $forecast = RevenueForecast::forPeriod($period)->latestForecast()->first();
        
        if ($forecast && $forecast->generated_at->gt(now()->subHours(24))) {
            return response()->json($forecast);
        }
        
        // Fetch from analytics engine
        try {
            $response = Http::timeout(30)->post("{$this->analyticsEngineUrl}/api/analytics/forecast/revenue", [
                'period' => $period
            ]);
            
            if ($response->successful()) {
                $data = $response->json();
                
                // Save to database
                RevenueForecast::create([
                    'forecast_date' => now(),
                    'period' => $period,
                    'predictions' => $data['predictions'],
                    'confidence_intervals' => $data['confidence_intervals'] ?? null,
                    'generated_at' => now(),
                ]);
                
                return response()->json($data);
            }
        } catch (\Exception $e) {
            if ($forecast) {
                return response()->json($forecast);
            }
        }
        
        return response()->json(['error' => 'Unable to generate forecast'], 500);
    }
    
    /**
     * Get customer predictions
     */
    public function getCustomerPredictions(Request $request)
    {
        $limit = $request->input('limit', 50);
        $likelihood = $request->input('likelihood');
        $churnRisk = $request->input('churn_risk');
        
        $query = CustomerPrediction::with('user');
        
        if ($likelihood === 'high') {
            $query->highLikelihood();
        }
        
        if ($churnRisk === 'high') {
            $query->highChurnRisk();
        }
        
        $predictions = $query->orderBy('predicted_at', 'desc')
            ->limit($limit)
            ->get();
        
        return response()->json($predictions);
    }
    
    /**
     * Get analytics insights
     */
    public function getInsights(Request $request)
    {
        $severity = $request->input('severity');
        $type = $request->input('type');
        $unreadOnly = $request->input('unread_only', false);
        
        $query = AnalyticsInsight::recent(30);
        
        if ($severity) {
            $query->bySeverity($severity);
        }
        
        if ($type) {
            $query->byType($type);
        }
        
        if ($unreadOnly) {
            $query->unread();
        }
        
        $insights = $query->orderBy('insight_date', 'desc')
            ->orderBy('severity', 'desc')
            ->get();
        
        return response()->json($insights);
    }
    
    /**
     * Mark insight as read
     */
    public function markInsightRead($id)
    {
        $insight = AnalyticsInsight::findOrFail($id);
        $insight->is_read = true;
        $insight->save();
        
        return response()->json(['message' => 'Insight marked as read']);
    }
    
    /**
     * Get geographic analytics
     */
    public function getGeographicAnalytics(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::now()->subDays(30)->toDateString());
        $endDate = $request->input('end_date', Carbon::now()->toDateString());
        
        $cacheKey = "analytics:geographic:{$startDate}:{$endDate}";
        
        return Cache::remember($cacheKey, 600, function() use ($startDate, $endDate) {
            $geoData = GeographicAnalytic::with('destination')
                ->dateRange($startDate, $endDate)
                ->popularDestinations(20)
                ->get();
            
            return response()->json($geoData);
        });
    }
    
    /**
     * Get package performance
     */
    public function getPackagePerformance(Request $request)
    {
        $days = $request->input('days', 30);
        
        try {
            $response = Http::timeout(30)->get("{$this->analyticsEngineUrl}/api/analytics/packages/performance", [
                'days' => $days
            ]);
            
            if ($response->successful()) {
                return response()->json($response->json());
            }
        } catch (\Exception $e) {
            // Return error
        }
        
        return response()->json(['error' => 'Unable to fetch package performance'], 500);
    }
    
    /**
     * Get destination performance
     */
    public function getDestinationPerformance(Request $request)
    {
        $days = $request->input('days', 30);
        
        try {
            $response = Http::timeout(30)->get("{$this->analyticsEngineUrl}/api/analytics/destinations/performance", [
                'days' => $days
            ]);
            
            if ($response->successful()) {
                return response()->json($response->json());
            }
        } catch (\Exception $e) {
            // Return error
        }
        
        return response()->json(['error' => 'Unable to fetch destination performance'], 500);
    }
    
    /**
     * Get category breakdown
     */
    public function getCategoryBreakdown(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::now()->subDays(30)->toDateString());
        $endDate = $request->input('end_date', Carbon::now()->toDateString());
        
        $cacheKey = "analytics:category_breakdown:{$startDate}:{$endDate}";
        
        return Cache::remember($cacheKey, 300, function() use ($startDate, $endDate) {
            $metrics = AnalyticsMetric::dateRange($startDate, $endDate)->get();
            
            $categoryData = [];
            foreach ($metrics as $metric) {
                if ($metric->metrics_by_category) {
                    foreach ($metric->metrics_by_category as $category) {
                        $categoryName = $category['category'] ?? 'Unknown';
                        if (!isset($categoryData[$categoryName])) {
                            $categoryData[$categoryName] = [
                                'category' => $categoryName,
                                'bookings' => 0,
                                'revenue' => 0
                            ];
                        }
                        $categoryData[$categoryName]['bookings'] += $category['bookings'] ?? 0;
                        $categoryData[$categoryName]['revenue'] += $category['revenue'] ?? 0;
                    }
                }
            }
            
            return response()->json(array_values($categoryData));
        });
    }
    
    /**
     * Retrain models
     */
    public function retrainModels()
    {
        try {
            $response = Http::timeout(120)->post("{$this->analyticsEngineUrl}/api/analytics/retrain");
            
            if ($response->successful()) {
                return response()->json(['message' => 'Model retraining initiated']);
            }
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to initiate retraining'], 500);
        }
        
        return response()->json(['error' => 'Failed to initiate retraining'], 500);
    }
    
    /**
     * Store analytics metrics (called from Python engine)
     */
    public function storeMetrics(Request $request)
    {
        $validated = $request->validate([
            'date' => 'required|date',
            'total_bookings' => 'required|integer',
            'total_revenue' => 'required|numeric',
            'unique_visitors' => 'required|integer',
            'conversion_count' => 'required|integer',
            'conversion_rate' => 'required|numeric',
            'avg_order_value' => 'required|numeric',
            'confirmed_bookings' => 'required|integer',
            'pending_bookings' => 'required|integer',
            'cancelled_bookings' => 'required|integer',
            'completed_bookings' => 'required|integer',
            'metrics_by_category' => 'nullable|array',
            'metrics_by_destination' => 'nullable|array',
            'metrics_by_vendor' => 'nullable|array',
        ]);
        
        $metric = AnalyticsMetric::updateOrCreate(
            ['date' => $validated['date']],
            $validated
        );
        
        return response()->json($metric);
    }
}
