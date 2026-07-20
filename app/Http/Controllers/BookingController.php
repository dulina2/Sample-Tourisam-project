<?php

namespace App\Http\Controllers;

use App\Services\BookingService;
use App\Services\AvailabilityService;
use App\Services\PricingService;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BookingController extends Controller
{
    protected BookingService $bookingService;
    protected AvailabilityService $availabilityService;
    protected PricingService $pricingService;

    public function __construct(
        BookingService $bookingService,
        AvailabilityService $availabilityService,
        PricingService $pricingService
    ) {
        $this->bookingService = $bookingService;
        $this->availabilityService = $availabilityService;
        $this->pricingService = $pricingService;
    }

    /**
     * Display user's booking history.
     */
    public function index(Request $request)
    {
        $filters = [
            'status' => $request->get('status'),
            'date_from' => $request->get('date_from'),
            'date_to' => $request->get('date_to'),
        ];

        $bookings = $this->bookingService->getUserBookingHistory(Auth::id(), $filters);

        return view('bookings.index', compact('bookings', 'filters'));
    }

    /**
     * Display booking details.
     */
    public function show(Booking $booking)
    {
        $this->authorize('view', $booking);

        $details = $this->bookingService->getBookingDetails($booking);

        return view('bookings.show', $details);
    }

    /**
     * Show booking modification form.
     */
    public function edit(Booking $booking)
    {
        $this->authorize('update', $booking);

        if (!$booking->canBeModified()) {
            return redirect()->route('bookings.show', $booking)
                ->with('error', 'This booking cannot be modified.');
        }

        return view('bookings.edit', compact('booking'));
    }

    /**
     * Update booking.
     */
    public function update(Request $request, Booking $booking)
    {
        $this->authorize('update', $booking);

        $validated = $request->validate([
            'booking_date' => 'required|date|after:today',
            'travelers_count' => 'required|integer|min:1|max:50',
            'special_requests' => 'nullable|string',
        ]);

        try {
            $booking = $this->bookingService->modifyBooking($booking, $validated);

            return redirect()->route('bookings.show', $booking)
                ->with('success', 'Booking updated successfully.');
        } catch (\Exception $e) {
            return back()->withInput()
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Cancel booking.
     */
    public function cancel(Request $request, Booking $booking)
    {
        $this->authorize('cancel', $booking);

        $validated = $request->validate([
            'reason' => 'nullable|string|max:500',
        ]);

        try {
            $this->bookingService->cancelBooking($booking, $validated['reason'] ?? null);

            return redirect()->route('bookings.show', $booking)
                ->with('success', 'Booking cancelled successfully.');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Download booking invoice as PDF.
     */
    public function downloadInvoice(Booking $booking)
    {
        $this->authorize('view', $booking);

        $pdfService = app('App\Services\PdfService');
        $pdf = $pdfService->generateInvoice($booking);

        return $pdf->download("invoice-{$booking->booking_reference}.pdf");
    }

    /**
     * Download booking itinerary as PDF.
     */
    public function downloadItinerary(Booking $booking)
    {
        $this->authorize('view', $booking);

        $pdfService = app('App\Services\PdfService');
        $pdf = $pdfService->generateItinerary($booking);

        return $pdf->download("itinerary-{$booking->booking_reference}.pdf");
    }

    /**
     * Check availability for a package.
     */
    public function checkAvailability(Request $request)
    {
        $validated = $request->validate([
            'package_id' => 'required|exists:packages,id',
            'date' => 'required|date',
            'start_time' => 'nullable|date_format:H:i',
            'end_time' => 'nullable|date_format:H:i',
            'travelers_count' => 'required|integer|min:1',
        ]);

        $package = \App\Models\Package::find($validated['package_id']);
        $date = \Carbon\Carbon::parse($validated['date']);

        $availability = $this->availabilityService->checkAvailability(
            $package,
            $date,
            $validated['start_time'] ?? null,
            $validated['end_time'] ?? null,
            $validated['travelers_count']
        );

        return response()->json($availability);
    }

    /**
     * Get pricing preview for a package.
     */
    public function getPricingPreview(Request $request)
    {
        $validated = $request->validate([
            'package_id' => 'required|exists:packages,id',
            'date' => 'required|date',
            'travelers_count' => 'required|integer|min:1',
        ]);

        $package = \App\Models\Package::find($validated['package_id']);
        $date = \Carbon\Carbon::parse($validated['date']);

        $pricing = $this->pricingService->calculatePrice(
            $package,
            $date,
            $validated['travelers_count']
        );

        return response()->json($pricing);
    }

    /**
     * Get available time slots for a package.
     */
    public function getTimeSlots(Request $request)
    {
        $validated = $request->validate([
            'package_id' => 'required|exists:packages,id',
            'date' => 'required|date',
            'slot_duration' => 'nullable|integer|min:15|max:180',
        ]);

        $package = \App\Models\Package::find($validated['package_id']);
        $date = \Carbon\Carbon::parse($validated['date']);
        $slotDuration = $validated['slot_duration'] ?? 60;

        $slots = $this->availabilityService->getAvailableTimeSlots($package, $date, $slotDuration);

        return response()->json($slots);
    }
}
