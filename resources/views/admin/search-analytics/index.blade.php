@extends('layouts.app')

@section('title', 'Search Analytics')

@section('content')
<div class="min-h-screen bg-gray-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="flex items-center justify-between mb-8">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Search Analytics</h1>
                <p class="text-gray-600 mt-1">Track search performance and user behavior</p>
            </div>
            <div class="flex gap-3">
                <button onclick="exportData('csv')" class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50">
                    Export CSV
                </button>
                <button onclick="getAISuggestions()" class="px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-medium hover:bg-blue-700">
                    AI Insights
                </button>
            </div>
        </div>

        <!-- Overview Stats -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">Total Searches</p>
                        <p class="text-3xl font-bold text-gray-900 mt-2">{{ number_format($totalSearches) }}</p>
                    </div>
                    <div class="p-3 bg-blue-100 rounded-full">
                        <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">Unique Terms</p>
                        <p class="text-3xl font-bold text-gray-900 mt-2">{{ number_format($uniqueSearchTerms) }}</p>
                    </div>
                    <div class="p-3 bg-green-100 rounded-full">
                        <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">Zero Results</p>
                        <p class="text-3xl font-bold text-red-600 mt-2">{{ number_format($zeroResultSearches) }}</p>
                    </div>
                    <div class="p-3 bg-red-100 rounded-full">
                        <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-600">Avg Results</p>
                        <p class="text-3xl font-bold text-gray-900 mt-2">{{ number_format($averageResults, 1) }}</p>
                    </div>
                    <div class="p-3 bg-purple-100 rounded-full">
                        <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                        </svg>
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts and Tables Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
            <!-- Popular Searches -->
            <div class="bg-white rounded-lg shadow">
                <div class="p-6 border-b">
                    <h2 class="text-lg font-semibold text-gray-900">Popular Search Terms</h2>
                </div>
                <div class="p-6">
                    <div class="space-y-4">
                        @foreach($popularSearches as $search)
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="font-medium text-gray-900">{{ $search->search_term }}</p>
                                <p class="text-sm text-gray-500">{{ $search->search_count }} searches</p>
                            </div>
                            <div class="flex items-center gap-4">
                                <div class="w-32 bg-gray-200 rounded-full h-2">
                                    <div class="bg-blue-600 h-2 rounded-full" style="width: {{ min(100, ($search->search_count / $popularSearches->first()->search_count) * 100) }}%"></div>
                                </div>
                                <a href="{{ route('admin.search-analytics.show', $search->id) }}" class="text-blue-600 hover:text-blue-800 text-sm">View Details</a>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Zero Result Searches (Inventory Gaps) -->
            <div class="bg-white rounded-lg shadow">
                <div class="p-6 border-b">
                    <h2 class="text-lg font-semibold text-gray-900">Inventory Gaps (Zero Results)</h2>
                    <p class="text-sm text-gray-500 mt-1">Searches with no results - consider adding packages</p>
                </div>
                <div class="p-6">
                    <div class="space-y-4">
                        @foreach($zeroResultSearchesList as $search)
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="font-medium text-gray-900">{{ $search->search_term }}</p>
                                <p class="text-sm text-red-600">{{ $search->zero_result_count }} times</p>
                            </div>
                            <div class="flex items-center gap-4">
                                <span class="px-2 py-1 bg-red-100 text-red-800 rounded text-xs">Gap</span>
                                <a href="{{ route('admin.search-analytics.show', $search->id) }}" class="text-blue-600 hover:text-blue-800 text-sm">View Details</a>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- High Conversion Searches -->
            <div class="bg-white rounded-lg shadow">
                <div class="p-6 border-b">
                    <h2 class="text-lg font-semibold text-gray-900">High Conversion Searches</h2>
                    <p class="text-sm text-gray-500 mt-1">Searches leading to bookings</p>
                </div>
                <div class="p-6">
                    <div class="space-y-4">
                        @foreach($highConversionSearches as $search)
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="font-medium text-gray-900">{{ $search->search_term }}</p>
                                <p class="text-sm text-gray-500">{{ $search->conversion_rate }}% conversion</p>
                            </div>
                            <div class="flex items-center gap-4">
                                <span class="px-2 py-1 bg-green-100 text-green-800 rounded text-xs">{{ $search->booking_count }} bookings</span>
                                <a href="{{ route('admin.search-analytics.show', $search->id) }}" class="text-blue-600 hover:text-blue-800 text-sm">View Details</a>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Top Destinations -->
            <div class="bg-white rounded-lg shadow">
                <div class="p-6 border-b">
                    <h2 class="text-lg font-semibold text-gray-900">Top Searched Destinations</h2>
                </div>
                <div class="p-6">
                    <div class="space-y-4">
                        @foreach($topDestinations as $destination)
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="font-medium text-gray-900">{{ $destination->location ?? 'Unknown' }}</p>
                                <p class="text-sm text-gray-500">{{ $destination->count }} searches</p>
                            </div>
                            <div class="w-32 bg-gray-200 rounded-full h-2">
                                <div class="bg-green-600 h-2 rounded-full" style="width: {{ min(100, ($destination->count / $topDestinations->first()->count) * 100) }}%"></div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <!-- Search Trends Chart -->
        <div class="bg-white rounded-lg shadow mb-8">
            <div class="p-6 border-b">
                <h2 class="text-lg font-semibold text-gray-900">Search Trends (Last 30 Days)</h2>
            </div>
            <div class="p-6">
                <div class="h-64" id="search-trends-chart"></div>
            </div>
        </div>

        <!-- Popular Filters -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
            <!-- Price Ranges -->
            <div class="bg-white rounded-lg shadow">
                <div class="p-6 border-b">
                    <h2 class="text-lg font-semibold text-gray-900">Popular Price Ranges</h2>
                </div>
                <div class="p-6">
                    <div class="space-y-3">
                        @foreach($popularPriceRanges as $range)
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-gray-700">{{ $range->price_range }}</span>
                            <span class="text-sm font-medium text-gray-900">{{ $range->count }}</span>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Durations -->
            <div class="bg-white rounded-lg shadow">
                <div class="p-6 border-b">
                    <h2 class="text-lg font-semibold text-gray-900">Popular Durations</h2>
                </div>
                <div class="p-6">
                    <div class="space-y-3">
                        @foreach($popularDurations as $duration)
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-gray-700">{{ $duration->duration }} days</span>
                            <span class="text-sm font-medium text-gray-900">{{ $duration->count }}</span>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Activities -->
            <div class="bg-white rounded-lg shadow">
                <div class="p-6 border-b">
                    <h2 class="text-lg font-semibold text-gray-900">Popular Activities</h2>
                </div>
                <div class="p-6">
                    <div class="space-y-3">
                        @foreach($popularActivities as $activity)
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-gray-700">{{ $activity->activities ?? 'Unknown' }}</span>
                            <span class="text-sm font-medium text-gray-900">{{ $activity->count }}</span>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Search Logs -->
        <div class="bg-white rounded-lg shadow">
            <div class="p-6 border-b flex items-center justify-between">
                <h2 class="text-lg font-semibold text-gray-900">Recent Searches</h2>
                <form method="POST" action="{{ route('admin.search-analytics.clear') }}" class="inline">
                    @csrf
                    <input type="hidden" name="type" value="logs">
                    <input type="hidden" name="days" value="30">
                    <button type="submit" class="text-sm text-red-600 hover:text-red-800" onclick="return confirm('Clear search logs older than 30 days?')">Clear Old Logs</button>
                </form>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Query</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">User</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Results</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Time</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($recentSearches as $log)
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $log->query }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $log->user?->name ?? 'Guest' }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $log->results_count }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $log->searched_at->diffForHumans() }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- AI Insights Modal -->
<div id="ai-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center">
    <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full mx-4 max-h-[80vh] overflow-y-auto">
        <div class="p-6 border-b flex items-center justify-between">
            <h2 class="text-xl font-semibold text-gray-900">AI-Driven Insights</h2>
            <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>
        </div>
        <div class="p-6" id="ai-content">
            <div class="flex items-center justify-center py-12">
                <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div>
            </div>
        </div>
    </div>
