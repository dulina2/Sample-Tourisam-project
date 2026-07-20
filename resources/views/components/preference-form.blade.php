@props([
    'userId' => null,
])

<div class="preference-form bg-white rounded-lg shadow-md p-6"
     x-data="{ 
        preferences: {
            preferred_destinations: [],
            preferred_activities: [],
            min_price: null,
            max_price: null,
            min_duration: null,
            max_duration: null,
            travel_style: null,
            group_type: null
        },
        naturalInput: '',
        loading: false,
        message: null,
        messageType: 'success',
        travelStyles: [
            { value: 'adventure', label: 'Adventure' },
            { value: 'relaxation', label: 'Relaxation' },
            { value: 'cultural', label: 'Cultural' },
            { value: 'luxury', label: 'Luxury' },
            { value: 'budget', label: 'Budget' },
            { value: 'family', label: 'Family-friendly' },
            { value: 'romantic', label: 'Romantic' },
            { value: 'solo', label: 'Solo Travel' },
        ],
        groupTypes: [
            { value: 'solo', label: 'Solo' },
            { value: 'couple', label: 'Couple' },
            { value: 'family', label: 'Family' },
            { value: 'group', label: 'Group' },
            { value: 'friends', label: 'Friends' },
        ],
        async loadPreferences() {
            try {
                let response = await fetch('/api/recommendations/preferences', {
                    headers: {
                        'Authorization': 'Bearer ' + localStorage.getItem('token'),
                        'Accept': 'application/json'
                    }
                });
                if (!response.ok) return;
                let data = await response.json();
                if (data.preferences) {
                    this.preferences = { ...this.preferences, ...data.preferences };
                }
            } catch (e) {
                console.error(e);
            }
        },
        async savePreferences() {
            this.loading = true;
            this.message = null;
            try {
                let response = await fetch('/api/recommendations/preferences', {
                    method: 'PUT',
                    headers: {
                        'Authorization': 'Bearer ' + localStorage.getItem('token'),
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(this.preferences)
                });
                if (!response.ok) throw new Error('Failed to save preferences');
                this.message = 'Preferences saved successfully!';
                this.messageType = 'success';
            } catch (e) {
                this.message = 'Failed to save preferences';
                this.messageType = 'error';
            } finally {
                this.loading = false;
                setTimeout(() => this.message = null, 3000);
            }
        },
        async extractFromText() {
            if (!this.naturalInput.trim()) return;
            this.loading = true;
            this.message = null;
            try {
                let response = await fetch('/api/recommendations/preferences/extract', {
                    method: 'POST',
                    headers: {
                        'Authorization': 'Bearer ' + localStorage.getItem('token'),
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ text: this.naturalInput })
                });
                if (!response.ok) throw new Error('Failed to extract preferences');
                let data = await response.json();
                if (data.extracted_preferences) {
                    this.preferences = { ...this.preferences, ...data.extracted_preferences };
                    this.message = 'Preferences extracted from your description!';
                    this.messageType = 'success';
                    this.naturalInput = '';
                }
            } catch (e) {
                this.message = 'Failed to extract preferences';
                this.messageType = 'error';
            } finally {
                this.loading = false;
                setTimeout(() => this.message = null, 3000);
            }
        }
     }"
     x-init="loadPreferences()">
    
    <h3 class="text-xl font-bold text-gray-800 mb-4">
        <i class="fas fa-sliders-h mr-2"></i>Travel Preferences
    </h3>
    
    <template x-if="message">
        <div :class="'mb-4 px-4 py-2 rounded-lg ' + (messageType === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700')">
            <span x-text="message"></span>
        </div>
    </template>
    
    <!-- Natural Language Input -->
    <div class="mb-6">
        <label class="block text-sm font-medium text-gray-700 mb-2">
            Describe your ideal trip (AI will extract preferences)
        </label>
        <div class="flex space-x-2">
            <input type="text" 
                   x-model="naturalInput"
                   placeholder="e.g., I love beach vacations with adventure activities for couples under $2000"
                   class="flex-1 border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500 focus:border-transparent">
            <button @click="extractFromText()"
                    :disabled="loading || !naturalInput.trim()"
                    class="bg-purple-600 hover:bg-purple-700 disabled:bg-gray-400 text-white px-4 py-2 rounded-lg transition-colors">
                <i class="fas fa-magic mr-1"></i> Extract
            </button>
        </div>
    </div>
    
    <!-- Manual Preferences -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Travel Style</label>
            <select x-model="preferences.travel_style"
                    class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
                <option value="">Select style...</option>
                <template x-for="style in travelStyles" :key="style.value">
                    <option :value="style.value" x-text="style.label"></option>
                </template>
            </select>
        </div>
        
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Group Type</label>
            <select x-model="preferences.group_type"
                    class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
                <option value="">Select type...</option>
                <template x-for="type in groupTypes" :key="type.value">
                    <option :value="type.value" x-text="type.label"></option>
                </template>
            </select>
        </div>
    </div>
    
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Min Price ($)</label>
            <input type="number" 
                   x-model.number="preferences.min_price"
                   min="0"
                   class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
        </div>
        
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Max Price ($)</label>
            <input type="number" 
                   x-model.number="preferences.max_price"
                   min="0"
                   class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
        </div>
        
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Min Duration (days)</label>
            <input type="number" 
                   x-model.number="preferences.min_duration"
                   min="1"
                   class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
        </div>
        
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Max Duration (days)</label>
            <input type="number" 
                   x-model.number="preferences.max_duration"
                   min="1"
                   class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-blue-500">
        </div>
    </div>
    
    <div class="mb-6">
        <label class="block text-sm font-medium text-gray-700 mb-2">Preferred Activities</label>
        <div class="flex flex-wrap gap-2">
            <template x-for="activity in ['beach', 'adventure', 'cultural', 'food', 'nature', 'nightlife', 'shopping', 'wellness']">
                <button @click="if(preferences.preferred_activities.includes(activity)) { preferences.preferred_activities = preferences.preferred_activities.filter(a => a !== activity) } else { preferences.preferred_activities.push(activity) }"
                        :class="preferences.preferred_activities.includes(activity) ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700'"
                        class="px-3 py-1 rounded-full text-sm transition-colors"
                        x-text="activity.charAt(0).toUpperCase() + activity.slice(1)">
                </button>
            </template>
        </div>
    </div>
    
    <button @click="savePreferences()"
            :disabled="loading"
            class="w-full bg-blue-600 hover:bg-blue-700 disabled:bg-gray-400 text-white font-medium py-3 rounded-lg transition-colors">
        <i class="fas fa-save mr-2"></i>
        <span x-text="loading ? 'Saving...' : 'Save Preferences'"></span>
    </button>
</div>
