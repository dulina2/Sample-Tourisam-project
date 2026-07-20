<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Package - Smart Tourism Platform</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/trix/1.3.1/trix.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/trix/1.3.1/trix.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
</head>
<body class="bg-gray-100 min-h-screen">
    <div class="flex">
        <!-- Sidebar -->
        @include('layouts.navigation-vendor')
        
        <!-- Main Content -->
        <div class="flex-1 p-8">
            <div class="mb-8">
                <h1 class="text-3xl font-bold text-gray-900">Create New Package</h1>
                <p class="text-gray-600 mt-2">Fill in the details to create your tour package</p>
            </div>

            <form action="{{ route('packages.store') }}" method="POST" enctype="multipart/form-data" id="packageForm">
                @csrf
                
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <!-- Main Form -->
                    <div class="lg:col-span-2 space-y-6">
                        <!-- Basic Information -->
                        <div class="bg-white rounded-lg shadow p-6">
                            <h2 class="text-lg font-semibold text-gray-900 mb-4">Basic Information</h2>
                            
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Package Title *</label>
                                    <input type="text" name="title" required
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                                           placeholder="e.g., 7-Day Paris Adventure">
                                    @error('title')
                                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Description *</label>
                                    <input type="hidden" name="description" id="description" value="{{ old('description') }}">
                                    <trix-editor input="description" class="trix-content border border-gray-300 rounded-lg min-h-48"></trix-editor>
                                    @error('description')
                                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Highlights</label>
                                    <textarea name="highlights" rows="3"
                                              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                                              placeholder="Key highlights of the package...">{{ old('highlights') }}</textarea>
                                </div>
                            </div>
                        </div>

                        <!-- Pricing -->
                        <div class="bg-white rounded-lg shadow p-6">
                            <h2 class="text-lg font-semibold text-gray-900 mb-4">Pricing</h2>
                            
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Price *</label>
                                    <div class="relative">
                                        <span class="absolute left-3 top-2 text-gray-500">$</span>
                                        <input type="number" name="price" step="0.01" min="0" required
                                               class="w-full pl-8 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                                               placeholder="0.00" value="{{ old('price') }}">
                                    </div>
                                    @error('price')
                                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Discount Price</label>
                                    <div class="relative">
                                        <span class="absolute left-3 top-2 text-gray-500">$</span>
                                        <input type="number" name="discount_price" step="0.01" min="0"
                                               class="w-full pl-8 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                                               placeholder="0.00" value="{{ old('discount_price') }}">
                                    </div>
                                    @error('discount_price')
                                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Currency</label>
                                    <select name="currency" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                        <option value="USD" {{ old('currency') == 'USD' ? 'selected' : '' }}>USD</option>
                                        <option value="EUR" {{ old('currency') == 'EUR' ? 'selected' : '' }}>EUR</option>
                                        <option value="GBP" {{ old('currency') == 'GBP' ? 'selected' : '' }}>GBP</option>
                                        <option value="INR" {{ old('currency') == 'INR' ? 'selected' : '' }}>INR</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Duration -->
                        <div class="bg-white rounded-lg shadow p-6">
                            <h2 class="text-lg font-semibold text-gray-900 mb-4">Duration</h2>
                            
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Duration (Days) *</label>
                                    <input type="number" name="duration_days" min="1" required
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                                           value="{{ old('duration_days', 1) }}">
                                    @error('duration_days')
                                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Duration (Nights) *</label>
                                    <input type="number" name="duration_nights" min="0" required
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                                           value="{{ old('duration_nights', 0) }}">
                                    @error('duration_nights')
                                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Dates -->
                        <div class="bg-white rounded-lg shadow p-6">
                            <h2 class="text-lg font-semibold text-gray-900 mb-4">Availability Dates</h2>
                            
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Start Date</label>
                                    <input type="text" name="start_date" id="startDate"
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                                           placeholder="Select start date" value="{{ old('start_date') }}">
                                    @error('start_date')
                                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">End Date</label>
                                    <input type="text" name="end_date" id="endDate"
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                                           placeholder="Select end date" value="{{ old('end_date') }}">
                                    @error('end_date')
                                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Capacity -->
                        <div class="bg-white rounded-lg shadow p-6">
                            <h2 class="text-lg font-semibold text-gray-900 mb-4">Capacity</h2>
                            
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Max Capacity *</label>
                                    <input type="number" name="max_capacity" min="1" required
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                                           value="{{ old('max_capacity', 10) }}">
                                    @error('max_capacity')
                                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Min Participants *</label>
                                    <input type="number" name="min_participants" min="1" required
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                                           value="{{ old('min_participants', 1) }}">
                                    @error('min_participants')
                                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Inclusions -->
                        <div class="bg-white rounded-lg shadow p-6">
                            <div class="flex justify-between items-center mb-4">
                                <h2 class="text-lg font-semibold text-gray-900">Inclusions</h2>
                                <button type="button" onclick="addInclusion('inclusions')" 
                                        class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                                    + Add Inclusion
                                </button>
                            </div>
                            
                            <div id="inclusionsContainer" class="space-y-3">
                                <!-- Inclusions will be added dynamically -->
                            </div>
                        </div>

                        <!-- Exclusions -->
                        <div class="bg-white rounded-lg shadow p-6">
                            <div class="flex justify-between items-center mb-4">
                                <h2 class="text-lg font-semibold text-gray-900">Exclusions</h2>
                                <button type="button" onclick="addInclusion('exclusions')" 
                                        class="text-red-600 hover:text-red-800 text-sm font-medium">
                                    + Add Exclusion
                                </button>
                            </div>
                            
                            <div id="exclusionsContainer" class="space-y-3">
                                <!-- Exclusions will be added dynamically -->
                            </div>
                        </div>

                        <!-- Itinerary -->
                        <div class="bg-white rounded-lg shadow p-6">
                            <div class="flex justify-between items-center mb-4">
                                <h2 class="text-lg font-semibold text-gray-900">Daily Itinerary</h2>
                                <button type="button" onclick="addItineraryDay()" 
                                        class="text-green-600 hover:text-green-800 text-sm font-medium">
                                    + Add Day
                                </button>
                            </div>
                            
                            <div id="itineraryContainer" class="space-y-4">
                                <!-- Itinerary days will be added dynamically -->
                            </div>
                        </div>

                        <!-- Images -->
                        <div class="bg-white rounded-lg shadow p-6">
                            <h2 class="text-lg font-semibold text-gray-900 mb-4">Package Images</h2>
                            
                            <div id="imageDropzone" 
                                 class="border-2 border-dashed border-gray-300 rounded-lg p-8 text-center hover:border-blue-500 transition cursor-pointer">
                                <svg class="w-12 h-12 text-gray-400 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                </svg>
                                <p class="text-gray-600 mb-2">Drag & drop images here or click to browse</p>
                                <p class="text-gray-400 text-sm">Supports: JPEG, PNG, GIF, WebP (Max 5MB each)</p>
                                <input type="file" name="images[]" multiple accept="image/*" class="hidden" id="imageInput">
                            </div>
                            
                            <div id="imagePreviewContainer" class="grid grid-cols-4 gap-4 mt-4">
                                <!-- Image previews will be added dynamically -->
                            </div>
                        </div>
                    </div>

                    <!-- Sidebar -->
                    <div class="space-y-6">
                        <!-- Status -->
                        <div class="bg-white rounded-lg shadow p-6">
                            <h2 class="text-lg font-semibold text-gray-900 mb-4">Publish Settings</h2>
                            
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                                    <select name="status" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                        <option value="draft" {{ old('status') == 'draft' ? 'selected' : '' }}>Draft</option>
                                        <option value="published" {{ old('status') == 'published' ? 'selected' : '' }}>Published</option>
                                        <option value="archived" {{ old('status') == 'archived' ? 'selected' : '' }}>Archived</option>
                                    </select>
                                </div>

                                <div class="flex items-center">
                                    <input type="checkbox" name="featured" id="featured" class="rounded text-blue-600">
                                    <label for="featured" class="ml-2 text-sm text-gray-700">Featured Package</label>
                                </div>
                            </div>
                        </div>

                        <!-- Destination -->
                        <div class="bg-white rounded-lg shadow p-6">
                            <h2 class="text-lg font-semibold text-gray-900 mb-4">Destination</h2>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Select Destination</label>
                                <select name="destination_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                    <option value="">Select destination...</option>
                                    @if(isset($destinations))
                                        @foreach($destinations as $destination)
                                        <option value="{{ $destination->id }}" {{ old('destination_id') == $destination->id ? 'selected' : '' }}>
                                            {{ $destination->name }}
                                        </option>
                                        @endforeach
                                    @endif
                                </select>
                            </div>
                        </div>

                        <!-- Live Preview -->
                        <div class="bg-white rounded-lg shadow p-6">
                            <h2 class="text-lg font-semibold text-gray-900 mb-4">Live Preview</h2>
                            
                            <div id="livePreview" class="border border-gray-200 rounded-lg p-4">
                                <div class="text-center text-gray-400">
                                    <svg class="w-12 h-12 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                    </svg>
                                    <p class="text-sm">Start filling the form to see preview</p>
                                </div>
                            </div>
                        </div>

                        <!-- Actions -->
                        <div class="bg-white rounded-lg shadow p-6">
                            <div class="space-y-3">
                                <button type="submit" 
                                        class="w-full bg-blue-600 text-white py-3 px-4 rounded-lg hover:bg-blue-700 font-medium">
                                    Create Package
                                </button>
                                <a href="{{ route('packages.index') }}" 
                                   class="block w-full text-center bg-gray-200 text-gray-700 py-3 px-4 rounded-lg hover:bg-gray-300 font-medium">
                                    Cancel
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Initialize date picker
        flatpickr('#startDate', {
            dateFormat: 'Y-m-d',
            minDate: 'today',
            onChange: function(selectedDates, dateStr, instance) {
                const endDate = document.getElementById('endDate')._flatpickr;
                if (endDate && selectedDates[0]) {
                    endDate.set('minDate', selectedDates[0]);
                }
            }
        });

        flatpickr('#endDate', {
            dateFormat: 'Y-m-d',
            minDate: 'today'
        });

        // Image upload handling
        const dropzone = document.getElementById('imageDropzone');
        const imageInput = document.getElementById('imageInput');
        const previewContainer = document.getElementById('imagePreviewContainer');

        dropzone.addEventListener('click', () => imageInput.click());
        
        dropzone.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropzone.classList.add('border-blue-500', 'bg-blue-50');
        });

        dropzone.addEventListener('dragleave', () => {
            dropzone.classList.remove('border-blue-500', 'bg-blue-50');
        });

        dropzone.addEventListener('drop', (e) => {
            e.preventDefault();
            dropzone.classList.remove('border-blue-500', 'bg-blue-50');
            handleFiles(e.dataTransfer.files);
        });

        imageInput.addEventListener('change', (e) => {
            handleFiles(e.target.files);
        });

        function handleFiles(files) {
            Array.from(files).forEach(file => {
                if (file.type.startsWith('image/')) {
                    const reader = new FileReader();
                    reader.onload = (e) => {
                        const preview = document.createElement('div');
                        preview.className = 'relative group';
                        preview.innerHTML = `
                            <img src="${e.target.result}" class="w-full h-32 object-cover rounded-lg">
                            <button type="button" onclick="this.parentElement.remove()" 
                                    class="absolute top-2 right-2 bg-red-500 text-white rounded-full p-1 opacity-0 group-hover:opacity-100 transition">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                </svg>
                            </button>
                        `;
                        previewContainer.appendChild(preview);
                    };
                    reader.readAsDataURL(file);
                }
            });
        }

        // Dynamic inclusions/exclusions
        let inclusionCount = 0;
        let exclusionCount = 0;

        function addInclusion(type) {
            const container = document.getElementById(type + 'Container');
            const count = type === 'inclusions' ? ++inclusionCount : ++exclusionCount;
            const color = type === 'inclusions' ? 'blue' : 'red';
            
            const item = document.createElement('div');
            item.className = 'flex gap-2 items-center';
            item.innerHTML = `
                <input type="text" name="${type}[${count}][title]" required
                       class="flex-1 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-${color}-500"
                       placeholder="Title">
                <input type="text" name="${type}[${count}][description]"
                       class="flex-1 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-${color}-500"
                       placeholder="Description (optional)">
                <button type="button" onclick="this.parentElement.remove()" 
                        class="text-gray-400 hover:text-red-500">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            `;
            container.appendChild(item);
        }

        // Dynamic itinerary
        let itineraryCount = 0;

        function addItineraryDay() {
            const container = document.getElementById('itineraryContainer');
            const day = ++itineraryCount;
            
            const dayItem = document.createElement('div');
            dayItem.className = 'border border-gray-200 rounded-lg p-4';
            dayItem.innerHTML = `
                <div class="flex justify-between items-center mb-3">
                    <h3 class="font-medium text-gray-900">Day ${day}</h3>
                    <button type="button" onclick="this.parentElement.parentElement.remove()" 
                            class="text-gray-400 hover:text-red-500">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>
                <div class="space-y-3">
                    <input type="hidden" name="itinerary[${day}][day_number]" value="${day}">
                    <input type="text" name="itinerary[${day}][title]" required
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500"
                           placeholder="Day title (e.g., Arrival in Paris)">
                    <textarea name="itinerary[${day}][description]" rows="2" required
                              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500"
                              placeholder="Day description"></textarea>
                    <div class="grid grid-cols-2 gap-2">
                        <input type="text" name="itinerary[${day}][start_time]" 
                               class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500"
                               placeholder="Start time (e.g., 09:00)">
                        <input type="text" name="itinerary[${day}][end_time]" 
                               class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500"
                               placeholder="End time (e.g., 18:00)">
                    </div>
                    <input type="text" name="itinerary[${day}][location]" 
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500"
                           placeholder="Location">
                </div>
            `;
            container.appendChild(dayItem);
        }

        // Live preview
        const form = document.getElementById('packageForm');
        form.addEventListener('input', updatePreview);

        function updatePreview() {
            const title = form.querySelector('[name="title"]').value;
            const price = form.querySelector('[name="price"]').value;
            const description = document.getElementById('description').value;
            
            const preview = document.getElementById('livePreview');
            
            if (title || price || description) {
                preview.innerHTML = `
                    <div class="space-y-3">
                        ${title ? `<h3 class="font-bold text-gray-900">${title}</h3>` : ''}
                        ${price ? `<p class="text-green-600 font-semibold">$${price}</p>` : ''}
                        ${description ? `<p class="text-sm text-gray-600 line-clamp-3">${description.substring(0, 150)}...</p>` : ''}
                    </div>
                `;
            }
        }

        // Add initial empty fields
        addInclusion('inclusions');
        addInclusion('exclusions');
        addItineraryDay();
    </script>
</body>
</html>
