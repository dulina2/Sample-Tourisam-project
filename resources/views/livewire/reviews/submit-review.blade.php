<div class="bg-white rounded-lg shadow-md p-6">
    @if($showSuccessMessage)
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
            <strong class="font-bold">Success!</strong>
            <span class="block sm:inline">Your review has been submitted successfully.</span>
        </div>
    @endif

    @if($errorMessage)
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
            <strong class="font-bold">Error!</strong>
            <span class="block sm:inline">{{ $errorMessage }}</span>
        </div>
    @endif

    <form wire:submit.prevent="submitReview">
        <!-- Overall Rating -->
        <div class="mb-6">
            <label class="block text-gray-700 font-semibold mb-2">Overall Rating *</label>
            <div class="flex items-center space-x-2">
                @for($i = 1; $i <= 5; $i++)
                    <button type="button" 
                            wire:click="setRating({{ $i }})"
                            class="text-3xl focus:outline-none transition-transform hover:scale-110 {{ $i <= $rating ? 'text-yellow-400' : 'text-gray-300' }}">
                        ★
                    </button>
                @endfor
                <span class="ml-2 text-gray-600">{{ $rating }}/5</span>
            </div>
            @error('rating') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
        </div>

        <!-- Individual Aspect Ratings -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
            <div>
                <label class="block text-gray-700 font-semibold mb-2">Value for Money</label>
                <div class="flex items-center space-x-1">
                    @for($i = 1; $i <= 5; $i++)
                        <button type="button" 
                                wire:click="$set('valueRating', {{ $i }})"
                                class="text-xl focus:outline-none {{ $i <= ($valueRating ?? 0) ? 'text-yellow-400' : 'text-gray-300' }}">
                            ★
                        </button>
                    @endfor
                </div>
            </div>
            <div>
                <label class="block text-gray-700 font-semibold mb-2">Service Quality</label>
                <div class="flex items-center space-x-1">
                    @for($i = 1; $i <= 5; $i++)
                        <button type="button" 
                                wire:click="$set('serviceRating', {{ $i }})"
                                class="text-xl focus:outline-none {{ $i <= ($serviceRating ?? 0) ? 'text-yellow-400' : 'text-gray-300' }}">
                            ★
                        </button>
                    @endfor
                </div>
            </div>
            <div>
                <label class="block text-gray-700 font-semibold mb-2">Cleanliness</label>
                <div class="flex items-center space-x-1">
                    @for($i = 1; $i <= 5; $i++)
                        <button type="button" 
                                wire:click="$set('cleanlinessRating', {{ $i }})"
                                class="text-xl focus:outline-none {{ $i <= ($cleanlinessRating ?? 0) ? 'text-yellow-400' : 'text-gray-300' }}">
                            ★
                        </button>
                    @endfor
                </div>
            </div>
            <div>
                <label class="block text-gray-700 font-semibold mb-2">Location</label>
                <div class="flex items-center space-x-1">
                    @for($i = 1; $i <= 5; $i++)
                        <button type="button" 
                                wire:click="$set('locationRating', {{ $i }})"
                                class="text-xl focus:outline-none {{ $i <= ($locationRating ?? 0) ? 'text-yellow-400' : 'text-gray-300' }}">
                            ★
                        </button>
                    @endfor
                </div>
            </div>
        </div>

        <!-- Comment -->
        <div class="mb-6">
            <label class="block text-gray-700 font-semibold mb-2">Your Review *</label>
            <textarea wire:model="comment" 
                      class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                      rows="5"
                      placeholder="Share your experience with this package..."></textarea>
            @error('comment') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
            <p class="text-sm text-gray-500 mt-1">{{ strlen($comment) }}/2000 characters</p>
        </div>

        <!-- Photo Upload -->
        <div class="mb-6">
            <label class="block text-gray-700 font-semibold mb-2">Add Photos (Optional)</label>
            <div class="border-2 border-dashed border-gray-300 rounded-lg p-4 text-center">
                <input type="file" 
                       wire:model="photos" 
                       multiple
                       accept="image/jpeg,image/png,image/jpg,image/gif"
                       class="hidden" 
                       id="photo-upload">
                <label for="photo-upload" class="cursor-pointer">
                    <div class="text-gray-500">
                        <svg class="mx-auto h-12 w-12 text-gray-400" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                            <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        <p class="mt-1 text-sm">Click to upload photos</p>
                        <p class="text-xs text-gray-400">JPEG, PNG, GIF up to 5MB each (max 5 photos)</p>
                    </div>
                </label>
            </div>

            <!-- Photo Preview -->
            @if(count($photos) > 0)
                <div class="mt-4 grid grid-cols-5 gap-2">
                    @foreach($photos as $index => $photo)
                        <div class="relative">
                            <img src="{{ $photo->temporaryUrl() }}" class="w-full h-20 object-cover rounded">
                            <button type="button" 
                                    wire:click="removePhoto({{ $index }})"
                                    class="absolute top-1 right-1 bg-red-500 text-white rounded-full w-5 h-5 flex items-center justify-center text-xs hover:bg-red-600">
                                ×
                            </button>
                        </div>
                    @endforeach
                </div>
            @endif
            @error('photos') <span class="text-red-500 text-sm">{{ $message }}</span> @enderror
        </div>

        <!-- Verified Purchase Badge -->
        @if($isVerified)
            <div class="mb-4 bg-green-50 border border-green-200 rounded-lg p-3 flex items-center">
                <svg class="w-5 h-5 text-green-600 mr-2" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                </svg>
                <span class="text-green-700 text-sm font-medium">Verified Purchase</span>
            </div>
        @endif

        <!-- Submit Button -->
        <button type="submit" 
                class="w-full bg-blue-600 text-white py-3 px-4 rounded-lg font-semibold hover:bg-blue-700 transition-colors focus:outline-none focus:ring-2 focus:ring-blue-500">
            Submit Review
        </button>
    </form>
</div>
