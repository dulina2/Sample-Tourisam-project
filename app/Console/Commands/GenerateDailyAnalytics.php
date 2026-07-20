<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\AnalyticsMetric;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Carbon\Carbon;

class GenerateDailyAnalytics extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'analytics:generate-daily {date? : The date to generate analytics for (Y-m-d format)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate daily analytics metrics';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $date = $this->argument('date') 
            ? Carbon::parse($this->argument('date')) 
            : Carbon::yesterday();
        
        $this->info("Generating analytics for date: {$date->toDateString()}");
        
        try {
            // Get booking data for the date
            $bookings = Booking::whereDate('created_at', $date)
                ->select([
                    DB::raw('COUNT(*) as total_bookings'),
                    DB::raw('SUM(total_amount) as total_revenue'),
                    DB::raw('COUNT(DISTINCT user_id) as unique_visitors'),
                    DB::raw('SUM(CASE WHEN status = "confirmed" THEN 1 ELSE 0 END) as confirmed_bookings'),
                    DB::raw('SUM(CASE WHEN status = "pending" THEN 1 ELSE 0 END) as pending_bookings'),
                    DB::raw('SUM(CASE WHEN status = "cancelled" THEN 1 ELSE 0 END) as cancelled_bookings'),
                    DB::raw('SUM(CASE WHEN status = "completed" THEN 1 ELSE 0 END) as completed_bookings'),
                ])
                ->first();
            
            $totalBookings = $bookings->total_bookings ?? 0;
            $totalRevenue = $bookings->total_revenue ?? 0;
            $uniqueVisitors = $bookings->unique_visitors ?? 0;
            
            $conversionCount = $bookings->confirmed_bookings ?? 0;
            $conversionRate = $uniqueVisitors > 0 ? ($conversionCount / $uniqueVisitors) * 100 : 0;
            $avgOrderValue = $totalBookings > 0 ? $totalRevenue / $totalBookings : 0;
            
            // Get metrics by category
            $categoryMetrics = Booking::whereDate('created_at', $date)
                ->where('status', 'confirmed')
                ->join('packages', 'bookings.package_id', '=', 'packages.id')
                ->leftJoin('categories', 'packages.category_id', '=', 'categories.id')
                ->select('categories.name as category', DB::raw('COUNT(bookings.id) as bookings'), DB::raw('SUM(bookings.total_amount) as revenue'))
                ->groupBy('categories.name')
                ->get()
                ->map(function ($item) {
                    return [
                        'category' => $item->category ?? 'Uncategorized',
                        'bookings' => $item->bookings,
                        'revenue' => (float) $item->revenue
                    ];
                });
            
            // Get metrics by destination
            $destinationMetrics = Booking::whereDate('created_at', $date)
                ->where('status', 'confirmed')
                ->join('packages', 'bookings.package_id', '=', 'packages.id')
                ->join('destinations', 'packages.destination_id', '=', 'destinations.id')
                ->select('destinations.name as destination', DB::raw('COUNT(bookings.id) as bookings'), DB::raw('SUM(bookings.total_amount) as revenue'))
                ->groupBy('destinations.name')
                ->get()
                ->map(function ($item) {
                    return [
                        'destination' => $item->destination,
                        'bookings' => $item->bookings,
                        'revenue' => (float) $item->revenue
                    ];
                });
            
            // Get metrics by vendor
            $vendorMetrics = Booking::whereDate('created_at', $date)
                ->where('status', 'confirmed')
                ->join('packages', 'bookings.package_id', '=', 'packages.id')
                ->join('users', 'packages.vendor_id', '=', 'users.id')
                ->select('users.id as vendor_id', 'users.name as vendor_name', DB::raw('COUNT(bookings.id) as bookings'), DB::raw('SUM(bookings.total_amount) as revenue'))
                ->groupBy('users.id', 'users.name')
                ->get()
                ->map(function ($item) {
                    return [
                        'vendor_id' => $item->vendor_id,
                        'vendor_name' => $item->vendor_name,
                        'bookings' => $item->bookings,
                        'revenue' => (float) $item->revenue
                    ];
                });
            
            // Create or update analytics metric
            $metric = AnalyticsMetric::updateOrCreate(
                ['date' => $date->toDateString()],
                [
                    'total_bookings' => $totalBookings,
                    'total_revenue' => $totalRevenue,
                    'unique_visitors' => $uniqueVisitors,
                    'conversion_count' => $conversionCount,
                    'conversion_rate' => round($conversionRate, 2),
                    'avg_order_value' => round($avgOrderValue, 2),
                    'confirmed_bookings' => $bookings->confirmed_bookings ?? 0,
                    'pending_bookings' => $bookings->pending_bookings ?? 0,
                    'cancelled_bookings' => $bookings->cancelled_bookings ?? 0,
                    'completed_bookings' => $bookings->completed_bookings ?? 0,
                    'metrics_by_category' => $categoryMetrics,
                    'metrics_by_destination' => $destinationMetrics,
                    'metrics_by_vendor' => $vendorMetrics,
                ]
            );
            
            $this->info("Analytics generated successfully for {$date->toDateString()}");
            $this->table(
                ['Metric', 'Value'],
                [
                    ['Total Bookings', $totalBookings],
                    ['Total Revenue', '$' . number_format($totalRevenue, 2)],
                    ['Unique Visitors', $uniqueVisitors],
                    ['Conversion Rate', $conversionRate . '%'],
                    ['Avg Order Value', '$' . number_format($avgOrderValue, 2)],
                ]
            );
            
            return Command::SUCCESS;
            
        } catch (\Exception $e) {
            $this->error("Error generating analytics: {$e->getMessage()}");
            return Command::FAILURE;
        }
    }
}
