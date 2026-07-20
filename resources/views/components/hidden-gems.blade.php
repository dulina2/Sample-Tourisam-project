@props([
    'limit' => 6,
])

<div class="hidden-gems-section bg-gradient-to-r from-purple-600 to-indigo-600 rounded-xl p-6 mb-8 text-white"
     x-data="{ 
        gems: [],
        loading: true,
        async loadHiddenGems() {
            this.loading = true;
            try {
                let response = await fetch('/api/recommendations/trending?limit={{ $limit }}&algorithm=content_based', {
                    headers: {
                        'Authorization': 'Bearer ' + localStorage.getItem('token'),
                        'Accept': 'application/json'
                    }
                });
                if (!response.ok) throw new Error('Failed to load hidden gems');
                let data = await response.json();
                // Filter for lower bookings but high views (hidden gems)
                this.gems = (data.trending_packages || []).filter(pkg => 
                    pkg.bookings_count < 10 && pkg.views_count > 50
                ).slice(0, {{ $limit }});
            } catch (e) {
                console.error(e);
            } finally {
                this.loading = false;
            }
        }
     }"
     x-init="loadHiddenGems()">
    
    <div class="flex items-center justify-between mb-4">
        <div>
            <h2 class="text-2xl font-bold">Hidden Gems</h2>
            <p class="text-purple-200 text-sm">Discover unique destinations off the beaten path</p>
        </div>
        <div class="flex items-center">
            <i class="fas fa-gem text-3xl text-yellow-300"></i>
        </div>
    </div>
    
    <template x-if="loading">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            @for($i = 1; $i <= 3; $i++)
                <div class="bg-white/20 rounded-lg h-32 animate-pulse"></div>
            @endfor
        </div>
    </template>
    
    <template x-if="!loading && gems.length > 0">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <template x-for="gem in gems" :key="gem.package_id">
                <div class="bg-white/10 backdrop-blur-sm rounded-lg p-4 hover:bg-white/20 transition-colors cursor-pointer"
                     onclick="window.location.href='/packages/${gem.slug}'">
                    <div class="flex items-center space-x-4">
                        <img :src="gem.primary_image || '/images/placeholder-package.jpg'" 
                             :alt="gem.title"
                             class="w-20 h-20 object-cover rounded-lg">
                        <div class="flex-1">
                            <h3 class="font-semibold text-white mb-1" x-text="gem.title"></h3>
                            <p class="text-purple-200 text-sm mb-2" x-text="gem.destination_name"></p>
                            <div class="flex items-center justify-between">
                                <span class="text-yellow-300 font-bold" x-text="'$' + gem.price.toFixed(2)"></span>
                                <span class="text-xs text-purple-200">
                                    <i class="fas fa-eye mr-1"></i>
                                    <span x-text="gem.views_count"></span> views
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </template>
    
    <template x-if="!loading && gems.length === 0">
        <div class="text-center py-4 text-purple-200">
            <i class="fas fa-search text-2xl mb-2"></i>
            <p>No hidden gems found at this time</p>
        </div>
    </template>
</div>
