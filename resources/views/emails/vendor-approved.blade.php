<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vendor Account Approved</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">
    <div style="max-width: 600px; margin: 0 auto; padding: 20px;">
        <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 30px; border-radius: 10px 10px 0 0;">
            <h1 style="color: white; margin: 0; font-size: 28px;">🎉 Congratulations!</h1>
        </div>
        
        <div style="background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px; border: 1px solid #e0e0e0;">
            <p style="font-size: 18px; margin-bottom: 20px;">
                Dear <strong>{{ $vendor->name }}</strong>,
            </p>
            
            <p style="font-size: 16px; margin-bottom: 15px;">
                We are pleased to inform you that your vendor account has been <strong style="color: #28a745;">approved</strong> on the Smart Tourism Platform!
            </p>
            
            <p style="font-size: 16px; margin-bottom: 15px;">
                You can now access your vendor dashboard and start creating tourism packages for travelers.
            </p>

            @if($notes)
            <div style="background: #e3f2fd; padding: 15px; border-left: 4px solid #2196f3; margin: 20px 0;">
                <p style="margin: 0; font-size: 14px; color: #1565c0;">
                    <strong>Note from our team:</strong><br>
                    {{ $notes }}
                </p>
            </div>
            @endif

            <div style="text-align: center; margin: 30px 0;">
                <a href="{{ route('vendor.dashboard') }}" 
                   style="display: inline-block; background: #28a745; color: white; padding: 15px 30px; text-decoration: none; border-radius: 5px; font-weight: bold; font-size: 16px;">
                    Access Your Dashboard
                </a>
            </div>

            <div style="background: #fff3cd; padding: 15px; border-left: 4px solid #ffc107; margin: 20px 0;">
                <p style="margin: 0; font-size: 14px; color: #856404;">
                    <strong>Next Steps:</strong>
                    <ul style="margin: 10px 0 0 20px; padding: 0;">
                        <li>Complete your business profile</li>
                        <li>Add your first tourism package</li>
                        <li>Set up your booking preferences</li>
                        <li>Upload high-quality images</li>
                    </ul>
                </p>
            </div>

            <p style="font-size: 14px; color: #666; margin-top: 30px;">
                If you have any questions or need assistance, please don't hesitate to contact our support team.
            </p>

            <hr style="border: none; border-top: 1px solid #e0e0e0; margin: 30px 0;">

            <p style="font-size: 12px; color: #999; margin: 0;">
                This is an automated email. Please do not reply directly to this message.
            </p>
        </div>

        <div style="text-align: center; margin-top: 20px; font-size: 12px; color: #999;">
            <p style="margin: 0;">&copy; {{ date('Y') }} Smart Tourism Platform. All rights reserved.</p>
        </div>
    </div>
</body>
</html>
