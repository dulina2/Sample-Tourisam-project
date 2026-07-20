<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Confirmed</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">
    <div style="max-width: 600px; margin: 0 auto; padding: 20px;">
        <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 30px; text-align: center; border-radius: 10px 10px 0 0;">
            <h1 style="color: white; margin: 0;">Booking Confirmed!</h1>
        </div>
        
        <div style="background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px;">
            <p style="font-size: 18px;">Dear {{ $user->name }},</p>
            
            <p>Your booking has been successfully confirmed. Here are your booking details:</p>
            
            <div style="background: white; padding: 20px; border-radius: 5px; margin: 20px 0; border-left: 4px solid #667eea;">
                <h2 style="margin-top: 0; color: #667eea;">Booking Reference: {{ $booking->booking_reference }}</h2>
                
                <table style="width: 100%; border-collapse: collapse;">
                    <tr>
                        <td style="padding: 10px; border-bottom: 1px solid #eee;"><strong>Package:</strong></td>
                        <td style="padding: 10px; border-bottom: 1px solid #eee;">{{ $package->title }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 10px; border-bottom: 1px solid #eee;"><strong>Booking Date:</strong></td>
                        <td style="padding: 10px; border-bottom: 1px solid #eee;">{{ $booking->booking_date->format('F j, Y') }}</td>
                    </tr>
                    @if($booking->start_time)
                    <tr>
                        <td style="padding: 10px; border-bottom: 1px solid #eee;"><strong>Time:</strong></td>
                        <td style="padding: 10px; border-bottom: 1px solid #eee;">{{ $booking->start_time->format('g:i A') }} - {{ $booking->end_time->format('g:i A') }}</td>
                    </tr>
                    @endif
                    <tr>
                        <td style="padding: 10px; border-bottom: 1px solid #eee;"><strong>Travelers:</strong></td>
                        <td style="padding: 10px; border-bottom: 1px solid #eee;">{{ $booking->travelers_count }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 10px;"><strong>Total Amount:</strong></td>
                        <td style="padding: 10px; font-weight: bold; color: #667eea;">${{ number_format($booking->total_amount, 2) }}</td>
                    </tr>
                </table>
            </div>
            
            <p>Please arrive at the meeting point at least 15 minutes before the scheduled time. Don't forget to bring your booking reference and valid ID.</p>
            
            <div style="text-align: center; margin: 30px 0;">
                <a href="{{ route('bookings.show', $booking) }}" style="background: #667eea; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; display: inline-block;">View Booking Details</a>
            </div>
            
            <p style="font-size: 14px; color: #666;">If you have any questions, please don't hesitate to contact us.</p>
            
            <p style="margin-bottom: 0;">Best regards,<br>{{ config('app.name') }} Team</p>
        </div>
    </div>
</body>
</html>
