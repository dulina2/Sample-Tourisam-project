<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Reminder</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">
    <div style="max-width: 600px; margin: 0 auto; padding: 20px;">
        <div style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); padding: 30px; text-align: center; border-radius: 10px 10px 0 0;">
            <h1 style="color: white; margin: 0;">
                @if($reminderType === 'upcoming')
                    Upcoming Trip Reminder
                @elseif($reminderType === 'payment_pending')
                    Payment Reminder
                @elseif($reminderType === 'expiring_soon')
                    Booking Expiring Soon
                @else
                    Booking Reminder
                @endif
            </h1>
        </div>
        
        <div style="background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px;">
            <p style="font-size: 18px;">Dear {{ $user->name }},</p>
            
            @if($reminderType === 'upcoming')
                <p>This is a friendly reminder that your upcoming trip is scheduled for {{ $booking->booking_date->format('F j, Y') }}.</p>
                
                <div style="background: white; padding: 20px; border-radius: 5px; margin: 20px 0; border-left: 4px solid #4facfe;">
                    <h2 style="margin-top: 0; color: #4facfe;">{{ $package->title }}</h2>
                    <p><strong>Date:</strong> {{ $booking->booking_date->format('F j, Y') }}</p>
                    @if($booking->start_time)
                    <p><strong>Time:</strong> {{ $booking->start_time->format('g:i A') }}</p>
                    @endif
                    <p><strong>Booking Reference:</strong> {{ $booking->booking_reference }}</p>
                </div>
                
                <p>Please ensure you have all necessary documents and arrive at the meeting point on time.</p>
                
            @elseif($reminderType === 'payment_pending')
                <p>Your booking is pending payment. Please complete your payment to confirm your reservation.</p>
                
                <div style="background: white; padding: 20px; border-radius: 5px; margin: 20px 0; border-left: 4px solid #ffa500;">
                    <h2 style="margin-top: 0; color: #ffa500;">Payment Required</h2>
                    <p><strong>Booking Reference:</strong> {{ $booking->booking_reference }}</p>
                    <p><strong>Amount Due:</strong> ${{ number_format($booking->total_amount, 2) }}</p>
                    <p><strong>Expires At:</strong> {{ $booking->expires_at->format('F j, Y g:i A') }}</p>
                </div>
                
                <p style="color: #d9534f; font-weight: bold;">Your booking will be automatically cancelled if payment is not completed by the expiry time.</p>
                
            @elseif($reminderType === 'expiring_soon')
                <p>Your booking is expiring soon. Please complete your payment to avoid cancellation.</p>
                
                <div style="background: white; padding: 20px; border-radius: 5px; margin: 20px 0; border-left: 4px solid #d9534f;">
                    <h2 style="margin-top: 0; color: #d9534f;">Action Required</h2>
                    <p><strong>Booking Reference:</strong> {{ $booking->booking_reference }}</p>
                    <p><strong>Expires In:</strong> {{ $booking->expires_at->diffForHumans() }}</p>
                </div>
                
            @endif
            
            <div style="text-align: center; margin: 30px 0;">
                <a href="{{ route('bookings.show', $booking) }}" style="background: #4facfe; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; display: inline-block;">View Booking</a>
            </div>
            
            <p style="font-size: 14px; color: #666;">If you have any questions, please don't hesitate to contact us.</p>
            
            <p style="margin-bottom: 0;">Best regards,<br>{{ config('app.name') }} Team</p>
        </div>
    </div>
</body>
</html>
