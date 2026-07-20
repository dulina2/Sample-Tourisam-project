<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SearchAnalytics;
use App\Models\SearchLog;
use App\Models\Package;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SearchAnalyticsController extends Controller
{
    /**
     * Display search analytics dashboard.
     */
    public function index()
    {
        // Get overview statistics
        $totalSearches = SearchLog::count();
        $uniqueSearchTerms = SearchAnalytics::count();
        $zeroResultSearches = SearchAnalytics::sum('zero_result_count');
        $averageResults = SearchLog::avg('results_count');

        // Get popular search terms
        $popularSearches = SearchAnalytics::orderBy('search_count', 'desc')
            ->limit(20)
            ->get();

        // Get zero-result searches (gaps in inventory)
        $zeroResultSearchesList = SearchAnalytics::where('zero_result_count', '>', 0)
            ->orderBy('zero_result_count', 'desc')
            ->limit(20)
            ->get();

        // Get high-conversion searches
        $highConversionSearches = SearchAnalytics::where('conversion_rate', '>', 0)
            ->orderBy('conversion_rate', 'desc')
            ->limit(20)
            ->get();

        // Get recent search logs
        $recentSearches = SearchLog::with('user')
            ->orderBy('searched_at', 'desc')
            ->limit(50)
            ->get();

        // Search trends over time (last 30 days)
        $searchTrends = SearchLog::select(
            DB::raw('DATE(searched_at) as date'),
            DB::raw('COUNT(*) as count'),
            DB::raw('AVG(results_count) as avg_results')
        )
            ->where('searched_at', '>=', now()->subDays(30))
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        // Top destinations searched
        $topDestinations = SearchLog::selectRaw('JSON_UNQUOTE(JSON_EXTRACT(applied_filters, "$.location")) as location, COUNT(*) as count')
            ->whereNotNull('applied_filters')
            ->whereRaw('JSON_EXTRACT(applied_filters, "$.location") IS NOT NULL')
            ->groupBy('location')
            ->orderBy('count', 'desc')
            ->limit(10)
            ->get();

        // Popular price ranges
        $popularPriceRanges = SearchLog::selectRaw('
            CASE
                WHEN JSON_EXTRACT(applied_filters, "$.max_price") <= 100 THEN "Under $100"
                WHEN JSON_EXTRACT(applied_filters, "$.max_price") <= 300 THEN "$100 - $300"
                WHEN JSON_EXTRACT(applied_filters, "$.max_price") <= 500 THEN "$300 - $500"
                WHEN JSON_EXTRACT(applied_filters, "$.max_price") <= 1000 THEN "$500 - $1000"
                ELSE "$1000+"
            END as price_range,
            COUNT(*) as count
        ')
            ->whereNotNull('applied_filters')
            ->whereRaw('JSON_EXTRACT(applied_filters, "$.max_price") IS NOT NULL')
            ->groupBy('price_range')
            ->orderBy('count', 'desc')
            ->get();

        // Popular trip durations
        $popularDurations = SearchLog::selectRaw('JSON_UNQUOTE(JSON_EXTRACT(applied_filters, "$.duration")) as duration, COUNT(*) as count')
            ->whereNotNull('applied_filters')
            ->whereRaw('JSON_EXTRACT(applied_filters, "$.duration") IS NOT NULL')
            ->groupBy('duration')
            ->orderBy('count', 'desc')
            ->limit(10)
            ->get();

        // Popular activities
        $popularActivities = SearchLog::selectRaw('JSON_UNQUOTE(JSON_EXTRACT(applied_filters, "$.activities")) as activities, COUNT(*) as count')
            ->whereNotNull('applied_filters')
            ->whereRaw('JSON_EXTRACT(applied_filters, "$.activities") IS NOT NULL')
            ->groupBy('activities')
            ->orderBy('count', 'desc')
            ->limit(10)
            ->get();

        return view('admin.search-analytics.index', compact(
            'totalSearches',
            'uniqueSearchTerms',
            'zeroResultSearches',
            'averageResults',
            'popularSearches',
            'zeroResultSearchesList',
            'highConversionSearches',
            'recentSearches',
            'searchTrends',
            'topDestinations',
            'popularPriceRanges',
            'popularDurations',
            'popularActivities'
        ));
    }

    /**
     * Display detailed analytics for a specific search term.
     */
    public function show($id)
    {
        $analytics = SearchAnalytics::findOrFail($id);
        $searchTerm = $analytics->search_term;

        // Get all search logs for this term
        $searchLogs = SearchLog::where('query', 'like', '%' . $searchTerm . '%')
            ->with('user')
            ->orderBy('searched_at', 'desc')
            ->paginate(50);

        // Get packages that match this search
        $matchingPackages = Package::published()
            ->where('title', 'like', '%' . $searchTerm . '%')
            ->orWhere('description', 'like', '%' . $searchTerm . '%')
            ->with(['destination', 'primaryImage'])
            ->limit(10)
            ->get();

        return view('admin.search-analytics.show', compact(
            'analytics',
            'searchLogs',
            'matchingPackages'
        ));
    }

    /**
     * Export search analytics data.
     */
    public function export(Request $request)
    {
        $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'format' => 'required|in:csv,xlsx',
        ]);

        $query = SearchAnalytics::query();

        if ($request->start_date) {
            $query->where('last_searched_at', '>=', $request->start_date);
        }
        if ($request->end_date) {
            $query->where('last_searched_at', '<=', $request->end_date);
        }

        $analytics = $query->get();

        if ($request->format === 'csv') {
            $headers = [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => 'attachment; filename="search-analytics.csv"',
            ];

            $callback = function () use ($analytics) {
                $file = fopen('php://output', 'w');
                fputcsv($file, ['Search Term', 'Search Count', 'Zero Result Count', 'Click Count', 'Booking Count', 'Conversion Rate', 'Last Searched']);

                foreach ($analytics as $item) {
                    fputcsv($file, [
                        $item->search_term,
                        $item->search_count,
                        $item->zero_result_count,
                        $item->click_count,
                        $item->booking_count,
                        $item->conversion_rate,
                        $item->last_searched_at,
                    ]);
                }

                fclose($file);
            };

            return response()->stream($callback, 200, $headers);
        }

        // For Excel, you would use a package like maatwebsite/excel
        return redirect()->back()->with('error', 'Excel export not implemented yet');
    }

    /**
     * Get AI-driven search suggestions based on trends.
     */
    public function getAISuggestions()
    {
        // Analyze zero-result searches to suggest new packages
        $zeroResultSearches = SearchAnalytics::where('zero_result_count', '>', 5)
            ->orderBy('zero_result_count', 'desc')
            ->limit(10)
            ->get();

        // Analyze high-conversion searches to suggest promotions
        $highConversionSearches = SearchAnalytics::where('conversion_rate', '>', 10)
            ->orderBy('conversion_rate', 'desc')
            ->limit(10)
            ->get();

        // Analyze trending searches (recent spike in searches)
        $trendingSearches = SearchAnalytics::where('last_searched_at', '>=', now()->subDays(7))
            ->orderBy('search_count', 'desc')
            ->limit(10)
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'inventory_gaps' => $zeroResultSearches,
                'promotion_opportunities' => $highConversionSearches,
                'trending_searches' => $trendingSearches,
            ],
        ]);
    }

    /**
     * Clear search analytics data.
     */
    public function clearData(Request $request)
    {
        $request->validate([
            'type' => 'required|in:logs,analytics,all',
            'days' => 'nullable|integer|min:1',
        ]);

        if ($request->type === 'logs' || $request->type === 'all') {
            $query = SearchLog::query();
            if ($request->days) {
                $query->where('searched_at', '<', now()->subDays($request->days));
            }
            $query->delete();
        }

        if ($request->type === 'analytics' || $request->type === 'all') {
            $query = SearchAnalytics::query();
            if ($request->days) {
                $query->where('last_searched_at', '<', now()->subDays($request->days));
            }
            $query->delete();
        }

        return redirect()->back()->with('success', 'Search analytics data cleared successfully');
    }
}
