<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Cancelled</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">
    <div style="max-width: 600px; margin: 0 auto; padding: 20px;">
        <div style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); padding: 30px; text-align: center; border-radius: 10px 10px 0 0;">
            <h1 style="color: white; margin: 0;">Booking Cancelled</h1>
        </div>
        
        <div style="background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px;">
            <p style="font-size: 18px;">Dear {{ $user->name }},</p>
            
            <p>Your booking has been cancelled. Here are the details:</p>
            
            <div style="background: white; padding: 20px; border-radius: 5px; margin: 20px 0; border-left: 4px solid #f5576c;">
                <h2 style="margin-top: 0; color: #f5576c;">Booking Reference: {{ $booking->booking_reference }}</h2>
                
                <table style="width: 100%; border-collapse: collapse;">
                    <tr>
                        <td style="padding: 10px; border-bottom: 1px solid #eee;"><strong>Package:</strong></td>
                        <td style="padding: 10px; border-bottom: 1px solid #eee;">{{ $package->title }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 10px; border-bottom: 1px solid #eee;"><strong>Booking Date:</strong></td>
                        <td style="padding: 10px; border-bottom: 1px solid #eee;">{{ $booking->booking_date->format('F j, Y') }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 10px; border-bottom: 1px solid #eee;"><strong>Cancelled At:</strong></td>
                        <td style="padding: 10px; border-bottom: 1px solid #eee;">{{ $booking->cancelled_at->format('F j, Y g:i A') }}</td>
                    </tr>
                    @if($reason)
                    <tr>
                        <td style="padding: 10px;"><strong>Reason:</strong></td>
                        <td style="padding: 10px;">{{ $reason }}</td>
                    </tr>
                    @endif
                </table>
            </div>
            
            @if($booking->payment_status === 'refunded')
            <p style="color: #28a745; font-weight: bold;">Your refund has been processed and should appear in your account within 5-7 business days.</p>
            @endif
            
            <p style="font-size: 14px; color: #666;">We hope to see you again soon!</p>
            
            <p style="margin-bottom: 0;">Best regards,<br>{{ config('app.name') }} Team</p>
        </div>
    </div>
</body>
</html>
