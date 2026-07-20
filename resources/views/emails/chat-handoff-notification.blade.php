<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat Handoff Request</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">
    <div style="max-width: 600px; margin: 0 auto; padding: 20px;">
        <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 30px; border-radius: 10px 10px 0 0; text-align: center;">
            <h1 style="color: white; margin: 0; font-size: 24px;">New Chat Handoff Request</h1>
        </div>
        
        <div style="background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px; border: 1px solid #e0e0e0; border-top: none;">
            <p style="margin-top: 0;">A chat conversation has been escalated and requires human assistance.</p>
            
            <div style="background: white; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #667eea;">
                <h3 style="margin-top: 0; color: #667eea;">Conversation Details</h3>
                <p><strong>Conversation ID:</strong> #{{ $conversation->id }}</p>
                <p><strong>User:</strong> {{ $user ? $user->name : 'Guest User' }}</p>
                <p><strong>Email:</strong> {{ $user ? $user->email : 'Not available' }}</p>
                <p><strong>Language:</strong> {{ strtoupper($conversation->language) }}</p>
                <p><strong>Last Activity:</strong> {{ $conversation->last_activity_at ? $conversation->last_activity_at->diffForHumans() : 'Just now' }}</p>
            </div>

            <h3 style="color: #667eea;">Recent Messages</h3>
            <div style="max-height: 300px; overflow-y: auto; background: white; padding: 15px; border-radius: 8px; margin: 15px 0;">
                @foreach($messages->reverse() as $message)
                    <div style="margin-bottom: 15px; padding-bottom: 15px; border-bottom: 1px solid #eee;">
                        <div style="font-weight: bold; color: #667eea; font-size: 14px;">
                            {{ ucfirst($message->sender) }}
                            <span style="color: #999; font-weight: normal; font-size: 12px;">
                                - {{ $message->created_at->format('H:i') }}
                            </span>
                        </div>
                        <div style="color: #555; margin-top: 5px;">{{ $message->message }}</div>
                    </div>
                @endforeach
            </div>

            <div style="text-align: center; margin: 30px 0;">
                <a href="{{ url('/admin/chat-conversations/' . $conversation->id) }}" 
                   style="background: #667eea; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; display: inline-block; font-weight: bold;">
                    Take Over Conversation
                </a>
            </div>

            <p style="color: #777; font-size: 12px; text-align: center; margin-top: 30px;">
                This is an automated message from the Tourism Platform Chatbot System.
            </p>
        </div>
    </div>
</body>
</html>
