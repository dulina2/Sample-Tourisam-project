<?php

namespace App\Services;

use App\Models\Package;
use App\Models\AvailabilityBlock;
use App\Models\Booking;
use Carbon\Carbon;

class AvailabilityService
{
    /**
     * Check if a package is available for a specific date and time.
     */
    public function checkAvailability(Package $package, Carbon $date, ?string $startTime = null, ?string $endTime = null, int $requestedSlots = 1): array
    {
        // Check if date is blocked
        if ($this->isDateBlocked($package, $date)) {
            return [
                'available' => false,
                'reason' => 'blocked',
                'message' => 'This date is not available for booking.',
            ];
        }

        // Check capacity
        $availableSlots = $this->getAvailableSlots($package, $date);
        if ($availableSlots < $requestedSlots) {
            return [
                'available' => false,
                'reason' => 'capacity',
                'message' => "Only {$availableSlots} slots available. You requested {$requestedSlots}.",
                'available_slots' => $availableSlots,
            ];
        }

        // Check buffer time if times are specified
        if ($startTime && $endTime) {
            $bufferCheck = $this->checkBufferTime($package, $date, $startTime, $endTime);
            if (!$bufferCheck['available']) {
                return $bufferCheck;
            }
        }

        return [
            'available' => true,
            'available_slots' => $availableSlots,
            'message' => 'Available for booking.',
        ];
    }

    /**
     * Check if a date is blocked for the package.
     */
    protected function isDateBlocked(Package $package, Carbon $date): bool
    {
        return AvailabilityBlock::forPackage($package->id)
            ->forDateRange($date, $date)
            ->exists();
    }

    /**
     * Get available slots for a specific date.
     */
    public function getAvailableSlots(Package $package, Carbon $date): int
    {
        $maxCapacity = $package->max_capacity;
        
        // Get confirmed bookings for the date
        $bookedSlots = Booking::where('package_id', $package->id)
            ->where('booking_date', $date->format('Y-m-d'))
            ->whereIn('status', ['confirmed', 'pending'])
            ->sum('travelers_count');

        return max(0, $maxCapacity - $bookedSlots);
    }

    /**
     * Check buffer time between bookings (default 2 hours).
     */
    protected function checkBufferTime(Package $package, Carbon $date, string $startTime, string $endTime): array
    {
        $bufferMinutes = $this->getBufferMinutes($package);
        
        // Get existing bookings for the date
        $existingBookings = Booking::where('package_id', $package->id)
            ->where('booking_date', $date->format('Y-m-d'))
            ->whereIn('status', ['confirmed', 'pending'])
            ->whereNotNull('start_time')
            ->whereNotNull('end_time')
            ->get();

        $requestedStart = Carbon::parse($startTime);
        $requestedEnd = Carbon::parse($endTime);

        foreach ($existingBookings as $booking) {
            $bookingStart = Carbon::parse($booking->start_time);
            $bookingEnd = Carbon::parse($booking->end_time);

            // Check if requested time conflicts with existing booking + buffer
            if ($requestedStart->lt($bookingEnd->addMinutes($bufferMinutes)) && 
                $requestedEnd->gt($bookingStart->subMinutes($bufferMinutes))) {
                return [
                    'available' => false,
                    'reason' => 'buffer_time',
                    'message' => "Buffer time of {$bufferMinutes} minutes required between bookings.",
                ];
            }
        }

        return [
            'available' => true,
        ];
    }

    /**
     * Get buffer time in minutes from package metadata or default to 2 hours.
     */
    protected function getBufferMinutes(Package $package): int
    {
        return $package->meta_data['buffer_minutes'] ?? 120; // Default 2 hours
    }

    /**
     * Get available time slots for a specific date.
     */
    public function getAvailableTimeSlots(Package $package, Carbon $date, int $slotDuration = 60): array
    {
        $availableSlots = [];
        $dayStart = Carbon::parse($date->format('Y-m-d') . ' 08:00:00');
        $dayEnd = Carbon::parse($date->format('Y-m-d') . ' 18:00:00');
        
        $current = $dayStart->copy();
        $bufferMinutes = $this->getBufferMinutes($package);

        // Get existing bookings
        $existingBookings = Booking::where('package_id', $package->id)
            ->where('booking_date', $date->format('Y-m-d'))
            ->whereIn('status', ['confirmed', 'pending'])
            ->whereNotNull('start_time')
            ->whereNotNull('end_time')
            ->get()
            ->map(function ($booking) {
                return [
                    'start' => Carbon::parse($booking->start_time),
                    'end' => Carbon::parse($booking->end_time),
                ];
            });

        while ($current->addMinutes($slotDuration)->lte($dayEnd)) {
            $slotStart = $current->copy()->subMinutes($slotDuration);
            $slotEnd = $current->copy();

            $isAvailable = true;

            foreach ($existingBookings as $booking) {
                // Check if slot conflicts with existing booking + buffer
                if ($slotStart->lt($booking['end']->addMinutes($bufferMinutes)) && 
                    $slotEnd->gt($booking['start']->subMinutes($bufferMinutes))) {
                    $isAvailable = false;
                    break;
                }
            }

            if ($isAvailable) {
                $availableSlots[] = [
                    'start' => $slotStart->format('H:i'),
                    'end' => $slotEnd->format('H:i'),
                ];
            }
        }

        return $availableSlots;
    }

    /**
     * Get availability calendar for a date range.
     */
    public function getAvailabilityCalendar(Package $package, Carbon $startDate, Carbon $endDate): array
    {
        $calendar = [];
        $currentDate = $startDate->copy();

        while ($currentDate->lte($endDate)) {
            $availability = $this->checkAvailability($package, $currentDate);
            
            $calendar[$currentDate->format('Y-m-d')] = [
                'date' => $currentDate->format('Y-m-d'),
                'available' => $availability['available'],
                'available_slots' => $availability['available_slots'] ?? $this->getAvailableSlots($package, $currentDate),
                'reason' => $availability['reason'] ?? null,
                'message' => $availability['message'] ?? null,
            ];

            $currentDate->addDay();
        }

        return $calendar;
    }

    /**
     * Block a date for a package.
     */
    public function blockDate(Package $package, Carbon $date, string $type = 'custom', ?string $reason = null, ?string $notes = null): AvailabilityBlock
    {
        return AvailabilityBlock::create([
            'package_id' => $package->id,
            'block_date' => $date->format('Y-m-d'),
            'block_type' => $type,
            'reason' => $reason,
            'notes' => $notes,
        ]);
    }

    /**
     * Unblock a date for a package.
     */
    public function unblockDate(Package $package, Carbon $date): bool
    {
        return AvailabilityBlock::forPackage($package->id)
            ->forDateRange($date, $date)
            ->delete() > 0;
    }

    /**
     * Block a date range for a package.
     */
    public function blockDateRange(Package $package, Carbon $startDate, Carbon $endDate, string $type = 'custom', ?string $reason = null): int
    {
        $count = 0;
        $currentDate = $startDate->copy();

        while ($currentDate->lte($endDate)) {
            $this->blockDate($package, $currentDate, $type, $reason);
            $count++;
            $currentDate->addDay();
        }

        return $count;
    }
}
