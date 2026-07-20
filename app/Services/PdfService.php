<?php

namespace App\Services;

use App\Models\Booking;
use Barryvdh\DomPDF\Facade\Pdf;

class PdfService
{
    /**
     * Generate invoice PDF for a booking.
     */
    public function generateInvoice(Booking $booking)
    {
        $data = [
            'booking' => $booking->load(['travelers', 'addons', 'package', 'user']),
            'company' => [
                'name' => config('app.name'),
                'address' => config('app.address', '123 Tourism Street'),
                'phone' => config('app.phone', '+1 234 567 890'),
                'email' => config('app.email', 'info@tourism.com'),
            ],
        ];

        $pdf = Pdf::loadView('pdf.invoice', $data);
        
        return $pdf;
    }

    /**
     * Generate itinerary PDF for a booking.
     */
    public function generateItinerary(Booking $booking)
    {
        $data = [
            'booking' => $booking->load(['travelers', 'addons', 'package.itinerary', 'package.destination', 'user']),
            'company' => [
                'name' => config('app.name'),
                'address' => config('app.address', '123 Tourism Street'),
                'phone' => config('app.phone', '+1 234 567 890'),
                'email' => config('app.email', 'info@tourism.com'),
            ],
        ];

        $pdf = Pdf::loadView('pdf.itinerary', $data);
        
        return $pdf;
    }

    /**
     * Generate booking confirmation PDF.
     */
    public function generateConfirmation(Booking $booking)
    {
        $data = [
            'booking' => $booking->load(['travelers', 'addons', 'package', 'user']),
            'company' => [
                'name' => config('app.name'),
                'address' => config('app.address', '123 Tourism Street'),
                'phone' => config('app.phone', '+1 234 567 890'),
                'email' => config('app.email', 'info@tourism.com'),
            ],
        ];

        $pdf = Pdf::loadView('pdf.confirmation', $data);
        
        return $pdf;
    }
}
