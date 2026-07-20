@props([
    'title' => 'Recommended for You',
    'type' => 'personal', // personal, similar, trending
    'packageId' => null, // Required for similar packages
    'limit' => 4,
    'algorithm' => 'hybrid',
])

<div class="recommendations-section mb-8" 
     x-data="{ 
        recommendations: [],
        loading: true,
        error: null,
        async loadRecommendations() {
            this.loading = true;
            this.error = null;
            try {
                let url = '{{ $type === 'personal' ? '/api/recommendations' : ($type === 'similar' ? '/api/recommendations/similar/' . $packageId : '/api/recommendations/trending') }}';
                let response = await fetch(url + '?limit={{ $limit }}', {
                    headers: {
                        'Authorization': 'Bearer ' + localStorage.getItem('token'),
                        'Accept': 'application/json'
                    }
                });
                if (!response.ok) throw new Error('Failed to load recommendations');
                let data = await response.json();
                this.recommendations = data.{{ $type === 'personal' ? 'recommendations' : ($type === 'similar' ? 'similar_packages' : 'trending_packages') }} || [];
            } catch (e) {
                this.error = e.message;
            } finally {
                this.loading = false;
            }
        }
     }"
     x-init="loadRecommendations()">
    
    <div class="flex items-center justify-between mb-4">
        <h2 class="text-2xl font-bold text-gray-800">{{ $title }}</h2>
        @if($type === 'personal')
            <button @click="loadRecommendations()" 
                    class="text-blue-600 hover:text-blue-700 text-sm font-medium">
                <i class="fas fa-sync-alt mr-1"></i> Refresh
            </button>
        @endif
    </div>
    
    <template x-if="loading">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            @for($i = 1; $i <= $limit; $i++)
                <div class="bg-gray-100 rounded-lg h-80 animate-pulse"></div>
            @endfor
        </div>
    </template>
    
    <template x-if="error">
        <div class="bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-lg">
            <i class="fas fa-exclamation-circle mr-2"></i>
            <span x-text="error"></span>
        </div>
    </template>
    
    <template x-if="!loading && !error && recommendations.length > 0">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <template x-for="rec in recommendations" :key="rec.package_id">
                <div class="recommendation-card-wrapper">
                    @php
                        // This will be replaced by Alpine.js dynamic content
                        // For now, we'll use a placeholder that gets replaced
                    @endphp
                    <div x-html="renderRecommendationCard(rec)"></div>
                </div>
            </template>
        </div>
    </template>
    
    <template x-if="!loading && !error && recommendations.length === 0">
        <div class="bg-gray-50 border border-gray-200 text-gray-600 px-4 py-8 rounded-lg text-center">
            <i class="fas fa-box-open text-4xl mb-2"></i>
            <p>No recommendations available at this time.</p>
        </div>
    </template>
</div>

<script>
function renderRecommendationCard(rec) {
    const imageUrl = rec.primary_image || '/images/placeholder-package.jpg';
    const price = rec.price || 0;
    const originalPrice = rec.original_price || price;
    const hasDiscount = originalPrice > price;
    const duration = (rec.duration_days || 0) + 'd ' + (rec.duration_nights || 0) + 'n';
    const score = rec.score || 0;
    const reason = rec.reason || 'Recommended for you';
    
    return `
        <div class="bg-white rounded-lg shadow-md overflow-hidden hover:shadow-lg transition-shadow duration-300 cursor-pointer"
             onclick="window.location.href='/packages/${rec.slug}'">
            <div class="relative">
                <img src="${imageUrl}" alt="${rec.title}" class="w-full h-48 object-cover">
                ${score > 0.7 ? `<div class="absolute top-2 right-2 bg-green-500 text-white text-xs px-2 py-1 rounded-full">${Math.round(score * 100)}% Match</div>` : ''}
                ${hasDiscount ? `<div class="absolute top-2 left-2 bg-red-500 text-white text-xs px-2 py-1 rounded-full">${rec.discount_percentage}% OFF</div>` : ''}
            </div>
            <div class="p-4">
                <h3 class="font-semibold text-lg text-gray-800 mb-1 line-clamp-2">${rec.title}</h3>
                ${rec.destination_name ? `<p class="text-sm text-gray-500 mb-2"><i class="fas fa-map-marker-alt mr-1"></i>${rec.destination_name}</p>` : ''}
                <div class="flex items-center justify-between mb-2">
                    <div class="flex items-center">
                        <i class="fas fa-clock text-gray-400 mr-1"></i>
                        <span class="text-sm text-gray-600">${duration}</span>
                    </div>
                </div>
                <p class="text-xs text-blue-600 mb-2 italic">"${reason}"</p>
                <div class="flex items-center justify-between">
                    <div>
                        ${hasDiscount ? 
                            `<span class="text-lg font-bold text-gray-900">$${price.toFixed(2)}</span>
                             <span class="text-sm text-gray-400 line-through ml-1">$${originalPrice.toFixed(2)}</span>` :
                            `<span class="text-lg font-bold text-gray-900">$${price.toFixed(2)}</span>`
                        }
                    </div>
                    <span class="text-blue-600 text-sm font-medium">View Details →</span>
                </div>
            </div>
        </div>
    `;
}
</script>
