<div>
    <div class="max-w-4xl mx-auto">
        <!-- Progress Steps -->
        <div class="mb-8">
            <div class="flex items-center justify-between">
                @for($i = 1; $i <= $totalSteps; $i++)
                    <div class="flex items-center">
                        <div class="flex items-center justify-center w-10 h-10 rounded-full {{ $currentStep >= $i ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-600' }}">
                            {{ $i }}
                        </div>
                        @if($i < $totalSteps)
                            <div class="w-24 h-1 mx-2 {{ $currentStep > $i ? 'bg-blue-600' : 'bg-gray-200' }}"></div>
                        @endif
                    </div>
                @endfor
            </div>
            <div class="flex justify-between mt-2 text-sm text-gray-600">
                <span class="w-10 text-center">Select</span>
                <span class="w-24 text-center">Travelers</span>
                <span class="w-24 text-center">Add-ons</span>
                <span class="w-24 text-center">Payment</span>
                <span class="w-10 text-center">Done</span>
            </div>
        </div>

        <!-- Step 1: Package & Date Selection -->
        @if($currentStep === 1)
            <div class="bg-white rounded-lg shadow p-6">
                <h2 class="text-2xl font-bold mb-6">Select Package & Date</h2>
                
                @if($package)
                    <div class="mb-6 p-4 bg-gray-50 rounded-lg">
                        <h3 class="font-semibold text-lg">{{ $package->title }}</h3>
                        <p class="text-gray-600">{{ $package->description }}</p>
                        <p class="text-blue-600 font-bold mt-2">Starting from ${{ number_format($package->display_price, 2) }}</p>
                    </div>
                @endif

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Booking Date</label>
                        <input type="date" wire:model="bookingDate" class="w-full border rounded-lg p-3" min="{{ now()->addDay()->format('Y-m-d') }}">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Number of Travelers</label>
                        <input type="number" wire:model="travelersCount" class="w-full border rounded-lg p-3" min="1" max="50">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Start Time (Optional)</label>
                        <input type="time" wire:model="startTime" class="w-full border rounded-lg p-3">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">End Time (Optional)</label>
                        <input type="time" wire:model="endTime" class="w-full border rounded-lg p-3">
                    </div>
                </div>

                <button wire:click="checkAvailability" class="mt-6 w-full bg-blue-600 text-white py-3 rounded-lg hover:bg-blue-700 transition">
                    Check Availability
                </button>

                @if($availabilityCheck)
                    <div class="mt-4 p-4 rounded-lg {{ $availabilityCheck['available'] ? 'bg-green-50 border border-green-200' : 'bg-red-50 border border-red-200' }}">
                        <p class="{{ $availabilityCheck['available'] ? 'text-green-800' : 'text-red-800' }}">
                            {{ $availabilityCheck['message'] }}
                        </p>
                        @if($availabilityCheck['available'] && isset($availabilityCheck['available_slots']))
                            <p class="text-green-700 mt-2">Available slots: {{ $availabilityCheck['available_slots'] }}</p>
                        @endif
                    </div>
                @endif

                @if($pricingPreview && $availabilityCheck && $availabilityCheck['available'])
                    <div class="mt-6 p-4 bg-blue-50 rounded-lg">
                        <h4 class="font-semibold mb-3">Pricing Preview</h4>
                        <div class="space-y-2">
                            <div class="flex justify-between">
                                <span>Base Price:</span>
                                <span>${{ number_format($pricingPreview['base_price'], 2) }} × {{ $travelersCount }}</span>
                            </div>
                            @if($pricingPreview['discount_amount'] > 0)
                                <div class="flex justify-between text-green-600">
                                    <span>Discount:</span>
                                    <span>-${{ number_format($pricingPreview['discount_amount'], 2) }}</span>
                                </div>
                            @endif
                            @if($pricingPreview['tax_amount'] > 0)
                                <div class="flex justify-between">
                                    <span>Tax:</span>
                                    <span>${{ number_format($pricingPreview['tax_amount'], 2) }}</span>
                                </div>
                            @endif
                            @if($pricingPreview['service_fee'] > 0)
                                <div class="flex justify-between">
                                    <span>Service Fee:</span>
                                    <span>${{ number_format($pricingPreview['service_fee'], 2) }}</span>
                                </div>
                            @endif
                            <div class="flex justify-between font-bold border-t pt-2">
                                <span>Total:</span>
                                <span>${{ number_format($pricingPreview['total_amount'], 2) }}</span>
                            </div>
                        </div>
                    </div>

                    <button wire:click="proceedToStep2" class="mt-6 w-full bg-green-600 text-white py-3 rounded-lg hover:bg-green-700 transition">
                        Continue to Traveler Details
                    </button>
                @endif
            </div>
        @endif

        <!-- Step 2: Traveler Details -->
        @if($currentStep === 2)
            <div class="bg-white rounded-lg shadow p-6">
                <h2 class="text-2xl font-bold mb-6">Traveler Details</h2>
                
                @foreach($travelers as $index => $traveler)
                    <div class="mb-6 p-4 bg-gray-50 rounded-lg">
                        <h3 class="font-semibold mb-4">Traveler {{ $index + 1 }} {{ $index === 0 ? '(Primary)' : '' }}</h3>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">First Name *</label>
                                <input type="text" wire:model="travelers.{{ $index }}.first_name" class="w-full border rounded-lg p-2">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Last Name *</label>
                                <input type="text" wire:model="travelers.{{ $index }}.last_name" class="w-full border rounded-lg p-2">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Email *</label>
                                <input type="email" wire:model="travelers.{{ $index }}.email" class="w-full border rounded-lg p-2">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Phone *</label>
                                <input type="tel" wire:model="travelers.{{ $index }}.phone" class="w-full border rounded-lg p-2">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Age</label>
                                <input type="number" wire:model="travelers.{{ $index }}.age" class="w-full border rounded-lg p-2" min="0" max="120">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Type</label>
                                <select wire:model="travelers.{{ $index }}.type" class="w-full border rounded-lg p-2">
                                    <option value="adult">Adult</option>
                                    <option value="child">Child</option>
                                    <option value="infant">Infant</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Nationality</label>
                                <input type="text" wire:model="travelers.{{ $index }}.nationality" class="w-full border rounded-lg p-2">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Passport Number</label>
                                <input type="text" wire:model="travelers.{{ $index }}.passport_number" class="w-full border rounded-lg p-2">
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700 mb-1">Special Requirements</label>
                                <textarea wire:model="travelers.{{ $index }}.special_requirements" class="w-full border rounded-lg p-2" rows="2"></textarea>
                            </div>
                        </div>
                    </div>
                @endforeach

                <div class="flex gap-4">
                    <button wire:click="goToStep(1)" class="flex-1 bg-gray-300 text-gray-700 py-3 rounded-lg hover:bg-gray-400 transition">
                        Back
                    </button>
                    <button wire:click="proceedToStep3" class="flex-1 bg-blue-600 text-white py-3 rounded-lg hover:bg-blue-700 transition">
                        Continue to Add-ons
                    </button>
                </div>
            </div>
        @endif

        <!-- Step 3: Add-ons -->
        @if($currentStep === 3)
            <div class="bg-white rounded-lg shadow p-6">
                <h2 class="text-2xl font-bold mb-6">Add-ons</h2>
                
                <div class="space-y-4">
                    @foreach($availableAddons as $addon)
                        <div class="p-4 border rounded-lg hover:border-blue-500 cursor-pointer" wire:click="toggleAddon('{{ $addon['id'] }}')">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center">
                                    <input type="checkbox" {{ in_array($addon['id'], array_column($selectedAddons, 'id')) ? 'checked' : '' }} class="mr-3">
                                    <div>
                                        <h3 class="font-semibold">{{ $addon['name'] }}</h3>
                                        <p class="text-sm text-gray-600">{{ $addon['description'] }}</p>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <p class="font-bold text-blue-600">${{ number_format($addon['price'], 2) }}</p>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if(count($selectedAddons) > 0)
                    <div class="mt-6 p-4 bg-blue-50 rounded-lg">
                        <h4 class="font-semibold mb-2">Selected Add-ons</h4>
                        @foreach($selectedAddons as $addon)
                            <div class="flex justify-between py-1">
                                <span>{{ $addon['addon_name'] }}</span>
                                <span>${{ number_format($addon['total_price'], 2) }}</span>
                            </div>
                        @endforeach
                        <div class="flex justify-between font-bold border-t pt-2 mt-2">
                            <span>Add-ons Total:</span>
                            <span>${{ number_format(collect($selectedAddons)->sum('total_price'), 2) }}</span>
                        </div>
                    </div>
                @endif

                <div class="flex gap-4 mt-6">
                    <button wire:click="goToStep(2)" class="flex-1 bg-gray-300 text-gray-700 py-3 rounded-lg hover:bg-gray-400 transition">
                        Back
                    </button>
                    <button wire:click="proceedToStep4" class="flex-1 bg-blue-600 text-white py-3 rounded-lg hover:bg-blue-700 transition">
                        Continue to Payment
                    </button>
                </div>
            </div>
        @endif

        <!-- Step 4: Payment -->
        @if($currentStep === 4)
            <div class="bg-white rounded-lg shadow p-6">
                <h2 class="text-2xl font-bold mb-6">Payment</h2>
                
                <div class="mb-6 p-4 bg-gray-50 rounded-lg">
                    <h3 class="font-semibold mb-3">Order Summary</h3>
                    @if($pricingPreview)
                        <div class="space-y-2">
                            <div class="flex justify-between">
                                <span>Package Total:</span>
                                <span>${{ number_format($pricingPreview['total_amount'], 2) }}</span>
                            </div>
                            @if(count($selectedAddons) > 0)
                                <div class="flex justify-between">
                                    <span>Add-ons:</span>
                                    <span>${{ number_format(collect($selectedAddons)->sum('total_price'), 2) }}</span>
                                </div>
                            @endif
                            <div class="flex justify-between font-bold border-t pt-2 text-lg">
                                <span>Grand Total:</span>
                                <span>${{ number_format($totalAmount, 2) }}</span>
                            </div>
                        </div>
                    @endif
                </div>

                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Payment Method</label>
                    <div class="space-y-3">
                        <label class="flex items-center p-4 border rounded-lg cursor-pointer hover:border-blue-500">
                            <input type="radio" wire:model="paymentMethod" value="stripe" class="mr-3">
                            <span>Credit Card (Stripe)</span>
                        </label>
                        <label class="flex items-center p-4 border rounded-lg cursor-pointer hover:border-blue-500">
                            <input type="radio" wire:model="paymentMethod" value="razorpay" class="mr-3">
                            <span>Razorpay</span>
                        </label>
                    </div>
                </div>

                <div class="mb-6">
                    <label class="flex items-center">
                        <input type="checkbox" wire:model="paymentTestMode" class="mr-2">
                        <span class="text-sm text-gray-600">Test Mode (No actual payment will be processed)</span>
                    </label>
                </div>

                <div class="flex gap-4">
                    <button wire:click="goToStep(3)" class="flex-1 bg-gray-300 text-gray-700 py-3 rounded-lg hover:bg-gray-400 transition">
                        Back
                    </button>
                    <button wire:click="proceedToStep5" class="flex-1 bg-blue-600 text-white py-3 rounded-lg hover:bg-blue-700 transition">
                        Complete Booking
                    </button>
                </div>
            </div>
        @endif

        <!-- Step 5: Confirmation -->
        @if($currentStep === 5)
            <div class="bg-white rounded-lg shadow p-6">
                @if($booking)
                    <div class="text-center">
                        <div class="w-20 h-20 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-6">
                            <svg class="w-12 h-12 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                            </svg>
                        </div>
                        <h2 class="text-3xl font-bold text-green-600 mb-4">Booking Confirmed!</h2>
                        <p class="text-gray-600 mb-2">Your booking reference is:</p>
                        <p class="text-2xl font-bold text-blue-600 mb-6">{{ $bookingReference }}</p>
                        
                        <div class="text-left bg-gray-50 rounded-lg p-6 mb-6">
                            <h3 class="font-semibold mb-4">Booking Details</h3>
                            <div class="space-y-2">
                                <div class="flex justify-between">
                                    <span>Package:</span>
                                    <span>{{ $booking->package->title }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span>Date:</span>
                                    <span>{{ $booking->booking_date->format('F j, Y') }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span>Travelers:</span>
                                    <span>{{ $booking->travelers_count }}</span>
                                </div>
                                <div class="flex justify-between font-bold border-t pt-2">
                                    <span>Total Paid:</span>
                                    <span>${{ number_format($booking->total_amount, 2) }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="flex gap-4 justify-center">
                            <a href="{{ route('bookings.show', $booking) }}" class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition">
                                View Booking
                            </a>
                            <a href="{{ route('bookings.invoice', $booking) }}" class="bg-gray-200 text-gray-700 px-6 py-3 rounded-lg hover:bg-gray-300 transition">
                                Download Invoice
                            </a>
                        </div>
                    </div>
                @else
                    <div class="text-center">
                        <h2 class="text-2xl font-bold mb-4">Processing...</h2>
                        <p class="text-gray-600">Please wait while we process your booking.</p>
                    </div>
                @endif
            </div>
        @endif
    </div>
</div>