</div>

@push('scripts)
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    // Search Trends Chart
    const trendsCtx = document.getElementById('search-trends-chart').getContext('2d');
    new Chart(trendsCtx, {
        type: 'line',
        data: {
            labels: @json($searchTrends->pluck('date')),
            datasets: [{
                label: 'Search Count',
                data: @json($searchTrends->pluck('count')),
                borderColor: 'rgb(59, 130, 246)',
                backgroundColor: 'rgba(59, 130, 246, 0.1)',
                tension: 0.1,
                fill: true
            }, {
                label: 'Avg Results',
                data: @json($searchTrends->pluck('avg_results')),
                borderColor: 'rgb(16, 185, 129)',
                backgroundColor: 'rgba(16, 185, 129, 0.1)',
                tension: 0.1,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });

    // Export Data
    function exportData(format) {
        window.location.href = `{{ route('admin.search-analytics.export') }}?format=${format}`;
    }

    // Get AI Suggestions
    async function getAISuggestions() {
        document.getElementById('ai-modal').classList.remove('hidden');
        document.getElementById('ai-content').innerHTML = `
            <div class="flex items-center justify-center py-12">
                <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div>
            </div>
        `;

        try {
            const response = await fetch('{{ route('admin.search-analytics.ai-suggestions') }}');
            const data = await response.json();

            if (data.success) {
                document.getElementById('ai-content').innerHTML = `
                    <div class="space-y-6">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900 mb-3">📦 Inventory Gaps</h3>
                            <p class="text-sm text-gray-600 mb-3">Consider adding packages for these popular searches with no results:</p>
                            <div class="space-y-2">
                                ${data.data.inventory_gaps.map(item => `
                                    <div class="flex items-center justify-between p-3 bg-red-50 rounded-lg">
                                        <span class="font-medium text-gray-900">${item.search_term}</span>
                                        <span class="text-sm text-red-600">${item.zero_result_count} searches</span>
                                    </div>
                                `).join('')}
                            </div>
                        </div>

                        <div>
                            <h3 class="text-lg font-semibold text-gray-900 mb-3">🎯 Promotion Opportunities</h3>
                            <p class="text-sm text-gray-600 mb-3">High-converting searches to promote:</p>
                            <div class="space-y-2">
                                ${data.data.promotion_opportunities.map(item => `
                                    <div class="flex items-center justify-between p-3 bg-green-50 rounded-lg">
                                        <span class="font-medium text-gray-900">${item.search_term}</span>
                                        <span class="text-sm text-green-600">${item.conversion_rate}% conversion</span>
                                    </div>
                                `).join('')}
                            </div>
                        </div>

                        <div>
                            <h3 class="text-lg font-semibold text-gray-900 mb-3">📈 Trending Searches</h3>
                            <p class="text-sm text-gray-600 mb-3">Recently popular search terms:</p>
                            <div class="space-y-2">
                                ${data.data.trending_searches.map(item => `
                                    <div class="flex items-center justify-between p-3 bg-blue-50 rounded-lg">
                                        <span class="font-medium text-gray-900">${item.search_term}</span>
                                        <span class="text-sm text-blue-600">${item.search_count} searches</span>
                                    </div>
                                `).join('')}
                            </div>
                        </div>
                    </div>
                `;
            }
        } catch (error) {
            document.getElementById('ai-content').innerHTML = `
                <div class="text-center py-12">
                    <p class="text-red-600">Failed to load AI insights. Please try again.</p>
                </div>
            `;
        }
    }

    // Close Modal
    function closeModal() {
        document.getElementById('ai-modal').classList.add('hidden');
    }

    // Close modal on outside click
    document.getElementById('ai-modal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeModal();
        }
    });
</script>
@endpush
