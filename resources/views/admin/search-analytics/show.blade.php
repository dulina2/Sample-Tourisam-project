@extends('layouts.app')

@section('title', 'Search Analytics Details')

@section('content')
<div class="min-h-screen bg-gray-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Breadcrumb -->
        <div class="mb-8">
            <a href="{{ route('admin.search-analytics.index') }}" class="text-blue-600 hover:text-blue-800">
                ← Back to Analytics
            </a>
        </div>

        <!-- Search Term Header -->
        <div class="bg-white rounded-lg shadow p-6 mb-8">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">{{ $analytics->search_term }}</h1>
                    <p class="text-gray-600 mt-1">Last searched: {{ $analytics->last_searched_at ? $analytics->last_searched_at->diffForHumans() : 'Never' }}</p>
                </div>
                <div class="flex gap-3">
                    <button onclick="exportData('csv')" class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50">
                        Export Details
                    </button>
                </div>
            </div>
        </div>

        <!-- Stats Grid -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="bg-white rounded-lg shadow p-6">
                <p class="text-sm font-medium text-gray-600">Total Searches</p>
                <p class="text-3xl font-bold text-gray-900 mt-2">{{ number_format($analytics->search_count) }}</p>
            </div>

            <div class="bg-white rounded-lg shadow p-6">
                <p class="text-sm font-medium text-gray-600">Zero Results</p>
                <p class="text-3xl font-bold text-red-600 mt-2">{{ number_format($analytics->zero_result_count) }}</p>
            </div>

            <div class="bg-white rounded-lg shadow p-6">
                <p class="text-sm font-medium text-gray-600">Clicks</p>
                <p class="text-3xl font-bold text-blue-600 mt-2">{{ number_format($analytics->click_count) }}</p>
            </div>

            <div class="bg-white rounded-lg shadow p-6">
                <p class="text-sm font-medium text-gray-600">Bookings</p>
                <p class="text-3xl font-bold text-green-600 mt-2">{{ number_format($analytics->booking_count) }}</p>
            </div>
        </div>

        <!-- Conversion Rate -->
        <div class="bg-white rounded-lg shadow p-6 mb-8">
            <h2 class="text-lg font-semibold text-gray-900 mb-4">Conversion Rate</h2>
            <div class="flex items-center gap-4">
                <div class="flex-1 bg-gray-200 rounded-full h-4">
                    <div class="bg-green-600 h-4 rounded-full transition-all duration-500" style="width: {{ min(100, $analytics->conversion_rate) }}%"></div>
                </div>
                <span class="text-2xl font-bold text-gray-900">{{ number_format($analytics->conversion_rate, 2) }}%</span>
            </div>
            <p class="text-sm text-gray-500 mt-2">
                {{ $analytics->click_count > 0 ? number_format(($analytics->booking_count / $analytics->click_count) * 100, 2) : 0 }}% of clicks resulted in bookings
            </p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Search Logs -->
            <div class="bg-white rounded-lg shadow">
                <div class="p-6 border-b">
                    <h2 class="text-lg font-semibold text-gray-900">Search History</h2>
                    <p class="text-sm text-gray-500 mt-1">Recent searches for this term</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">User</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Results</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Time</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @foreach($searchLogs as $log)
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $log->user?->name ?? 'Guest' }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $log->results_count }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $log->searched_at->diffForHumans() }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if($searchLogs->hasMorePages())
                <div class="p-4 border-t">
                    {{ $searchLogs->appends(['search' => $analytics->search_term])->links() }}
                </div>
                @endif
            </div>

            <!-- Matching Packages -->
            <div class="bg-white rounded-lg shadow">
                <div class="p-6 border-b">
                    <h2 class="text-lg font-semibold text-gray-900">Matching Packages</h2>
                    <p class="text-sm text-gray-500 mt-1">Packages that match this search term</p>
                </div>
                <div class="p-6 space-y-4">
                    @if($matchingPackages->count() > 0)
                    @foreach($matchingPackages as $package)
                    <div class="flex items-center gap-4 p-4 border rounded-lg hover:bg-gray-50 cursor-pointer" onclick="window.location.href='/packages/{{ $package->id }}'">
                        <img src="{{ $package->primary_image?->image_url ?? '/placeholder.jpg' }}" alt="{{ $package->title }}" class="w-16 h-16 object-cover rounded">
                        <div class="flex-1">
                            <h3 class="font-medium text-gray-900">{{ $package->title }}</h3>
                            <p class="text-sm text-gray-500">{{ $package->destination?->name ?? '' }}</p>
                        </div>
                        <div class="text-right">
                            <p class="font-bold text-gray-900">${{ $package->display_price }}</p>
                            <p class="text-sm text-gray-500">{{ $package->duration_days }} days</p>
                        </div>
                    </div>
                    @endforeach
                    @else
                    <div class="text-center py-8">
                        <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <p class="mt-2 text-sm text-gray-500">No packages match this search term</p>
                        <p class="text-sm text-red-600 mt-1">Consider adding packages for this search</p>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Popular Filters -->
        @if($analytics->popular_filters)
        <div class="bg-white rounded-lg shadow mt-8">
            <div class="p-6 border-b">
                <h2 class="text-lg font-semibold text-gray-900">Popular Filters Used</h2>
            </div>
            <div class="p-6">
                <div class="flex flex-wrap gap-2">
                    @foreach($analytics->popular_filters as $filter => $value)
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-blue-100 text-blue-800">
                        {{ $filter }}: {{ is_array($value) ? implode(', ', $value) : $value }}
                    </span>
                    @endforeach
                </div>
            </div>
        </div>
        @endif
    </div>
</div>

@push('scripts')
<script>
    function exportData(format) {
        window.location.href = `{{ route('admin.search-analytics.export') }}?format=${format}&search_term={{ $analytics->search_term }}`;
    }
</script>
@endpush
