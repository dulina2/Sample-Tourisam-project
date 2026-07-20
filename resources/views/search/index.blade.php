@extends('layouts.app')

@section('title', 'Search Packages')

@section('content')
<div class="min-h-screen bg-gray-50">
    <!-- Search Header -->
    <div class="bg-white shadow-sm border-b">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
            <h1 class="text-3xl font-bold text-gray-900 mb-4">Find Your Perfect Trip</h1>
            
            <!-- Search Input -->
            <div class="relative">
                <input 
                    type="text" 
                    id="search-input"
                    class="w-full px-4 py-3 pl-12 text-lg border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                    placeholder="Try: 'Beach vacation under $500 for 4 days' or 'Family-friendly tour in Kandy'"
                    value="{{ request('query') }}"
                    autocomplete="off"
                >
                <svg class="absolute left-4 top-1/2 transform -translate-y-1/2 w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                </svg>
                
                <!-- Search Suggestions Dropdown -->
                <div id="search-suggestions" class="absolute top-full left-0 right-0 mt-2 bg-white rounded-lg shadow-lg border hidden z-50">
                    <div id="suggestions-content" class="max-h-64 overflow-y-auto"></div>
                </div>
            </div>

            <!-- Parsed Filters Display -->
            <div id="parsed-filters" class="mt-4 flex flex-wrap gap-2 hidden">
                <!-- Filters will be dynamically added here -->
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="flex gap-8">
            <!-- Filters Sidebar -->
            <div class="w-64 flex-shrink-0">
                <div class="bg-white rounded-lg shadow p-6 sticky top-4">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-lg font-semibold text-gray-900">Filters</h2>
                        <button id="clear-filters" class="text-sm text-blue-600 hover:text-blue-800">Clear All</button>
                    </div>

                    <!-- Price Range -->
                    <div class="mb-6">
                        <h3 class="font-medium text-gray-900 mb-3">Price Range</h3>
                        <div class="space-y-2">
                            <label class="flex items-center">
                                <input type="radio" name="price_range" value="0-100" class="mr-2">
                                <span class="text-sm text-gray-700">Under $100</span>
                                <span class="ml-auto text-sm text-gray-500" id="price-0-100-count"></span>
                            </label>
                            <label class="flex items-center">
                                <input type="radio" name="price_range" value="100-300" class="mr-2">
                                <span class="text-sm text-gray-700">$100 - $300</span>
                                <span class="ml-auto text-sm text-gray-500" id="price-100-300-count"></span>
                            </label>
                            <label class="flex items-center">
                                <input type="radio" name="price_range" value="300-500" class="mr-2">
                                <span class="text-sm text-gray-700">$300 - $500</span>
                                <span class="ml-auto text-sm text-gray-500" id="price-300-500-count"></span>
                            </label>
                            <label class="flex items-center">
                                <input type="radio" name="price_range" value="500-1000" class="mr-2">
                                <span class="text-sm text-gray-700">$500 - $1000</span>
                                <span class="ml-auto text-sm text-gray-500" id="price-500-1000-count"></span>
                            </label>
                            <label class="flex items-center">
                                <input type="radio" name="price_range" value="1000+" class="mr-2">
                                <span class="text-sm text-gray-700">$1000+</span>
                                <span class="ml-auto text-sm text-gray-500" id="price-1000+-count"></span>
                            </label>
                        </div>
                    </div>

                    <!-- Duration -->
                    <div class="mb-6">
                        <h3 class="font-medium text-gray-900 mb-3">Duration</h3>
                        <div class="space-y-2">
                            <label class="flex items-center">
                                <input type="radio" name="duration" value="1-3" class="mr-2">
                                <span class="text-sm text-gray-700">1-3 days</span>
                                <span class="ml-auto text-sm text-gray-500" id="duration-1-3-count"></span>
                            </label>
                            <label class="flex items-center">
                                <input type="radio" name="duration" value="4-7" class="mr-2">
                                <span class="text-sm text-gray-700">4-7 days</span>
                                <span class="ml-auto text-sm text-gray-500" id="duration-4-7-count"></span>
                            </label>
                            <label class="flex items-center">
                                <input type="radio" name="duration" value="8-14" class="mr-2">
                                <span class="text-sm text-gray-700">8-14 days</span>
                                <span class="ml-auto text-sm text-gray-500" id="duration-8-14-count"></span>
                            </label>
                            <label class="flex items-center">
                                <input type="radio" name="duration" value="15+" class="mr-2">
                                <span class="text-sm text-gray-700">15+ days</span>
                                <span class="ml-auto text-sm text-gray-500" id="duration-15+-count"></span>
                            </label>
                        </div>
                    </div>

                    <!-- Accommodation Type -->
                    <div class="mb-6">
                        <h3 class="font-medium text-gray-900 mb-3">Accommodation</h3>
                        <div class="space-y-2">
                            <label class="flex items-center">
                                <input type="checkbox" name="accommodation" value="luxury" class="mr-2">
                                <span class="text-sm text-gray-700">Luxury</span>
                                <span class="ml-auto text-sm text-gray-500" id="accommodation-luxury-count"></span>
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" name="accommodation" value="budget" class="mr-2">
                                <span class="text-sm text-gray-700">Budget</span>
                                <span class="ml-auto text-sm text-gray-500" id="accommodation-budget-count"></span>
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" name="accommodation" value="eco" class="mr-2">
                                <span class="text-sm text-gray-700">Eco-friendly</span>
                                <span class="ml-auto text-sm text-gray-500" id="accommodation-eco-count"></span>
                            </label>
                        </div>
                    </div>

                    <!-- Meal Plan -->
                    <div class="mb-6">
                        <h3 class="font-medium text-gray-900 mb-3">Meal Plan</h3>
                        <div class="space-y-2">
                            <label class="flex items-center">
                                <input type="checkbox" name="meal_plan" value="full_board" class="mr-2">
                                <span class="text-sm text-gray-700">Full Board</span>
                                <span class="ml-auto text-sm text-gray-500" id="meal-full_board-count"></span>
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" name="meal_plan" value="half_board" class="mr-2">
                                <span class="text-sm text-gray-700">Half Board</span>
                                <span class="ml-auto text-sm text-gray-500" id="meal-half_board-count"></span>
                            </label>
                            <label class="flex items-center">
                                <input type="checkbox" name="meal_plan" value="breakfast_only" class="mr-2">
                                <span class="text-sm text-gray-700">Breakfast Only</span>
                                <span class="ml-auto text-sm text-gray-500" id="meal-breakfast_only-count"></span>
                            </label>
                        </div>
                    </div>

                    <!-- Activities -->
                    <div class="mb-6">
                        <h3 class="font-medium text-gray-900 mb-3">Activities</h3>
                        <div id="activities-filters" class="space-y-2 max-h-48 overflow-y-auto">
                            <!-- Activities will be dynamically loaded -->
                        </div>
                    </div>
                </div>
            </div>

            <!-- Search Results -->
            <div class="flex-1">
                <!-- Results Header -->
                <div class="flex items-center justify-between mb-6">
                    <div>
                        <p class="text-gray-600">
                            <span id="results-count">0</span> packages found
                            <span id="search-query-display" class="hidden">for "<span></span>"</span>
                        </p>
                    </div>
                    <div class="flex items-center gap-4">
                        <select id="sort-by" class="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500">
                            <option value="relevance">Relevance</option>
                            <option value="price_low">Price: Low to High</option>
                            <option value="price_high">Price: High to Low</option>
                            <option value="duration">Duration</option>
                            <option value="rating">Rating</option>
                            <option value="popularity">Popularity</option>
                        </select>
                        <button id="near-me-btn" class="px-4 py-2 bg-blue-600 text-white rounded-lg text-sm hover:bg-blue-700 flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            </svg>
                            Near Me
                        </button>
                    </div>
                </div>

                <!-- Loading State -->
                <div id="loading-state" class="hidden">
                    <div class="flex items-center justify-center py-12">
                        <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600"></div>
                    </div>
                </div>

                <!-- Empty State -->
                <div id="empty-state" class="hidden">
                    <div class="text-center py-12">
                        <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <h3 class="mt-2 text-sm font-medium text-gray-900">No results found</h3>
                        <p class="mt-1 text-sm text-gray-500">Try adjusting your search or filters</p>
                    </div>
                </div>

                <!-- Results Grid -->
                <div id="results-grid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <!-- Package cards will be dynamically loaded -->
                </div>

                <!-- Pagination -->
                <div id="pagination" class="mt-8 flex justify-center">
                    <!-- Pagination will be dynamically loaded -->
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    let searchTimeout;
    let currentPage = 1;
    let currentQuery = '';
    let currentFilters = {};
    let currentSort = 'relevance';

    const searchInput = document.getElementById('search-input');
    const suggestionsDropdown = document.getElementById('search-suggestions');
    const suggestionsContent = document.getElementById('suggestions-content');
    const resultsGrid = document.getElementById('results-grid');
    const loadingState = document.getElementById('loading-state');
    const emptyState = document.getElementById('empty-state');
    const resultsCount = document.getElementById('results-count');
    const searchQueryDisplay = document.getElementById('search-query-display');
    const sortBySelect = document.getElementById('sort-by');

    // Debounced search
    searchInput.addEventListener('input', function() {
        clearTimeout(searchTimeout);
        const query = this.value;
        
        if (query.length >= 2) {
            searchTimeout = setTimeout(() => {
                fetchSuggestions(query);
            }, 300);
        } else {
            suggestionsDropdown.classList.add('hidden');
        }
    });

    // Search on Enter
    searchInput.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            suggestionsDropdown.classList.add('hidden');
            performSearch(this.value);
        }
    });

    // Fetch suggestions
    async function fetchSuggestions(query) {
        try {
            const response = await fetch(`/search/suggestions?query=${encodeURIComponent(query)}`);
            const data = await response.json();
            
            if (data.success && data.data.length > 0) {
                suggestionsContent.innerHTML = data.data.map(item => `
                    <div class="px-4 py-3 hover:bg-gray-100 cursor-pointer flex items-center justify-between" onclick="selectSuggestion('${item.text}')">
                        <div>
                            <div class="font-medium text-gray-900">${item.text}</div>
                            <div class="text-sm text-gray-500">${item.subtitle}</div>
                        </div>
                        <span class="text-xs px-2 py-1 bg-gray-100 rounded-full">${item.type}</span>
                    </div>
                `).join('');
                suggestionsDropdown.classList.remove('hidden');
            } else {
                suggestionsDropdown.classList.add('hidden');
            }
        } catch (error) {
            console.error('Error fetching suggestions:', error);
        }
    }

    // Select suggestion
    function selectSuggestion(text) {
        searchInput.value = text;
        suggestionsDropdown.classList.add('hidden');
        performSearch(text);
    }

    // Perform search
    async function performSearch(query, page = 1) {
        currentQuery = query;
        currentPage = page;
        
        loadingState.classList.remove('hidden');
        resultsGrid.innerHTML = '';
        emptyState.classList.add('hidden');
        
        if (query) {
            searchQueryDisplay.classList.remove('hidden');
            searchQueryDisplay.querySelector('span').textContent = query;
        } else {
            searchQueryDisplay.classList.add('hidden');
        }

        try {
            const response = await fetch(`/search?query=${encodeURIComponent(query)}&page=${page}&per_page=12&sort_by=${currentSort}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({
                    filters: currentFilters
                })
            });
            
            const data = await response.json();
            
            loadingState.classList.add('hidden');
            
            if (data.success) {
                resultsCount.textContent = data.data.pagination.total;
                
                // Update parsed filters display
                updateParsedFilters(data.data.parsed_filters);
                
                // Update facets
                updateFacets(data.data.facets);
                
                if (data.data.results.length > 0) {
                    renderResults(data.data.results);
                    renderPagination(data.data.pagination);
                } else {
                    emptyState.classList.remove('hidden');
                }
            }
        } catch (error) {
            console.error('Error performing search:', error);
            loadingState.classList.add('hidden');
        }
    }

    // Render results
    function renderResults(results) {
        resultsGrid.innerHTML = results.map(package => `
            <div class="bg-white rounded-lg shadow overflow-hidden hover:shadow-lg transition-shadow cursor-pointer" onclick="viewPackage(${package.id}, '${currentQuery}')">
                <div class="relative">
                    <img src="${package.primary_image?.image_url || '/placeholder.jpg'}" alt="${package.title}" class="w-full h-48 object-cover">
                    ${package.discount_price ? `
                        <div class="absolute top-2 right-2 bg-red-500 text-white px-2 py-1 rounded text-sm font-bold">
                            ${package.discount_percentage}% OFF
                        </div>
                    ` : ''}
                    ${package.featured ? `
                        <div class="absolute top-2 left-2 bg-yellow-500 text-white px-2 py-1 rounded text-sm font-bold">
                            Featured
                        </div>
                    ` : ''}
                </div>
                <div class="p-4">
                    <h3 class="font-semibold text-gray-900 mb-2">${package.title}</h3>
                    <p class="text-sm text-gray-600 mb-2">${package.destination?.name || ''}</p>
                    <div class="flex items-center gap-2 mb-2">
                        <span class="text-sm text-gray-500">${package.duration_days} days</span>
                        <span class="text-gray-300">•</span>
                        <span class="text-sm text-gray-500">${package.accommodation_type || 'Standard'}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <div>
                            ${package.discount_price ? `
                                <span class="text-lg font-bold text-gray-900">$${package.discount_price}</span>
                                <span class="text-sm text-gray-500 line-through ml-1">$${package.price}</span>
                            ` : `
                                <span class="text-lg font-bold text-gray-900">$${package.price}</span>
                            `}
                        </div>
                        <div class="flex items-center text-yellow-500">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"></path>
                            </svg>
                            <span class="text-sm ml-1">${package.rating || '4.5'}</span>
                        </div>
                    </div>
                </div>
            </div>
        `).join('');
    }

    // Render pagination
    function renderPagination(pagination) {
        const paginationEl = document.getElementById('pagination');
        
        if (pagination.last_page <= 1) {
            paginationEl.innerHTML = '';
            return;
        }

        let html = '<div class="flex gap-2">';
        
        // Previous button
        html += `<button onclick="performSearch(currentQuery, ${pagination.current_page - 1})" 
                    class="px-3 py-2 border rounded ${pagination.current_page === 1 ? 'text-gray-400 cursor-not-allowed' : 'hover:bg-gray-100'}"
                    ${pagination.current_page === 1 ? 'disabled' : ''}>
                    Previous
                </button>`;
        
        // Page numbers
        for (let i = 1; i <= pagination.last_page; i++) {
            if (i === 1 || i === pagination.last_page || (i >= pagination.current_page - 1 && i <= pagination.current_page + 1)) {
                html += `<button onclick="performSearch(currentQuery, ${i})" 
                            class="px-3 py-2 border rounded ${i === pagination.current_page ? 'bg-blue-600 text-white' : 'hover:bg-gray-100'}">
                            ${i}
                        </button>`;
            } else if (i === pagination.current_page - 2 || i === pagination.current_page + 2) {
                html += '<span class="px-2">...</span>';
            }
        }
        
        // Next button
        html += `<button onclick="performSearch(currentQuery, ${pagination.current_page + 1})" 
                    class="px-3 py-2 border rounded ${pagination.current_page === pagination.last_page ? 'text-gray-400 cursor-not-allowed' : 'hover:bg-gray-100'}"
                    ${pagination.current_page === pagination.last_page ? 'disabled' : ''}>
                    Next
                </button>`;
        
        html += '</div>';
        paginationEl.innerHTML = html;
    }

    // Update parsed filters display
    function updateParsedFilters(filters) {
        const container = document.getElementById('parsed-filters');
        const tags = [];
        
        if (filters.location) tags.push({ label: filters.location, type: 'location' });
        if (filters.type) tags.push({ label: filters.type, type: 'type' });
        if (filters.max_price) tags.push({ label: `Under $${filters.max_price}`, type: 'price' });
        if (filters.duration) tags.push({ label: `${filters.duration} days`, type: 'duration' });
        if (filters.group) tags.push({ label: filters.group, type: 'group' });
        if (filters.mood) tags.push({ label: filters.mood, type: 'mood' });
        
        if (tags.length > 0) {
            container.innerHTML = tags.map(tag => `
                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-blue-100 text-blue-800">
                    ${tag.label}
                    <button onclick="removeFilter('${tag.type}')" class="ml-2 text-blue-600 hover:text-blue-800">×</button>
                </span>
            `).join('');
            container.classList.remove('hidden');
        } else {
            container.classList.add('hidden');
        }
    }

    // Update facets
    function updateFacets(facets) {
        // Update price counts
        facets.price_ranges.forEach(range => {
            const el = document.getElementById(`price-${range.min}-${range.max}-count`) || 
                      document.getElementById(`price-${range.min}+-count`);
            if (el) el.textContent = range.count;
        });
        
        // Update duration counts
        facets.duration_ranges.forEach(range => {
            const el = document.getElementById(`duration-${range.min}-${range.max}-count`) || 
                      document.getElementById(`duration-${range.min}+-count`);
            if (el) el.textContent = range.count;
        });
        
        // Update accommodation counts
        facets.accommodation_types.forEach(type => {
            const el = document.getElementById(`accommodation-${type.value}-count`);
            if (el) el.textContent = type.count;
        });
        
        // Update meal plan counts
        facets.meal_plans.forEach(plan => {
            const el = document.getElementById(`meal-${plan.value}-count`);
            if (el) el.textContent = plan.count;
        });
        
        // Update activities
        const activitiesContainer = document.getElementById('activities-filters');
        activitiesContainer.innerHTML = facets.activities.map(activity => `
            <label class="flex items-center">
                <input type="checkbox" name="activities" value="${activity.value}" class="mr-2">
                <span class="text-sm text-gray-700">${activity.label}</span>
                <span class="ml-auto text-sm text-gray-500">${activity.count}</span>
            </label>
        `).join('');
    }

    // View package
    function viewPackage(id, query) {
        // Track click
        fetch('/search/track-click', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            },
            body: JSON.stringify({
                package_id: id,
                search_query: query
            })
        });
        
        window.location.href = `/packages/${id}`;
    }

    // Sort change
    sortBySelect.addEventListener('change', function() {
        currentSort = this.value;
        performSearch(currentQuery, currentPage);
    });

    // Near Me button
    document.getElementById('near-me-btn').addEventListener('click', function() {
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                async (position) => {
                    const response = await fetch(`/search/near-me?latitude=${position.coords.latitude}&longitude=${position.coords.longitude}`);
                    const data = await response.json();
                    if (data.success) {
                        resultsCount.textContent = data.data.pagination.total;
                        renderResults(data.data.results);
                        renderPagination(data.data.pagination);
                    }
                },
                (error) => {
                    alert('Unable to get your location. Please enable location services.');
                }
            );
        } else {
            alert('Geolocation is not supported by your browser.');
        }
    });

    // Clear filters
    document.getElementById('clear-filters').addEventListener('click', function() {
        currentFilters = {};
        document.querySelectorAll('input[type="checkbox"], input[type="radio"]').forEach(el => {
            el.checked = false;
        });
        performSearch(currentQuery, currentPage);
    });

    // Initial search if query exists
    if (searchInput.value) {
        performSearch(searchInput.value);
    }
</script>
@endpush
