<?php

namespace App\Observers;

use App\Models\Booking;
use App\Mail\BookingConfirmed;
use App\Mail\BookingCancelled;
use App\Mail\BookingReminder;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class BookingObserver
{
    /**
     * Handle the Booking "created" event.
     */
    public function created(Booking $booking): void
    {
        Log::info("Booking created: {$booking->booking_reference}");
        
        // Schedule reminder emails
        // Payment reminder after 10 minutes
        // \App\Jobs\SendBookingReminder::dispatch($booking, 'payment_pending')
        //     ->delay(now()->addMinutes(10));
    }

    /**
     * Handle the Booking "updated" event.
     */
    public function updated(Booking $booking): void
    {
        if ($booking->wasChanged('status')) {
            switch ($booking->status) {
                case 'confirmed':
                    $this->sendConfirmationEmail($booking);
                    break;
                case 'cancelled':
                    $this->sendCancellationEmail($booking);
                    break;
            }
        }
    }

    /**
     * Send confirmation email.
     */
    protected function sendConfirmationEmail(Booking $booking): void
    {
        try {
            Mail::to($booking->user->email)->send(new BookingConfirmed($booking));
            Log::info("Confirmation email sent for booking: {$booking->booking_reference}");
        } catch (\Exception $e) {
            Log::error("Failed to send confirmation email: " . $e->getMessage());
        }
    }

    /**
     * Send cancellation email.
     */
    protected function sendCancellationEmail(Booking $booking): void
    {
        try {
            Mail::to($booking->user->email)->send(new BookingCancelled($booking, $booking->cancellation_reason));
            Log::info("Cancellation email sent for booking: {$booking->booking_reference}");
        } catch (\Exception $e) {
            Log::error("Failed to send cancellation email: " . $e->getMessage());
        }
    }

    /**
     * Handle the Booking "deleted" event.
     */
    public function deleted(Booking $booking): void
    {
        Log::info("Booking deleted: {$booking->booking_reference}");
    }

    /**
     * Handle the Booking "restored" event.
     */
    public function restored(Booking $booking): void
    {
        Log::info("Booking restored: {$booking->booking_reference}");
    }

    /**
     * Handle the Booking "force deleted" event.
     */
    public function forceDeleted(Booking $booking): void
    {
        Log::info("Booking force deleted: {$booking->booking_reference}");
    }
}
