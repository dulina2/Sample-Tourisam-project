<div class="bg-white rounded-lg shadow-md p-6">
    <!-- Header -->
    <div class="flex items-center justify-between mb-6">
        <h2 class="text-2xl font-bold text-gray-800">Review Analytics Dashboard</h2>
        
        <!-- Package Selector (for admins/vendors) -->
        @if(auth()->user()->hasRole('admin') || auth()->user()->hasRole('vendor'))
            <select wire:model="packageId" wire:change="loadAnalytics" class="px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                <option value="">All Packages</option>
                @foreach($packages as $package)
                    <option value="{{ $package->id }}">{{ $package->title }}</option>
                @endforeach
            </select>
        @endif
    </div>

    <!-- Period Selector -->
    <div class="mb-6">
        <div class="flex items-center space-x-2">
            <span class="text-gray-600 font-medium">Period:</span>
            @foreach([7, 30, 90, 365] as $days)
                <button wire:click="$set('selectedPeriod', {{ $days }})"
                        class="px-4 py-2 rounded-lg {{ (int)$selectedPeriod === $days ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                    {{ $days === 365 ? '1 Year' : $days . ' Days' }}
                </button>
            @endforeach
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <!-- Total Reviews -->
        <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-lg p-5 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-blue-100 text-sm">Total Reviews</p>
                    <p class="text-3xl font-bold">{{ $analytics['total_reviews'] ?? 0 }}</p>
                </div>
                <div class="bg-white/20 rounded-full p-3">
                    <svg class="w-8 h-8" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
            </div>
        </div>

        <!-- Average Rating -->
        <div class="bg-gradient-to-br from-yellow-500 to-yellow-600 rounded-lg p-5 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-yellow-100 text-sm">Average Rating</p>
                    <p class="text-3xl font-bold">{{ $analytics['average_rating'] ?? 0 }}/5</p>
                </div>
                <div class="bg-white/20 rounded-full p-3">
                    <svg class="w-8 h-8" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                    </svg>
                </div>
            </div>
        </div>

        <!-- Verified Reviews -->
        <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-lg p-5 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-green-100 text-sm">Verified Reviews</p>
                    <p class="text-3xl font-bold">{{ $analytics['verified_reviews'] ?? 0 }}</p>
                </div>
                <div class="bg-white/20 rounded-full p-3">
                    <svg class="w-8 h-8" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                    </svg>
                </div>
            </div>
        </div>

        <!-- Response Rate -->
        <div class="bg-gradient-to-br from-purple-500 to-purple-600 rounded-lg p-5 text-white">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-purple-100 text-sm">Response Rate</p>
                    <p class="text-3xl font-bold">{{ $analytics['response_metrics']['response_rate'] ?? 0 }}%</p>
                </div>
                <div class="bg-white/20 rounded-full p-3">
                    <svg class="w-8 h-8" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10c0 3.866-3.582 7-8 7a8.841 8.841 0 01-4.083-.98L2 17l1.338-3.123C2.493 12.767 2 11.434 2 10c0-3.866 3.582-7 8-7s8 3.134 8 7zM7 9H5v2h2V9zm8 0h-2v2h2V9zM9 9h2v2H9V9z" clip-rule="evenodd" />
                    </svg>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        <!-- Rating Trend Chart -->
        <div class="bg-gray-50 rounded-lg p-5">
            <h3 class="font-semibold text-gray-700 mb-4">Rating Trend Over Time</h3>
            @if(isset($analytics['rating_trend']) && count($analytics['rating_trend']) > 0)
                <div class="h-64 flex items-end justify-between space-x-1">
                    @foreach($analytics['rating_trend'] as $point)
                        <div class="flex-1 flex flex-col items-center">
                            <div class="w-full bg-blue-500 rounded-t transition-all hover:bg-blue-600" 
                                 style="height: {{ ($point['average_rating'] / 5) * 100 }}%"
                                 title="{{ $point['date'] }}: {{ $point['average_rating'] }}/5 ({{ $point['count'] }} reviews)">
                            </div>
                            <span class="text-xs text-gray-500 mt-1 transform -rotate-45 origin-left">{{ $point['date'] }}</span>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-gray-500 text-center py-8">No data available</p>
            @endif
        </div>

        <!-- Sentiment Distribution -->
        <div class="bg-gray-50 rounded-lg p-5">
            <h3 class="font-semibold text-gray-700 mb-4">Sentiment Distribution</h3>
            @if(isset($analytics['sentiment_distribution']))
                <div class="space-y-3">
                    <div>
                        <div class="flex justify-between text-sm mb-1">
                            <span class="text-green-600 font-medium">Positive</span>
                            <span class="text-gray-600">{{ $analytics['sentiment_distribution']['positive'] ?? 0 }}</span>
                        </div>
                        <div class="w-full bg-gray-200 rounded-full h-3">
                            <div class="bg-green-500 h-3 rounded-full transition-all" 
                                 style="width: {{ $analytics['total_reviews'] > 0 ? (($analytics['sentiment_distribution']['positive'] ?? 0) / $analytics['total_reviews']) * 100 : 0 }}%"></div>
                        </div>
                    </div>
                    <div>
                        <div class="flex justify-between text-sm mb-1">
                            <span class="text-gray-600 font-medium">Neutral</span>
                            <span class="text-gray-600">{{ $analytics['sentiment_distribution']['neutral'] ?? 0 }}</span>
                        </div>
                        <div class="w-full bg-gray-200 rounded-full h-3">
                            <div class="bg-gray-500 h-3 rounded-full transition-all" 
                                 style="width: {{ $analytics['total_reviews'] > 0 ? (($analytics['sentiment_distribution']['neutral'] ?? 0) / $analytics['total_reviews']) * 100 : 0 }}%"></div>
                        </div>
                    </div>
                    <div>
                        <div class="flex justify-between text-sm mb-1">
                            <span class="text-red-600 font-medium">Negative</span>
                            <span class="text-gray-600">{{ $analytics['sentiment_distribution']['negative'] ?? 0 }}</span>
                        </div>
                        <div class="w-full bg-gray-200 rounded-full h-3">
                            <div class="bg-red-500 h-3 rounded-full transition-all" 
                                 style="width: {{ $analytics['total_reviews'] > 0 ? (($analytics['sentiment_distribution']['negative'] ?? 0) / $analytics['total_reviews']) * 100 : 0 }}%"></div>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>

    <!-- Rating Breakdown -->
    <div class="bg-gray-50 rounded-lg p-5 mb-6">
        <h3 class="font-semibold text-gray-700 mb-4">Rating Breakdown</h3>
        @if(isset($analytics['rating_breakdown']))
            <div class="space-y-2">
                @foreach([5, 4, 3, 2, 1] as $rating)
                    <div class="flex items-center">
                        <span class="w-12 text-sm text-gray-600">{{ $rating }} ★</span>
                        <div class="flex-1 mx-3">
                            <div class="w-full bg-gray-200 rounded-full h-4">
                                <div class="bg-yellow-500 h-4 rounded-full transition-all" 
                                     style="width: {{ $analytics['total_reviews'] > 0 ? (($analytics['rating_breakdown'][$rating] ?? 0) / $analytics['total_reviews']) * 100 : 0 }}%"></div>
                            </div>
                        </div>
                        <span class="w-16 text-sm text-gray-600 text-right">{{ $analytics['rating_breakdown'][$rating] ?? 0 }}</span>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Aspect Ratings -->
    <div class="bg-gray-50 rounded-lg p-5 mb-6">
        <h3 class="font-semibold text-gray-700 mb-4">Average Aspect Ratings</h3>
        @if(isset($analytics['aspect_ratings']))
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="bg-white rounded-lg p-4 text-center">
                    <p class="text-sm text-gray-600 mb-2">Value for Money</p>
                    <p class="text-2xl font-bold text-blue-600">{{ $analytics['aspect_ratings']['value'] ?? 0 }}/5</p>
                    <div class="text-yellow-400 mt-1">
                        @for($i = 1; $i <= 5; $i++)
                            {{ $i <= round($analytics['aspect_ratings']['value'] ?? 0) ? '★' : '☆' }}
                        @endfor
                    </div>
                </div>
                <div class="bg-white rounded-lg p-4 text-center">
                    <p class="text-sm text-gray-600 mb-2">Service Quality</p>
                    <p class="text-2xl font-bold text-blue-600">{{ $analytics['aspect_ratings']['service'] ?? 0 }}/5</p>
                    <div class="text-yellow-400 mt-1">
                        @for($i = 1; $i <= 5; $i++)
                            {{ $i <= round($analytics['aspect_ratings']['service'] ?? 0) ? '★' : '☆' }}
                        @endfor
                    </div>
                </div>
                <div class="bg-white rounded-lg p-4 text-center">
                    <p class="text-sm text-gray-600 mb-2">Cleanliness</p>
                    <p class="text-2xl font-bold text-blue-600">{{ $analytics['aspect_ratings']['cleanliness'] ?? 0 }}/5</p>
                    <div class="text-yellow-400 mt-1">
                        @for($i = 1; $i <= 5; $i++)
                            {{ $i <= round($analytics['aspect_ratings']['cleanliness'] ?? 0) ? '★' : '☆' }}
                        @endfor
                    </div>
                </div>
                <div class="bg-white rounded-lg p-4 text-center">
                    <p class="text-sm text-gray-600 mb-2">Location</p>
                    <p class="text-2xl font-bold text-blue-600">{{ $analytics['aspect_ratings']['location'] ?? 0 }}/5</p>
                    <div class="text-yellow-400 mt-1">
                        @for($i = 1; $i <= 5; $i++)
                            {{ $i <= round($analytics['aspect_ratings']['location'] ?? 0) ? '★' : '☆' }}
                        @endfor
                    </div>
                </div>
            </div>
        @endif
    </div>

    <!-- AI Summary -->
    @if(isset($summary['summary']))
        <div class="bg-gradient-to-r from-blue-50 to-purple-50 rounded-lg p-5 mb-6 border border-blue-200">
            <div class="flex items-center mb-3">
                <svg class="w-6 h-6 text-blue-600 mr-2" fill="currentColor" viewBox="0 0 20 20">
                    <path d="M13 6a3 3 0 11-6 0 3 3 0 016 0zM18 8a2 2 0 11-4 0 2 2 0 014 0zM14 15a4 4 0 00-8 0v3h8v-3zM6 8a2 2 0 11-4 0 2 2 0 014 0zM16 18v-3a5.972 5.972 0 00-.75-2.906A3.005 3.005 0 0119 15v3h-3zM4.75 12.094A5.973 5.973 0 004 15v3H1v-3a3 3 0 013.75-2.906z" />
                </svg>
                <h3 class="font-semibold text-gray-800">AI-Generated Summary</h3>
            </div>
            <p class="text-gray-700 mb-4">{{ $summary['summary'] }}</p>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @if(isset($summary['common_praises']) && count($summary['common_praises']) > 0)
                    <div class="bg-white rounded-lg p-4">
                        <h4 class="text-sm font-semibold text-green-700 mb-2">Common Praises</h4>
                        <ul class="space-y-1">
                            @foreach($summary['common_praises'] as $praise)
                                <li class="text-sm text-gray-600 flex items-center">
                                    <svg class="w-4 h-4 text-green-500 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                                    </svg>
                                    {{ $praise }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                
                @if(isset($summary['common_complaints']) && count($summary['common_complaints']) > 0)
                    <div class="bg-white rounded-lg p-4">
                        <h4 class="text-sm font-semibold text-red-700 mb-2">Common Complaints</h4>
                        <ul class="space-y-1">
                            @foreach($summary['common_complaints'] as $complaint)
                                <li class="text-sm text-gray-600 flex items-center">
                                    <svg class="w-4 h-4 text-red-500 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                                    </svg>
                                    {{ $complaint }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>

            @if(isset($summary['response_suggestion']))
                <div class="mt-4 bg-blue-100 rounded-lg p-4">
                    <h4 class="text-sm font-semibold text-blue-800 mb-2">💡 Suggested Vendor Response</h4>
                    <p class="text-sm text-blue-700">{{ $summary['response_suggestion'] }}</p>
                </div>
            @endif
        </div>
    @endif

    <!-- Word Cloud -->
    @if(isset($keywords) && count($keywords) > 0)
        <div class="bg-gray-50 rounded-lg p-5 mb-6">
            <h3 class="font-semibold text-gray-700 mb-4">Most Mentioned Keywords</h3>
            <div class="flex flex-wrap gap-2 justify-center">
                @foreach($keywords as $keyword)
                    <span class="px-3 py-2 rounded-full text-sm font-medium" 
                          style="background-color: {{ ['bg-blue-100', 'bg-green-100', 'bg-yellow-100', 'bg-purple-100', 'bg-pink-100'][array_rand(['bg-blue-100', 'bg-green-100', 'bg-yellow-100', 'bg-purple-100', 'bg-pink-100'])] }}; 
                                 font-size: {{ 0.8 + ($keyword['count'] / max(array_column($keywords, 'count'))) * 0.8 }}rem;
                                 color: {{ ['text-blue-700', 'text-green-700', 'text-yellow-700', 'text-purple-700', 'text-pink-700'][array_rand(['text-blue-700', 'text-green-700', 'text-yellow-700', 'text-purple-700', 'text-pink-700'])] }}">
                        {{ $keyword['word'] }} ({{ $keyword['count'] }})
                    </span>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Additional Metrics -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-gray-50 rounded-lg p-4 text-center">
            <p class="text-sm text-gray-600 mb-1">Reviews with Photos</p>
            <p class="text-2xl font-bold text-gray-800">{{ $analytics['with_photos'] ?? 0 }}</p>
        </div>
        <div class="bg-gray-50 rounded-lg p-4 text-center">
            <p class="text-sm text-gray-600 mb-1">Total Helpful Votes</p>
            <p class="text-2xl font-bold text-gray-800">{{ $analytics['total_helpful_votes'] ?? 0 }}</p>
        </div>
        <div class="bg-gray-50 rounded-lg p-4 text-center">
            <p class="text-sm text-gray-600 mb-1">Avg Response Time</p>
            <p class="text-2xl font-bold text-gray-800">{{ round($analytics['response_metrics']['avg_response_time'] ?? 0) }}h</p>
        </div>
    </div>
</div>
