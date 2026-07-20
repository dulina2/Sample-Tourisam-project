<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $package->title }} - Package Details</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen">
    <div class="flex">
        <!-- Sidebar -->
        @include('layouts.navigation-vendor')
        
        <!-- Main Content -->
        <div class="flex-1 p-8">
            <!-- Header -->
            <div class="mb-8">
                <div class="flex items-center justify-between">
                    <div>
                        <a href="{{ route('packages.index') }}" class="text-blue-600 hover:text-blue-800 mb-2 inline-block">
                            ← Back to Packages
                        </a>
                        <h1 class="text-3xl font-bold text-gray-900">{{ $package->title }}</h1>
                        <div class="flex items-center gap-4 mt-2">
                            @if($package->status === 'published')
                            <span class="px-3 py-1 text-sm font-semibold rounded-full bg-green-100 text-green-800">Published</span>
                            @elseif($package->status === 'draft')
                            <span class="px-3 py-1 text-sm font-semibold rounded-full bg-yellow-100 text-yellow-800">Draft</span>
                            @elseif($package->status === 'archived')
                            <span class="px-3 py-1 text-sm font-semibold rounded-full bg-gray-100 text-gray-800">Archived</span>
                            @elseif($package->status === 'sold_out')
                            <span class="px-3 py-1 text-sm font-semibold rounded-full bg-red-100 text-red-800">Sold Out</span>
                            @endif
                            @if($package->featured)
                            <span class="px-3 py-1 text-sm font-semibold rounded-full bg-yellow-100 text-yellow-800">⭐ Featured</span>
                            @endif
                        </div>
                    </div>
                    <div class="flex gap-3">
                        <a href="{{ route('packages.edit', $package) }}" 
                           class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 flex items-center gap-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                            </svg>
                            Edit Package
                        </a>
                        <form action="{{ route('packages.duplicate', $package) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="bg-purple-600 text-white px-4 py-2 rounded-lg hover:bg-purple-700 flex items-center gap-2">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path>
                                </svg>
                                Duplicate
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Price</p>
                            <p class="text-2xl font-bold text-gray-900">
                                @if($package->discount_price)
                                <span class="line-through text-gray-400 text-lg mr-2">${{ number_format($package->price, 2) }}</span>
                                <span class="text-green-600">${{ number_format($package->discount_price, 2) }}</span>
                                @else
                                <span>${{ number_format($package->price, 2) }}</span>
                                @endif
                            </p>
                        </div>
                        <div class="bg-green-100 p-3 rounded-full">
                            <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                    </div>
                </div>
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Duration</p>
                            <p class="text-2xl font-bold text-gray-900">{{ $package->duration_days }}d {{ $package->duration_nights }}n</p>
                        </div>
                        <div class="bg-blue-100 p-3 rounded-full">
                            <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                    </div>
                </div>
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Bookings</p>
                            <p class="text-2xl font-bold text-gray-900">{{ $package->bookings_count }}</p>
                        </div>
                        <div class="bg-purple-100 p-3 rounded-full">
                            <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                            </svg>
                        </div>
                    </div>
                </div>
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Views</p>
                            <p class="text-2xl font-bold text-gray-900">{{ $package->views_count }}</p>
                        </div>
                        <div class="bg-yellow-100 p-3 rounded-full">
                            <svg class="w-6 h-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                            </svg>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Main Content -->
                <div class="lg:col-span-2 space-y-6">
                    <!-- Images Gallery -->
                    @if($package->images->count() > 0)
                    <div class="bg-white rounded-lg shadow p-6">
                        <h2 class="text-lg font-semibold text-gray-900 mb-4">Package Images</h2>
                        <div class="grid grid-cols-2 gap-4">
                            @foreach($package->images as $image)
                            <div class="relative group">
                                <img src="{{ $image->image_url }}" alt="{{ $image->alt_text }}" 
                                     class="w-full h-48 object-cover rounded-lg">
                                @if($image->is_primary)
                                <span class="absolute top-2 left-2 bg-blue-600 text-white text-xs px-2 py-1 rounded">Primary</span>
                                @endif
                                <div class="absolute inset-0 bg-black bg-opacity-50 opacity-0 group-hover:opacity-100 transition rounded-lg flex items-center justify-center">
                                    <form action="{{ route('packages.delete-image', [$package, $image]) }}" method="POST" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-white hover:text-red-300" title="Delete">
                                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                            </svg>
                                        </button>
                                    </form>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                    @endif

                    <!-- Description -->
                    <div class="bg-white rounded-lg shadow p-6">
                        <h2 class="text-lg font-semibold text-gray-900 mb-4">Description</h2>
                        <div class="prose max-w-none text-gray-700">
                            {!! $package->description !!}
                        </div>
                    </div>

                    @if($package->highlights)
                    <div class="bg-white rounded-lg shadow p-6">
                        <h2 class="text-lg font-semibold text-gray-900 mb-4">Highlights</h2>
                        <div class="prose max-w-none text-gray-700">
                            {!! $package->highlights !!}
                        </div>
                    </div>
                    @endif

                    <!-- Inclusions -->
                    @if($package->inclusions->count() > 0)
                    <div class="bg-white rounded-lg shadow p-6">
                        <h2 class="text-lg font-semibold text-gray-900 mb-4">What's Included</h2>
                        <ul class="space-y-2">
                            @foreach($package->inclusions as $inclusion)
                            <li class="flex items-start">
                                <svg class="w-5 h-5 text-green-500 mr-2 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                                </svg>
                                <div>
                                    <span class="font-medium">{{ $inclusion->title }}</span>
                                    @if($inclusion->description)
                                    <p class="text-sm text-gray-600">{{ $inclusion->description }}</p>
                                    @endif
                                </div>
                            </li>
                            @endforeach
                        </ul>
                    </div>
                    @endif

                    <!-- Exclusions -->
                    @if($package->exclusions->count() > 0)
                    <div class="bg-white rounded-lg shadow p-6">
                        <h2 class="text-lg font-semibold text-gray-900 mb-4">What's Not Included</h2>
                        <ul class="space-y-2">
                            @foreach($package->exclusions as $exclusion)
                            <li class="flex items-start">
                                <svg class="w-5 h-5 text-red-500 mr-2 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path>
                                </svg>
                                <div>
                                    <span class="font-medium">{{ $exclusion->title }}</span>
                                    @if($exclusion->description)
                                    <p class="text-sm text-gray-600">{{ $exclusion->description }}</p>
                                    @endif
                                </div>
                            </li>
                            @endforeach
                        </ul>
                    </div>
                    @endif

                    <!-- Itinerary -->
                    @if($package->itinerary->count() > 0)
                    <div class="bg-white rounded-lg shadow p-6">
                        <h2 class="text-lg font-semibold text-gray-900 mb-4">Daily Itinerary</h2>
                        <div class="space-y-4">
                            @foreach($package->itinerary->orderBy('day_number') as $day)
                            <div class="border-l-4 border-blue-500 pl-4">
                                <div class="flex items-center gap-2 mb-2">
                                    <span class="bg-blue-100 text-blue-800 text-sm font-semibold px-3 py-1 rounded-full">
                                        Day {{ $day->day_number }}
                                    </span>
                                    <h3 class="font-semibold text-gray-900">{{ $day->title }}</h3>
                                </div>
                                <p class="text-gray-700 mb-2">{{ $day->description }}</p>
                                @if($day->time_range)
                                <p class="text-sm text-gray-500 mb-2">
                                    <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                    {{ $day->time_range }}
                                </p>
                                @endif
                                @if($day->location)
                                <p class="text-sm text-gray-500">
                                    <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                    </svg>
                                    {{ $day->location }}
                                </p>
                                @endif
                            </div>
                            @endforeach
                        </div>
                    </div>
                    @endif

                    <!-- Reviews Section -->
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex items-center justify-between mb-6">
                            <h2 class="text-lg font-semibold text-gray-900">Reviews & Ratings</h2>
                            @if(auth()->check() && auth()->user()->hasRole('vendor') && $package->vendor_id === auth()->id())
                            <a href="{{ route('vendor.analytics') }}" class="text-blue-600 hover:text-blue-800 text-sm">
                                View Analytics →
                            </a>
                            @endif
                        </div>

                        <!-- Review Summary -->
                        @php
                            $avgRating = $package->reviews()->approved()->avg('rating') ?? 0;
                            $totalReviews = $package->reviews()->approved()->count();
                            $verifiedCount = $package->reviews()->approved()->verified()->count();
                        @endphp

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                            <div class="text-center p-4 bg-gray-50 rounded-lg">
                                <div class="text-4xl font-bold text-gray-900">{{ number_format($avgRating, 1) }}</div>
                                <div class="text-yellow-400 my-2">
                                    @for($i = 1; $i <= 5; $i++)
                                        {{ $i <= round($avgRating) ? '★' : '☆' }}
                                    @endfor
                                </div>
                                <div class="text-sm text-gray-600">{{ $totalReviews }} reviews</div>
                            </div>
                            <div class="text-center p-4 bg-green-50 rounded-lg">
                                <div class="text-4xl font-bold text-green-600">{{ $verifiedCount }}</div>
                                <div class="text-sm text-gray-600 mt-2">Verified purchases</div>
                            </div>
                            <div class="text-center p-4 bg-blue-50 rounded-lg">
                                <div class="text-4xl font-bold text-blue-600">{{ $totalReviews > 0 ? round(($package->reviews()->approved()->where('sentiment_label', 'positive')->count() / $totalReviews) * 100) : 0 }}%</div>
                                <div class="text-sm text-gray-600 mt-2">Positive reviews</div>
                            </div>
                        </div>

                        <!-- Submit Review Button -->
                        @if(auth()->check())
                            @php
                                $userBooking = $package->bookings()->where('user_id', auth()->id())->where('status', 'confirmed')->first();
                                $existingReview = $package->reviews()->where('user_id', auth()->id())->first();
                            @endphp
                            
                            @if(!$existingReview)
                                <button onclick="document.getElementById('review-form-modal').classList.remove('hidden')" 
                                        class="w-full mb-6 bg-blue-600 text-white py-3 px-4 rounded-lg font-semibold hover:bg-blue-700 transition-colors">
                                    Write a Review
                                </button>
                            @else
                                <div class="mb-6 p-4 bg-green-50 border border-green-200 rounded-lg text-center">
                                    <p class="text-green-700 font-medium">You have already reviewed this package</p>
                                    <p class="text-sm text-green-600 mt-1">Your rating: {{ $existingReview->rating }}/5</p>
 </div>
                            @endif
                        @else
                            <a href="{{ route('login') }}" class="block w-full mb-6 bg-gray-200 text-gray-700 py-3 px-4 rounded-lg font-semibold hover:bg-gray-300 transition-colors text-center">
                                Login to Write a Review
                            </a>
                        @endif

                        <!-- Review List -->
                        <livewire:reviews.review-list :packageId="$package->id" />
                    </div>
                </div>

                <!-- Sidebar -->
                <div class="space-y-6">
                    <!-- Package Info -->
                    <div class="bg-white rounded-lg shadow p-6">
                        <h2 class="text-lg font-semibold text-gray-900 mb-4">Package Information</h2>
                        <div class="space-y-3">
                            <div class="flex justify-between">
                                <span class="text-gray-600">Destination:</span>
                                <span class="font-medium">{{ $package->destination->name ?? 'Not specified' }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Max Capacity:</span>
                                <span class="font-medium">{{ $package->max_capacity }} people</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Min Participants:</span>
                                <span class="font-medium">{{ $package->min_participants }} people</span>
                            </div>
                            @if($package->start_date && $package->end_date)
                            <div class="flex justify-between">
                                <span class="text-gray-600">Available:</span>
                                <span class="font-medium">{{ $package->start_date->format('M d') }} - {{ $package->end_date->format('M d, Y') }}</span>
                            </div>
                            @endif
                            <div class="flex justify-between">
                                <span class="text-gray-600">Remaining Slots:</span>
                                <span class="font-medium {{ $package->remaining_slots <= 5 ? 'text-red-600' : 'text-green-600' }}">
                                    {{ $package->remaining_slots }}
                                </span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Created:</span>
                                <span class="font-medium">{{ $package->created_at->format('M d, Y') }}</span>
                            </div>
                            @if($package->published_at)
                            <div class="flex justify-between">
                                <span class="text-gray-600">Published:</span>
                                <span class="font-medium">{{ $package->published_at->format('M d, Y H:i') }}</span>
                            </div>
                            @endif
                        </div>
                    </div>

                    <!-- Quick Actions -->
                    <div class="bg-white rounded-lg shadow p-6">
                        <h2 class="text-lg font-semibold text-gray-900 mb-4">Quick Actions</h2>
                        <div class="space-y-3">
                            <form action="{{ route('packages.update-status', $package) }}" method="POST">
                                @csrf
                                <div class="flex gap-2">
                                    <select name="status" class="flex-1 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                        <option value="draft" {{ $package->status === 'draft' ? 'selected' : '' }}>Draft</option>
                                        <option value="published" {{ $package->status === 'published' ? 'selected' : '' }}>Published</option>
                                        <option value="archived" {{ $package->status === 'archived' ? 'selected' : '' }}>Archived</option>
                                        <option value="sold_out" {{ $package->status === 'sold_out' ? 'selected' : '' }}>Sold Out</option>
                                    </select>
                                    <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
                                        Update
                                    </button>
                                </div>
                            </form>
                            
                            <form action="{{ route('packages.toggle-featured', $package) }}" method="POST">
                                @csrf
                                <button type="submit" class="w-full {{ $package->featured ? 'bg-yellow-600 hover:bg-yellow-700' : 'bg-gray-200 hover:bg-gray-300' }} text-gray-700 py-2 px-4 rounded-lg font-medium">
                                    {{ $package->featured ? 'Remove from Featured' : 'Mark as Featured' }}
                                </button>
                            </form>
                            
                            <form action="{{ route('packages.destroy', $package) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this package? This action cannot be undone.');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="w-full bg-red-600 text-white py-2 px-4 rounded-lg hover:bg-red-700 font-medium">
                                    Delete Package
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Recent Bookings -->
                    @if($package->bookings->count() > 0)
                    <div class="bg-white rounded-lg shadow p-6">
                        <h2 class="text-lg font-semibold text-gray-900 mb-4">Recent Bookings</h2>
                        <div class="space-y-3">
                            @foreach($package->bookings as $booking)
                            <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                                <div>
                                    <p class="font-medium text-gray-900">{{ $booking->user->name }}</p>
                                    <p class="text-sm text-gray-600">{{ $booking->number_of_people }} people</p>
                                </div>
                                <span class="px-2 py-1 text-xs font-semibold rounded-full 
                                    {{ $booking->status === 'confirmed' ? 'bg-green-100 text-green-800' : 
                                    $booking->status === 'pending' ? 'bg-yellow-100 text-yellow-800' : 'bg-gray-100 text-gray-800' }}">
                                    {{ ucfirst($booking->status) }}
                                </span>
                            </div>
                            @endforeach
                        </div>
                        <a href="{{ route('vendor.bookings') }}" class="block mt-4 text-center text-blue-600 hover:text-blue-800 text-sm">
                            View All Bookings →
                        </a>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if(session('success'))
    <div class="fixed bottom-4 right-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg shadow-lg">
        {{ session('success') }}
    </div>
    @endif

    <!-- Review Form Modal -->
    <div id="review-form-modal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between p-4 border-b">
                <h3 class="text-lg font-semibold text-gray-900">Write a Review</h3>
                <button onclick="document.getElementById('review-form-modal').classList.add('hidden')" 
                        class="text-gray-400 hover:text-gray-600">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>
            <div class="p-4">
                <livewire:reviews.submit-review :packageId="$package->id" :bookingId="$userBooking->id ?? null" />
            </div>
        </div>
    </div>

    <!-- Include Review Photo Upload JS -->
    <script src="{{ asset('js/review-photo-upload.js') }}"></script>
</body>
</html>
