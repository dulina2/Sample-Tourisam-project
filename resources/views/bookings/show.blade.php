@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <div class="mb-6 flex justify-between items-center">
        <div>
            <h1 class="text-3xl font-bold text-gray-900">Booking Details</h1>
            <p class="text-gray-600 mt-2">Reference: {{ $booking->booking_reference }}</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('bookings.invoice', $booking) }}" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-300">
                Download Invoice
            </a>
            <a href="{{ route('bookings.itinerary', $booking) }}" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-300">
                Download Itinerary
            </a>
        </div>
    </div>

    @if($can_cancel)
        <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4 mb-6">
            <div class="flex">
                <div class="flex-shrink-0">
                    <svg class="h-5 w-5 text-yellow-400" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                    </svg>
                </div>
                <div class="ml-3">
                    <p class="text-sm text-yellow-700">
                        You can cancel this booking until {{ $booking->booking_date->subHours(48)->format('F j, Y g:i A') }}
                    </p>
                </div>
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Content -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Package Info -->
            <div class="bg-white rounded-lg shadow p-6">
                <h2 class="text-xl font-semibold mb-4">Package Information</h2>
                <div class="space-y-3">
                    <div class="flex justify-between">
                        <span class="text-gray-600">Package:</span>
                        <span class="font-medium">{{ $booking->package->title }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Destination:</span>
                        <span class="font-medium">{{ $booking->package->destination->name ?? 'N/A' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Booking Date:</span>
                        <span class="font-medium">{{ $booking->booking_date->format('F j, Y') }}</span>
                    </div>
                    @if($booking->start_time)
                    <div class="flex justify-between">
                        <span class="text-gray-600">Time:</span>
                        <span class="font-medium">{{ $booking->start_time->format('g:i A') }} - {{ $booking->end_time->format('g:i A') }}</span>
                    </div>
                    @endif
                    <div class="flex justify-between">
                        <span class="text-gray-600">Travelers:</span>
                        <span class="font-medium">{{ $booking->travelers_count }}</span>
                    </div>
                </div>
            </div>

            <!-- Travelers -->
            <div class="bg-white rounded-lg shadow p-6">
                <h2 class="text-xl font-semibold mb-4">Travelers</h2>
                <div class="space-y-4">
                    @foreach($booking->travelers as $traveler)
                        <div class="border-b pb-4 last:border-0">
                            <h3 class="font-medium">{{ $traveler->full_name }} <span class="text-sm text-gray-500">({{ ucfirst($traveler->type) }})</span></h3>
                            <p class="text-sm text-gray-600">{{ $traveler->email }}</p>
                            <p class="text-sm text-gray-600">{{ $traveler->phone }}</p>
                            @if($traveler->passport_number)
                            <p class="text-sm text-gray-600">Passport: {{ $traveler->passport_number }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Timeline -->
            <div class="bg-white rounded-lg shadow p-6">
                <h2 class="text-xl font-semibold mb-4">Booking Timeline</h2>
                <div class="space-y-4">
                    @foreach($booking->timeline as $entry)
                        <div class="flex items-start">
                            <div class="flex-shrink-0 w-2 h-2 bg-blue-600 rounded-full mt-2"></div>
                            <div class="ml-4">
                                <p class="font-medium">{{ $entry->action_label }}</p>
                                <p class="text-sm text-gray-600">{{ $entry->created_at->format('F j, Y g:i A') }}</p>
                                @if($entry->description)
                                <p class="text-sm text-gray-500 mt-1">{{ $entry->description }}</p>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
            <!-- Status Card -->
            <div class="bg-white rounded-lg shadow p-6">
                <h2 class="text-xl font-semibold mb-4">Status</h2>
                <div class="mb-4">
                    <span class="px-3 py-1 text-sm rounded-full 
                        {{ $booking->status === 'confirmed' ? 'bg-green-100 text-green-800' : 
                           ($booking->status === 'pending' ? 'bg-yellow-100 text-yellow-800' : 
                           ($booking->status === 'cancelled' ? 'bg-red-100 text-red-800' : 'bg-gray-100 text-gray-800')) }}">
                        {{ ucfirst($booking->status) }}
                    </span>
                </div>
                @if($is_expired)
                <div class="bg-red-50 p-3 rounded-lg">
                    <p class="text-sm text-red-700">This booking has expired</p>
                </div>
                @elseif($time_until_expiry)
                <div class="bg-yellow-50 p-3 rounded-lg">
                    <p class="text-sm text-yellow-700">Expires {{ $time_until_expiry }}</p>
                </div>
                @endif
            </div>

            <!-- Pricing -->
            <div class="bg-white rounded-lg shadow p-6">
                <h2 class="text-xl font-semibold mb-4">Pricing</h2>
                <div class="space-y-2">
                    <div class="flex justify-between">
                        <span class="text-gray-600">Base Price:</span>
                        <span>${{ number_format($booking->base_price, 2) }}</span>
                    </div>
                    @if($booking->discount_amount > 0)
                    <div class="flex justify-between text-green-600">
                        <span>Discount:</span>
                        <span>-${{ number_format($booking->discount_amount, 2) }}</span>
                    </div>
                    @endif
                    <div class="flex justify-between">
                        <span class="text-gray-600">Tax:</span>
                        <span>${{ number_format($booking->tax_amount, 2) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Service Fee:</span>
                        <span>${{ number_format($booking->service_fee, 2) }}</span>
                    </div>
                    @if($booking->addons->count() > 0)
                    <div class="flex justify-between">
                        <span class="text-gray-600">Add-ons:</span>
                        <span>${{ number_format($booking->addons->sum('total_price'), 2) }}</span>
                    </div>
                    @endif
                    <div class="flex justify-between font-bold border-t pt-2 text-lg">
                        <span>Total:</span>
                        <span>${{ number_format($booking->total_amount, 2) }}</span>
                    </div>
                </div>
            </div>

            <!-- Actions -->
            <div class="bg-white rounded-lg shadow p-6">
                <h2 class="text-xl font-semibold mb-4">Actions</h2>
                <div class="space-y-3">
                    @if($can_modify)
                        <a href="{{ route('bookings.edit', $booking) }}" class="block w-full bg-blue-600 text-white text-center py-2 rounded-lg hover:bg-blue-700">
                            Modify Booking
                        </a>
                    @endif
                    @if($can_cancel)
                        <form action="{{ route('bookings.cancel', $booking) }}" method="POST">
                            @csrf
                            <button type="submit" class="w-full bg-red-600 text-white py-2 rounded-lg hover:bg-red-700">
                                Cancel Booking
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
