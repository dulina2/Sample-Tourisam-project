<div class="bg-white rounded-lg shadow-md p-6">
    <!-- Review Header -->
    <div class="flex items-start justify-between mb-4">
        <div class="flex items-center">
            <div class="w-12 h-12 bg-blue-500 rounded-full flex items-center justify-center text-white font-semibold text-lg mr-4">
                {{ strtoupper(substr($review->user->name ?? 'U', 0, 1)) }}
            </div>
            <div>
                <h4 class="font-semibold text-gray-800 text-lg">{{ $review->user->name ?? 'Anonymous' }}</h4>
                <div class="flex items-center text-sm text-gray-500 mt-1">
                    @if($review->is_verified_purchase)
                        <span class="bg-green-100 text-green-700 px-2 py-0.5 rounded text-xs mr-2 flex items-center">
                            <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                            </svg>
                            Verified Purchase
                        </span>
                    @endif
                    <span>{{ $review->created_at->format('F j, Y') }}</span>
                </div>
            </div>
        </div>
        <div class="flex items-center">
            <span class="text-yellow-400 text-2xl">
                @for($i = 1; $i <= 5; $i++)
                    {{ $i <= $review->rating ? '★' : '☆' }}
                @endfor
            </span>
            <span class="ml-2 text-gray-600 font-bold text-xl">{{ $review->rating }}/5</span>
        </div>
    </div>

    <!-- Sentiment Badge -->
    <div class="mb-4">
        @if($review->sentiment_label === 'positive')
            <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-800">
                <svg class="mr-1.5 w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                </svg>
                Positive Review
            </span>
        @elseif($review->sentiment_label === 'negative')
            <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-red-100 text-red-800">
                <svg class="mr-1.5 w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                </svg>
                Negative Review
            </span>
        @else
            <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-gray-100 text-gray-800">
                Neutral Review
            </span>
        @endif
    </div>

    <!-- Individual Aspect Ratings -->
    @if($review->value_rating || $review->service_rating || $review->cleanliness_rating || $review->location_rating)
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-4 p-4 bg-gray-50 rounded-lg">
            @if($review->value_rating)
                <div>
                    <div class="text-sm text-gray-600 mb-1">Value for Money</div>
                    <div class="text-yellow-400 text-lg">
                        @for($i = 1; $i <= 5; $i++)
                            {{ $i <= $review->value_rating ? '★' : '☆' }}
                        @endfor
                    </div>
                </div>
            @endif
            @if($review->service_rating)
                <div>
                    <div class="text-sm text-gray-600 mb-1">Service Quality</div>
                    <div class="text-yellow-400 text-lg">
                        @for($i = 1; $i <= 5; $i++)
                            {{ $i <= $review->service_rating ? '★' : '☆' }}
                        @endfor
                    </div>
                </div>
            @endif
            @if($review->cleanliness_rating)
                <div>
                    <div class="text-sm text-gray-600 mb-1">Cleanliness</div>
                    <div class="text-yellow-400 text-lg">
                        @for($i = 1; $i <= 5; $i++)
                            {{ $i <= $review->cleanliness_rating ? '★' : '☆' }}
                        @endfor
                    </div>
                </div>
            @endif
            @if($review->location_rating)
                <div>
                    <div class="text-sm text-gray-600 mb-1">Location</div>
                    <div class="text-yellow-400 text-lg">
                        @for($i = 1; $i <= 5; $i++)
                            {{ $i <= $review->location_rating ? '★' : '☆' }}
                        @endfor
                    </div>
                </div>
            @endif
        </div>
    @endif

    <!-- Review Comment -->
    <div class="mb-4">
        <p class="text-gray-700 text-lg leading-relaxed">{{ $review->comment }}</p>
    </div>

    <!-- Key Phrases -->
    @if($review->key_phrases && count($review->key_phrases) > 0)
        <div class="mb-4">
            <h5 class="text-sm font-semibold text-gray-600 mb-2">Key Points</h5>
            <div class="flex flex-wrap gap-2">
                @foreach($review->key_phrases as $phrase)
                    <span class="bg-blue-50 text-blue-700 px-3 py-1 rounded-full text-sm">"{{ $phrase }}"</span>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Photos Gallery -->
    @if($review->photos && count($review->photos) > 0)
        <div class="mb-4">
            <h5 class="text-sm font-semibold text-gray-600 mb-3">Photos ({{ count($review->photos) }})</h5>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                @foreach($review->photos as $photo)
                    <div class="relative group">
                        <img src="{{ $photo->photo_url }}" 
                             class="w-full h-32 object-cover rounded-lg cursor-pointer hover:opacity-90 transition-opacity"
                             onclick="window.open('{{ $photo->photo_url }}', '_blank')">
                        <div class="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-20 transition-all rounded-lg flex items-center justify-center">
                            <svg class="w-8 h-8 text-white opacity-0 group-hover:opacity-100 transition-opacity" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v3m0 0v3m0-3h3m-3 0H7" />
                            </svg>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Vendor Response Section -->
    @if($review->vendor_response)
        <div class="bg-blue-50 rounded-lg p-5 mb-4 border-l-4 border-blue-500">
            <div class="flex items-center mb-2">
                <span class="font-semibold text-blue-900">Vendor Response</span>
                <span class="text-xs text-blue-600 ml-2">{{ $review->vendor_response_at->diffForHumans() }}</span>
            </div>
            <p class="text-blue-800">{{ $review->vendor_response }}</p>
        </div>
    @endif

    <!-- Vendor Response Form -->
    @if($isVendor && !$review->vendor_response)
        @if($showVendorResponseForm)
            <div class="bg-gray-50 rounded-lg p-5 mb-4">
                <h5 class="font-semibold text-gray-700 mb-3">Respond to Review</h5>
                
                @if($showSuggestions && count($responseSuggestions) > 0)
                    <div class="mb-4">
                        <h6 class="text-sm font-medium text-gray-600 mb-2">AI-Generated Suggestions:</h6>
                        <div class="space-y-2">
                            @foreach($responseSuggestions as $suggestion)
                                <button wire:click="useSuggestion('{{ addslashes($suggestion) }}')"
                                        class="w-full text-left p-3 bg-white border border-gray-200 rounded hover:bg-blue-50 hover:border-blue-300 transition-colors text-sm">
                                    {{ $suggestion }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif

                <textarea wire:model="vendorResponse"
                          class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                          rows="4"
                          placeholder="Write your response to this review..."></textarea>
                
                <div class="flex items-center justify-between mt-3">
                    <button wire:click="loadResponseSuggestions"
                            class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                        <svg class="w-4 h-4 inline mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                        Get AI Suggestions
                    </button>
                    <div class="space-x-2">
                        <button wire:click="toggleVendorResponseForm"
                                class="px-4 py-2 text-gray-600 hover:text-gray-800">
                            Cancel
                        </button>
                        <button wire:click="submitVendorResponse"
                                class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                            Submit Response
                        </button>
                    </div>
                </div>
            </div>
        @else
            <button wire:click="toggleVendorResponseForm"
                    class="mb-4 px-4 py-2 bg-blue-100 text-blue-700 rounded-lg hover:bg-blue-200 transition-colors">
                Respond to Review
            </button>
        @endif
    @endif

    <!-- Helpful Votes -->
    <div class="flex items-center justify-between pt-4 border-t border-gray-200">
        <div class="flex items-center space-x-6">
            <button wire:click="vote('helpful')"
                    class="flex items-center text-gray-600 hover:text-green-600 transition-colors group">
                <svg class="w-5 h-5 mr-2 group-hover:scale-110 transition-transform" fill="currentColor" viewBox="0 0 20 20">
                    <path d="M2 10.5a1.5 1.5 0 113 0v6a1.5 1.5 0 01-3 0v-6zM6 10.333v5.43a2 2 0 001.106 1.79l.05.025A4 4 0 008.943 18h5.416a2 2 0 001.962-1.608l1.2-6A2 2 0 0015.56 8H12V4a2 2 0 00-2-2 1 1 0 00-1 1v.667a4 4 0 01-.8 2.4L6.8 7.933a4 4 0 00-.8 2.4z" />
                </svg>
                <span class="font-medium">{{ $review->helpful_count }}</span>
                <span class="ml-1">Helpful</span>
            </button>
            <button wire:click="vote('not_helpful')"
                    class="flex items-center text-gray-600 hover:text-red-600 transition-colors group">
                <svg class="w-5 h-5 mr-2 group-hover:scale-110 transition-transform" fill="currentColor" viewBox="0 0 20 20">
                    <path d="M18 9.5a1.5 1.5 0 11-3 0v-6a1.5 1.5 0 013 0v6zM14 9.667v-5.43a2 2 0 00-1.105-1.79l-.05-.025A4 4 0 0011.055 2H5.64a2 2 0 00-1.962 1.608l-1.2 6A2 2 0 004.44 12H8v4a2 2 0 002 2 1 1 0 001-1v-.667a4 4 0 01.8-2.4l1.4-1.866a4 4 0 00.8-2.4z" />
                </svg>
                <span class="font-medium">{{ $review->not_helpful_count }}</span>
                <span class="ml-1">Not Helpful</span>
            </button>
        </div>
        
        <!-- Share Button -->
        <button onclick="navigator.share({ title: 'Review by {{ $review->user->name ?? 'Anonymous' }}', url: window.location.href })"
                class="text-gray-600 hover:text-blue-600 transition-colors">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z" />
            </svg>
        </button>
    </div>
</div>
