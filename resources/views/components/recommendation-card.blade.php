@props([
    'package' => null,
    'score' => 0,
    'reason' => 'Recommended for you',
    'showReason' => true,
    'trackClick' => true,
])

@php
    $imageUrl = $package['primary_image'] ?? asset('images/placeholder-package.jpg');
    $price = $package['price'] ?? 0;
    $originalPrice = $package['original_price'] ?? $price;
    $hasDiscount = $originalPrice > $price;
    $duration = ($package['duration_days'] ?? 0) . 'd ' . ($package['duration_nights'] ?? 0) . 'n';
@endphp

<div class="recommendation-card bg-white rounded-lg shadow-md overflow-hidden hover:shadow-lg transition-shadow duration-300"
     @if($trackClick) 
        x-data="{ clicked: false }"
        @click="if(!clicked) { clicked = true; fetch('/api/recommendations/click', { method: 'POST', headers: { 'Authorization': 'Bearer ' + localStorage.getItem('token') }, body: JSON.stringify({ package_id: {{ $package['package_id'] }} }) }) }"
     @endif>
    
    <div class="relative">
        <img src="{{ $imageUrl }}" 
             alt="{{ $package['title'] }}" 
             class="w-full h-48 object-cover">
        
        @if($score > 0.7)
            <div class="absolute top-2 right-2 bg-green-500 text-white text-xs px-2 py-1 rounded-full">
                {{ round($score * 100) }}% Match
            </div>
        @endif
        
        @if($hasDiscount)
            <div class="absolute top-2 left-2 bg-red-500 text-white text-xs px-2 py-1 rounded-full">
                {{ $package['discount_percentage'] }}% OFF
            </div>
        @endif
    </div>
    
    <div class="p-4">
        <h3 class="font-semibold text-lg text-gray-800 mb-1 line-clamp-2">
            {{ $package['title'] }}
        </h3>
        
        @if($package['destination_name'])
            <p class="text-sm text-gray-500 mb-2">
                <i class="fas fa-map-marker-alt mr-1"></i>
                {{ $package['destination_name'] }}
            </p>
        @endif
        
        <div class="flex items-center justify-between mb-2">
            <div class="flex items-center">
                <i class="fas fa-clock text-gray-400 mr-1"></i>
                <span class="text-sm text-gray-600">{{ $duration }}</span>
            </div>
        </div>
        
        @if($showReason && $reason)
            <p class="text-xs text-blue-600 mb-2 italic">
                "{{ $reason }}"
            </p>
        @endif
        
        <div class="flex items-center justify-between">
            <div>
                @if($hasDiscount)
                    <span class="text-lg font-bold text-gray-900">${{ number_format($price, 2) }}</span>
                    <span class="text-sm text-gray-400 line-through ml-1">${{ number_format($originalPrice, 2) }}</span>
                @else
                    <span class="text-lg font-bold text-gray-900">${{ number_format($price, 2) }}</span>
                @endif
            </div>
            <a href="{{ route('packages.show', $package['slug']) }}" 
               class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition-colors">
                View Details
            </a>
        </div>
    </div>
</div>
