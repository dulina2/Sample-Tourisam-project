<?php

namespace App\Mail;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BookingReminder extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public Booking $booking;
    public string $reminderType;

    /**
     * Create a new message instance.
     */
    public function __construct(Booking $booking, string $reminderType = 'upcoming')
    {
        $this->booking = $booking;
        $this->reminderType = $reminderType;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $subject = match($this->reminderType) {
            'upcoming' => "Upcoming Trip Reminder - {$this->booking->booking_reference}",
            'payment_pending' => "Payment Reminder - {$this->booking->booking_reference}",
            'expiring_soon' => "Booking Expiring Soon - {$this->booking->booking_reference}",
            default => "Booking Reminder - {$this->booking->booking_reference}",
        };

        return new Envelope(
            subject: $subject,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.bookings.reminder',
            with: [
                'booking' => $this->booking,
                'package' => $this->booking->package,
                'user' => $this->booking->user,
                'reminderType' => $this->reminderType,
            ],
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
