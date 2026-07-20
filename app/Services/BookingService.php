<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingTraveler;
use App\Models\BookingAddon;
use App\Models\Package;
use App\Models\BookingTimeline;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BookingService
{
    protected PricingService $pricingService;
    protected AvailabilityService $availabilityService;

    public function __construct(PricingService $pricingService, AvailabilityService $availabilityService)
    {
        $this->pricingService = $pricingService;
        $this->availabilityService = $availabilityService;
    }

    /**
     * Create a new booking.
     */
    public function createBooking(array $data): Booking
    {
        return DB::transaction(function () use ($data) {
            $package = Package::findOrFail($data['package_id']);
            $bookingDate = Carbon::parse($data['booking_date']);
            
            // Check availability
            $availability = $this->availabilityService->checkAvailability(
                $package,
                $bookingDate,
                $data['start_time'] ?? null,
                $data['end_time'] ?? null,
                $data['travelers_count']
            );

            if (!$availability['available']) {
                throw new \Exception($availability['message']);
            }

            // Calculate pricing
            $pricing = $this->pricingService->calculatePrice(
                $package,
                $bookingDate,
                $data['travelers_count']
            );

            // Add addon costs
            $addonTotal = 0;
            if (!empty($data['addons'])) {
                foreach ($data['addons'] as $addon) {
                    $addonTotal += $addon['total_price'];
                }
            }

            // Create booking
            $booking = Booking::create([
                'booking_reference' => Booking::generateReference(),
                'user_id' => auth()->id(),
                'package_id' => $package->id,
                'booking_date' => $bookingDate,
                'start_time' => $data['start_time'] ?? null,
                'end_time' => $data['end_time'] ?? null,
                'travelers_count' => $data['travelers_count'],
                'base_price' => $pricing['base_price'],
                'discount_amount' => $pricing['discount_amount'],
                'tax_amount' => $pricing['tax_amount'],
                'service_fee' => $pricing['service_fee'],
                'total_amount' => $pricing['total_amount'] + $addonTotal,
                'pricing_breakdown' => $pricing,
                'status' => 'pending',
                'payment_status' => 'pending',
                'special_requests' => $data['special_requests'] ?? null,
                'expires_at' => now()->addMinutes(15), // Expires in 15 minutes
            ]);

            // Add timeline entry
            $booking->addTimelineEntry('created', 'Booking created successfully');

            // Add travelers
            if (!empty($data['travelers'])) {
                foreach ($data['travelers'] as $traveler) {
                    BookingTraveler::create([
                        'booking_id' => $booking->id,
                        'first_name' => $traveler['first_name'],
                        'last_name' => $traveler['last_name'],
                        'email' => $traveler['email'] ?? null,
                        'phone' => $traveler['phone'] ?? null,
                        'age' => $traveler['age'] ?? null,
                        'gender' => $traveler['gender'] ?? null,
                        'nationality' => $traveler['nationality'] ?? null,
                        'passport_number' => $traveler['passport_number'] ?? null,
                        'passport_expiry' => $traveler['passport_expiry'] ?? null,
                        'id_number' => $traveler['id_number'] ?? null,
                        'type' => $traveler['type'] ?? 'adult',
                        'special_requirements' => $traveler['special_requirements'] ?? null,
                    ]);
                }
            }

            // Add addons
            if (!empty($data['addons'])) {
                foreach ($data['addons'] as $addon) {
                    BookingAddon::create([
                        'booking_id' => $booking->id,
                        'addon_type' => $addon['addon_type'],
                        'addon_name' => $addon['addon_name'],
                        'description' => $addon['description'] ?? null,
                        'price' => $addon['price'],
                        'quantity' => $addon['quantity'],
                        'total_price' => $addon['total_price'],
                        'metadata' => $addon['metadata'] ?? null,
                    ]);
                }
            }

            // Increment package bookings count
            $package->incrementBookings();

            return $booking->load(['travelers', 'addons', 'package']);
        });
    }

    /**
     * Confirm a booking.
     */
    public function confirmBooking(Booking $booking): Booking
    {
        return DB::transaction(function () use ($booking) {
            if ($booking->status !== 'pending') {
                throw new \Exception('Only pending bookings can be confirmed.');
            }

            if ($booking->isExpired()) {
                throw new \Exception('This booking has expired.');
            }

            $booking->update([
                'status' => 'confirmed',
                'payment_status' => 'paid',
                'confirmed_at' => now(),
            ]);

            $booking->addTimelineEntry('confirmed', 'Booking confirmed and payment received');

            return $booking->fresh();
        });
    }

    /**
     * Cancel a booking.
     */
    public function cancelBooking(Booking $booking, ?string $reason = null): Booking
    {
        return DB::transaction(function () use ($booking, $reason) {
            if (!$booking->canBeCancelled()) {
                throw new \Exception('This booking cannot be cancelled.');
            }

            $oldStatus = $booking->status;

            $booking->update([
                'status' => 'cancelled',
                'payment_status' => 'refunded',
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ]);

            $booking->addTimelineEntry('cancelled', $reason ?? 'Booking cancelled by user', [
                'status' => $oldStatus,
            ], [
                'status' => 'cancelled',
            ]);

            // Decrement package bookings count
            $booking->package->decrement('bookings_count');

            return $booking->fresh();
        });
    }

    /**
     * Modify a booking.
     */
    public function modifyBooking(Booking $booking, array $data): Booking
    {
        return DB::transaction(function () use ($booking, $data) {
            if (!$booking->canBeModified()) {
                throw new \Exception('This booking cannot be modified.');
            }

            $oldValues = $booking->only(array_keys($data));

            // Check availability if date/time is being changed
            if (isset($data['booking_date']) || isset($data['start_time']) || isset($data['end_time'])) {
                $package = $booking->package;
                $bookingDate = Carbon::parse($data['booking_date'] ?? $booking->booking_date);
                
                $availability = $this->availabilityService->checkAvailability(
                    $package,
                    $bookingDate,
                    $data['start_time'] ?? $booking->start_time,
                    $data['end_time'] ?? $booking->end_time,
                    $data['travelers_count'] ?? $booking->travelers_count
                );

                if (!$availability['available']) {
                    throw new \Exception($availability['message']);
                }

                // Recalculate pricing if date or travelers changed
                if (isset($data['booking_date']) || isset($data['travelers_count'])) {
                    $pricing = $this->pricingService->calculatePrice(
                        $package,
                        $bookingDate,
                        $data['travelers_count'] ?? $booking->travelers_count
                    );

                    $data['base_price'] = $pricing['base_price'];
                    $data['discount_amount'] = $pricing['discount_amount'];
                    $data['tax_amount'] = $pricing['tax_amount'];
                    $data['service_fee'] = $pricing['service_fee'];
                    $data['total_amount'] = $pricing['total_amount'];
                    $data['pricing_breakdown'] = $pricing;
                }
            }

            $booking->update(array_merge($data, [
                'is_modified' => true,
                'modified_by' => auth()->id(),
                'modified_at' => now(),
            ]));

            $booking->addTimelineEntry('modified', 'Booking modified', $oldValues, $data);

            return $booking->fresh();
        });
    }

    /**
     * Auto-cancel expired pending bookings.
     */
    public function autoCancelExpiredBookings(): int
    {
        $expiredBookings = Booking::pending()
            ->where('expires_at', '<', now())
            ->get();

        $cancelledCount = 0;

        foreach ($expiredBookings as $booking) {
            try {
                $this->cancelBooking($booking, 'Auto-cancelled due to payment timeout');
                $booking->addTimelineEntry('auto_cancelled', 'Booking auto-cancelled after 15 minutes');
                $cancelledCount++;
            } catch (\Exception $e) {
                Log::error("Failed to auto-cancel booking {$booking->id}: " . $e->getMessage());
            }
        }

        return $cancelledCount;
    }

    /**
     * Get booking details with full information.
     */
    public function getBookingDetails(Booking $booking): array
    {
        return [
            'booking' => $booking->load(['travelers', 'addons', 'timeline' => function ($query) {
                $query->recent();
            }, 'package', 'user']),
            'can_cancel' => $booking->canBeCancelled(),
            'can_modify' => $booking->canBeModified(),
            'is_expired' => $booking->isExpired(),
            'time_until_expiry' => $booking->expires_at ? now()->diffForHumans($booking->expires_at) : null,
        ];
    }

    /**
     * Get user's booking history.
     */
    public function getUserBookingHistory(int $userId, array $filters = []): \Illuminate\Database\Eloquent\Collection
    {
        $query = Booking::byUser($userId)
            ->with(['package', 'travelers', 'addons']);

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['date_from']) && !empty($filters['date_to'])) {
            $query->dateRange($filters['date_from'], $filters['date_to']);
        }

        return $query->orderBy('created_at', 'desc')->get();
    }

    /**
     * Get vendor's booking statistics.
     */
    public function getVendorBookingStats(int $vendorId): array
    {
        $bookings = Booking::whereHas('package', function ($query) use ($vendorId) {
            $query->where('vendor_id', $vendorId);
        });

        return [
            'total' => $bookings->count(),
            'pending' => $bookings->clone()->pending()->count(),
            'confirmed' => $bookings->clone()->confirmed()->count(),
            'cancelled' => $bookings->clone()->cancelled()->count(),
            'revenue' => $bookings->where('payment_status', 'paid')->sum('total_amount'),
        ];
    }
}
