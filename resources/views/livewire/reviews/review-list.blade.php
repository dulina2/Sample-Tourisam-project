<div class="bg-white rounded-lg shadow-md p-6">
    <!-- Filters -->
    <div class="mb-6 p-4 bg-gray-50 rounded-lg">
        <h3 class="font-semibold text-gray-700 mb-3">Filter Reviews</h3>
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <!-- Verified Only -->
            <div class="flex items-center">
                <input type="checkbox" wire:model="verifiedOnly" id="verified-only" class="mr-2">
                <label for="verified-only" class="text-sm text-gray-600">Verified Purchases Only</label>
            </div>

            <!-- Sentiment Filter -->
            <div>
                <select wire:model="selectedSentiment" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    <option value="all">All Sentiments</option>
                    <option value="positive">Positive</option>
                    <option value="neutral">Neutral</option>
                    <option value="negative">Negative</option>
                </select>
            </div>

            <!-- Minimum Rating -->
            <div>
                <select wire:model="minRating" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    <option value="">All Ratings</option>
                    <option value="5">5 Stars</option>
                    <option value="4">4+ Stars</option>
                    <option value="3">3+ Stars</option>
                    <option value="2">2+ Stars</option>
                    <option value="1">1+ Stars</option>
                </select>
            </div>

            <!-- Sort By -->
            <div>
                <select wire:model="sortBy" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    <option value="newest">Newest First</option>
                    <option value="oldest">Oldest First</option>
                    <option value="highest">Highest Rated</option>
                    <option value="lowest">Lowest Rated</option>
                    <option value="helpful">Most Helpful</option>
                </select>
            </div>
        </div>
    </div>

    <!-- Reviews List -->
    <div class="space-y-6">
        @forelse($reviews as $review)
            <div class="border-b border-gray-200 pb-6 last:border-0">
                <!-- Review Header -->
                <div class="flex items-start justify-between mb-3">
                    <div class="flex items-center">
                        <div class="w-10 h-10 bg-blue-500 rounded-full flex items-center justify-center text-white font-semibold mr-3">
                            {{ strtoupper(substr($review->user->name ?? 'U', 0, 1)) }}
                        </div>
                        <div>
                            <h4 class="font-semibold text-gray-800">{{ $review->user->name ?? 'Anonymous' }}</h4>
                            <div class="flex items-center text-sm text-gray-500">
                                @if($review->is_verified_purchase)
                                    <span class="bg-green-100 text-green-700 px-2 py-0.5 rounded text-xs mr-2">Verified</span>
                                @endif
                                <span>{{ $review->created_at->diffForHumans() }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center">
                        <span class="text-yellow-400 text-lg">
                            @for($i = 1; $i <= 5; $i++)
                                {{ $i <= $review->rating ? '★' : '☆' }}
                            @endfor
                        </span>
                        <span class="ml-2 text-gray-600 font-semibold">{{ $review->rating }}/5</span>
                    </div>
                </div>

                <!-- Sentiment Badge -->
                <div class="mb-3">
                    @if($review->sentiment_label === 'positive')
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                            <svg class="mr-1 w-3 h-3" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                            </svg>
                            Positive
                        </span>
                    @elseif($review->sentiment_label === 'negative')
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">
                            <svg class="mr-1 w-3 h-3" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                            </svg>
                            Negative
                        </span>
                    @else
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                            Neutral
                        </span>
                    @endif
                </div>

                <!-- Individual Ratings -->
                @if($review->value_rating || $review->service_rating || $review->cleanliness_rating || $review->location_rating)
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-2 mb-3 text-sm">
                        @if($review->value_rating)
                            <div class="flex items-center">
                                <span class="text-gray-600 w-24">Value:</span>
                                <span class="text-yellow-400">{{ str_repeat('★', $review->value_rating) }}{{ str_repeat('☆', 5 - $review->value_rating) }}</span>
                            </div>
                        @endif
                        @if($review->service_rating)
                            <div class="flex items-center">
                                <span class="text-gray-600 w-24">Service:</span>
                                <span class="text-yellow-400">{{ str_repeat('★', $review->service_rating) }}{{ str_repeat('☆', 5 - $review->service_rating) }}</span>
                            </div>
                        @endif
                        @if($review->cleanliness_rating)
                            <div class="flex items-center">
                                <span class="text-gray-600 w-24">Cleanliness:</span>
                                <span class="text-yellow-400">{{ str_repeat('★', $review->cleanliness_rating) }}{{ str_repeat('☆', 5 - $review->cleanliness_rating) }}</span>
                            </div>
                        @endif
                        @if($review->location_rating)
                            <div class="flex items-center">
                                <span class="text-gray-600 w-24">Location:</span>
                                <span class="text-yellow-400">{{ str_repeat('★', $review->location_rating) }}{{ str_repeat('☆', 5 - $review->location_rating) }}</span>
                            </div>
                        @endif
                    </div>
                @endif

                <!-- Review Comment -->
                <p class="text-gray-700 mb-3">{{ $review->comment }}</p>

                <!-- Key Phrases -->
                @if($review->key_phrases && count($review->key_phrases) > 0)
                    <div class="flex flex-wrap gap-2 mb-3">
                        @foreach($review->key_phrases as $phrase)
                            <span class="bg-blue-50 text-blue-700 px-2 py-1 rounded text-xs">"{{ $phrase }}"</span>
                        @endforeach
                    </div>
                @endif

                <!-- Photos -->
                @if($review->photos && count($review->photos) > 0)
                    <div class="grid grid-cols-3 md:grid-cols-5 gap-2 mb-3">
                        @foreach($review->photos as $photo)
                            <img src="{{ $photo->photo_url }}" 
                                 class="w-full h-24 object-cover rounded cursor-pointer hover:opacity-90"
                                 onclick="window.open('{{ $photo->photo_url }}', '_blank')">
                        @endforeach
                    </div>
                @endif

                <!-- Vendor Response -->
                @if($review->vendor_response)
                    <div class="bg-gray-50 rounded-lg p-4 mb-3">
                        <div class="flex items-center mb-2">
                            <span class="font-semibold text-gray-700">Vendor Response</span>
                            <span class="text-xs text-gray-500 ml-2">{{ $review->vendor_response_at->diffForHumans() }}</span>
                        </div>
                        <p class="text-gray-600 text-sm">{{ $review->vendor_response }}</p>
                    </div>
                @endif

                <!-- Helpful Votes -->
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-4">
                        <button wire:click="vote({{ $review->id }}, 'helpful')"
                                class="flex items-center text-sm text-gray-600 hover:text-blue-600 transition-colors">
                            <svg class="w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M2 10.5a1.5 1.5 0 113 0v6a1.5 1.5 0 01-3 0v-6zM6 10.333v5.43a2 2 0 001.106 1.79l.05.025A4 4 0 008.943 18h5.416a2 2 0 001.962-1.608l1.2-6A2 2 0 0015.56 8H12V4a2 2 0 00-2-2 1 1 0 00-1 1v.667a4 4 0 01-.8 2.4L6.8 7.933a4 4 0 00-.8 2.4z" />
                            </svg>
                            Helpful ({{ $review->helpful_count }})
                        </button>
                        <button wire:click="vote({{ $review->id }}, 'not_helpful')"
                                class="flex items-center text-sm text-gray-600 hover:text-red-600 transition-colors">
                            <svg class="w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M18 9.5a1.5 1.5 0 11-3 0v-6a1.5 1.5 0 013 0v6zM14 9.667v-5.43a2 2 0 00-1.105-1.79l-.05-.025A4 4 0 0011.055 2H5.64a2 2 0 00-1.962 1.608l-1.2 6A2 2 0 004.44 12H8v4a2 2 0 002 2 1 1 0 001-1v-.667a4 4 0 01.8-2.4l1.4-1.866a4 4 0 00.8-2.4z" />
                            </svg>
                            Not Helpful ({{ $review->not_helpful_count }})
                        </button>
                    </div>
                    <a href="{{ route('reviews.show', $review->id) }}" class="text-blue-600 hover:text-blue-800 text-sm">
                        View Full Review →
                    </a>
                </div>
            </div>
        @empty
            <div class="text-center py-8 text-gray-500">
                <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                </svg>
                <p class="mt-2">No reviews yet. Be the first to review!</p>
            </div>
        @endforelse
    </div>

    <!-- Pagination -->
    @if($reviews->hasPages())
        <div class="mt-6">
            {{ $reviews->links() }}
        </div>
    @endif
</div>
