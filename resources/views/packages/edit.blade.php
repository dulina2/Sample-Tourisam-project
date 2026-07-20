<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Package - {{ $package->title }}</title>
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
                <a href="{{ route('packages.show', $package) }}" class="text-blue-600 hover:text-blue-800 mb-2 inline-block">
                    ← Back to Package
                </a>
                <h1 class="text-3xl font-bold text-gray-900">Edit Package</h1>
                <p class="text-gray-600 mt-2">Update your tour package details</p>
            </div>

            <form action="{{ route('packages.update', $package) }}" method="POST" enctype="multipart/form-data" id="packageForm"
                  data-inclusion-count="{{ $package->inclusions->count() }}"
                  data-exclusion-count="{{ $package->exclusions->count() }}">
                @csrf
                @method('PUT')
                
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
                                           value="{{ old('title', $package->title) }}"
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                                           placeholder="e.g., 7-Day Paris Adventure">
                                    @error('title')
                                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Description *</label>
                                    <input type="hidden" name="description" id="description" value="{{ old('description', $package->description) }}">
                                    <trix-editor input="description" class="trix-content border border-gray-300 rounded-lg min-h-48">{{ $package->description }}</trix-editor>
                                    @error('description')
                                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Highlights</label>
                                    <textarea name="highlights" rows="3"
                                              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                                              placeholder="Key highlights of the package...">{{ old('highlights', $package->highlights) }}</textarea>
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
                                               value="{{ old('price', $package->price) }}"
                                               class="w-full pl-8 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                                               placeholder="0.00">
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
                                               value="{{ old('discount_price', $package->discount_price) }}"
                                               class="w-full pl-8 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                                               placeholder="0.00">
                                    </div>
                                    @error('discount_price')
                                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Currency</label>
                                    <select name="currency" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                        <option value="USD" {{ old('currency', $package->currency) == 'USD' ? 'selected' : '' }}>USD</option>
                                        <option value="EUR" {{ old('currency', $package->currency) == 'EUR' ? 'selected' : '' }}>EUR</option>
                                        <option value="GBP" {{ old('currency', $package->currency) == 'GBP' ? 'selected' : '' }}>GBP</option>
                                        <option value="INR" {{ old('currency', $package->currency) == 'INR' ? 'selected' : '' }}>INR</option>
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
                                           value="{{ old('duration_days', $package->duration_days) }}"
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                    @error('duration_days')
                                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Duration (Nights) *</label>
                                    <input type="number" name="duration_nights" min="0" required
                                           value="{{ old('duration_nights', $package->duration_nights) }}"
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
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
                                           value="{{ old('start_date', $package->start_date ? $package->start_date->format('Y-m-d') : '') }}"
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                                           placeholder="Select start date">
                                    @error('start_date')
                                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">End Date</label>
                                    <input type="text" name="end_date" id="endDate"
                                           value="{{ old('end_date', $package->end_date ? $package->end_date->format('Y-m-d') : '') }}"
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                                           placeholder="Select end date">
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
                                           value="{{ old('max_capacity', $package->max_capacity) }}"
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                                    @error('max_capacity')
                                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Min Participants *</label>
                                    <input type="number" name="min_participants" min="1" required
                                           value="{{ old('min_participants', $package->min_participants) }}"
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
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
                            
                            <div id="inclusionsContainer" data-inclusion-count="{{ $package->inclusions->count() }}" class="space-y-3">
                                @foreach($package->inclusions as $index => $inclusion)
                                <div class="flex gap-2 items-center">
                                    <input type="text" name="inclusions[{{ $index }}][title]" required
                                           value="{{ $inclusion->title }}"
                                           class="flex-1 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                                           placeholder="Title">
                                    <input type="text" name="inclusions[{{ $index }}][description]"
                                           value="{{ $inclusion->description }}"
                                           class="flex-1 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                                           placeholder="Description (optional)">
                                    <button type="button" onclick="this.parentElement.remove()" 
                                            class="text-gray-400 hover:text-red-500">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                        </svg>
                                    </button>
                                </div>
                                @endforeach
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
                                @foreach($package->exclusions as $index => $exclusion)
                                <div class="flex gap-2 items-center">
                                    <input type="text" name="exclusions[{{ $index }}][title]" required
                                           value="{{ $exclusion->title }}"
                                           class="flex-1 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500"
                                           placeholder="Title">
                                    <input type="text" name="exclusions[{{ $index }}][description]"
                                           value="{{ $exclusion->description }}"
                                           class="flex-1 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500"
                                           placeholder="Description (optional)">
                                    <button type="button" onclick="this.parentElement.remove()" 
                                            class="text-gray-400 hover:text-red-500">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                        </svg>
                                    </button>
                                </div>
                                @endforeach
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
                            
                            <div id="itineraryContainer" data-itinerary-count="{{ $package->itinerary->count() }}" class="space-y-4">
                                @foreach($package->itinerary as $day)
                                <div class="border border-gray-200 rounded-lg p-4">
                                    <div class="flex justify-between items-center mb-3">
                                        <h3 class="font-medium text-gray-900">Day {{ $day->day_number }}</h3>
                                        <button type="button" onclick="this.parentElement.parentElement.remove()" 
                                                class="text-gray-400 hover:text-red-500">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                            </svg>
                                        </button>
                                    </div>
                                    <div class="space-y-3">
                                        <input type="hidden" name="itinerary[{{ $day->id }}][day_number]" value="{{ $day->day_number }}">
                                        <input type="text" name="itinerary[{{ $day->id }}][title]" required
                                               value="{{ $day->title }}"
                                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500"
                                               placeholder="Day title (e.g., Arrival in Paris)">
                                        <textarea name="itinerary[{{ $day->id }}][description]" rows="2" required
                                                  class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500"
                                                  placeholder="Day description">{{ $day->description }}</textarea>
                                        <div class="grid grid-cols-2 gap-2">
                                            <input type="text" name="itinerary[{{ $day->id }}][start_time]" 
                                                   value="{{ $day->start_time ? $day->start_time->format('H:i') : '' }}"
                                                   class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500"
                                                   placeholder="Start time (e.g., 09:00)">
                                            <input type="text" name="itinerary[{{ $day->id }}][end_time]" 
                                                   value="{{ $day->end_time ? $day->end_time->format('H:i') : '' }}"
                                                   class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500"
                                                   placeholder="End time (e.g., 18:00)">
                                        </div>
                                        <input type="text" name="itinerary[{{ $day->id }}][location]" 
                                               value="{{ $day->location }}"
                                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500"
                                               placeholder="Location">
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        </div>

                        <!-- Images -->
                        <div class="bg-white rounded-lg shadow p-6">
                            <h2 class="text-lg font-semibold text-gray-900 mb-4">Package Images</h2>
                            
                            <!-- Existing Images -->
                            @if($package->images->count() > 0)
                            <div class="grid grid-cols-4 gap-4 mb-4">
                                @foreach($package->images as $image)
                                <div class="relative group">
                                    <img src="{{ $image->image_url }}" alt="{{ $image->alt_text }}" 
                                         class="w-full h-32 object-cover rounded-lg">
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
                            @endif
                            
                            <!-- Upload New Images -->
                            <div id="imageDropzone" 
                                 class="border-2 border-dashed border-gray-300 rounded-lg p-8 text-center hover:border-blue-500 transition cursor-pointer">
                                <svg class="w-12 h-12 text-gray-400 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                </svg>
                                <p class="text-gray-600 mb-2">Drag & drop new images here or click to browse</p>
                                <p class="text-gray-400 text-sm">Supports: JPEG, PNG, GIF, WebP (Max 5MB each)</p>
                                <input type="file" name="images[]" multiple accept="image/*" class="hidden" id="imageInput">
                            </div>
                            
                            <div id="imagePreviewContainer" class="grid grid-cols-4 gap-4 mt-4">
                                <!-- New image previews will be added dynamically -->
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
                                        <option value="draft" {{ old('status', $package->status) == 'draft' ? 'selected' : '' }}>Draft</option>
                                        <option value="published" {{ old('status', $package->status) == 'published' ? 'selected' : '' }}>Published</option>
                                        <option value="archived" {{ old('status', $package->status) == 'archived' ? 'selected' : '' }}>Archived</option>
                                        <option value="sold_out" {{ old('status', $package->status) == 'sold_out' ? 'selected' : '' }}>Sold Out</option>
                                    </select>
                                </div>

                                <div class="flex items-center">
                                    <input type="checkbox" name="featured" id="featured" class="rounded text-blue-600" {{ $package->featured ? 'checked' : '' }}>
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
                                        <option value="{{ $destination->id }}" {{ old('destination_id', $package->destination_id) == $destination->id ? 'selected' : '' }}>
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
                                <div class="space-y-3">
                                    <h3 class="font-bold text-gray-900">{{ $package->title }}</h3>
                                    <p class="text-green-600 font-semibold">
                                        @if($package->discount_price)
                                        <span class="line-through text-gray-400 text-lg mr-2">${{ number_format($package->price, 2) }}</span>
                                        <span>${{ number_format($package->discount_price, 2) }}</span>
                                        @else
                                        <span>${{ number_format($package->price, 2) }}</span>
                                        @endif
                                    </p>
                                    <p class="text-sm text-gray-600 line-clamp-3">{{ Str::limit(strip_tags($package->description), 150) }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Actions -->
                        <div class="bg-white rounded-lg shadow p-6">
                            <div class="space-y-3">
                                <button type="submit" 
                                        class="w-full bg-blue-600 text-white py-3 px-4 rounded-lg hover:bg-blue-700 font-medium">
                                    Update Package
                                </button>
                                <a href="{{ route('packages.show', $package) }}" 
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
        const form = document.getElementById('packageForm');
        let inclusionCount = parseInt(form.dataset.inclusionCount) || 0;
        let exclusionCount = parseInt(form.dataset.exclusionCount) || 0;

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
        let itineraryCount = parseInt(document.getElementById('itineraryContainer').dataset.itineraryCount) || 0;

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
                    <input type="hidden" name="itinerary[new_${day}][day_number]" value="${day}">
                    <input type="text" name="itinerary[new_${day}][title]" required
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500"
                           placeholder="Day title (e.g., Arrival in Paris)">
                    <textarea name="itinerary[new_${day}][description]" rows="2" required
                              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500"
                              placeholder="Day description"></textarea>
                    <div class="grid grid-cols-2 gap-2">
                        <input type="text" name="itinerary[new_${day}][start_time]" 
                               class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500"
                               placeholder="Start time (e.g., 09:00)">
                        <input type="text" name="itinerary[new_${day}][end_time]" 
                               class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500"
                               placeholder="End time (e.g., 18:00)">
                    </div>
                    <input type="text" name="itinerary[new_${day}][location]" 
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500"
                           placeholder="Location">
                </div>
            `;
            container.appendChild(dayItem);
        }

        // Live preview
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
    </script>
</body>
</html>
