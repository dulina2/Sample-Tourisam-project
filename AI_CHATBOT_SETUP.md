# AI Travel Chatbot Setup Guide

## Overview

This document provides comprehensive instructions for setting up and configuring the AI-powered travel chatbot for the Sri Lankan tourism platform. The chatbot uses OpenAI GPT-4 to provide intelligent, contextual travel assistance to users.

## Features

### Core Capabilities
- **Contextual Conversations**: Remembers user's previous questions within session
- **Persistent Chat History**: Saves conversations for logged-in users
- **Multi-language Support**: Auto-detects and responds in Sinhala, Tamil, or English
- **Rate Limiting**: 30 messages per hour per user to prevent abuse
- **Fallback Responses**: Graceful error handling when API fails

### Travel-Specific Functions
- Package recommendations based on conversation
- Real-time availability checking
- Price calculations and comparisons
- Itinerary suggestions
- Weather information for destinations
- Cultural tips and local customs

### Proactive Assistance
- Automatic help offers when viewing packages
- Abandoned cart recovery messages
- Pre-booking checklist generation
- Post-booking travel tips

### Handoff System
- Escalate to human support when AI can't answer
- Chat transcript sharing with human agents
- Support ticket creation from chat

## Installation

### 1. Database Migration

Run the migration to create the required database tables:

```bash
php artisan migrate
```

This creates:
- `chat_conversations` - Stores conversation metadata
- `chat_messages` - Stores individual messages
- `chat_rate_limits` - Tracks rate limiting per user

### 2. Environment Configuration

Add the following to your `.env` file:

```env
# OpenAI API Configuration
OPENAI_API_KEY=your_openai_api_key_here
OPENAI_ORGANIZATION=your_organization_id (optional)
OPENAI_DEFAULT_MODEL=gpt-4

# AI Chatbot Configuration
CHATBOT_RATE_LIMIT_MESSAGES=30
CHATBOT_RATE_LIMIT_WINDOW=60
CHATBOT_CACHE_TTL=1440
CHATBOT_MAX_CONTEXT_MESSAGES=10
CHATBOT_ENABLE_STREAMING=true
CHATBOT_FALLBACK_ENABLED=true
```

### 3. Configuration File

The chatbot configuration is located at `config/chatbot.php`. You can customize:

- OpenAI model selection
- Rate limiting parameters
- Cache settings
- Context window size
- Streaming responses
- Handoff keywords

### 4. Queue Configuration

The chatbot uses Laravel queues for async processing. Ensure your queue worker is running:

```bash
php artisan queue:work
```

For production, use supervisor to keep the queue worker running:

```ini
[program:laravel-queue-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /path-to-your-project/artisan queue:work --sleep=3 --tries=3
autostart=true
autorestart=true
user=your-user
numprocs=1
redirect_stderr=true
stdout_logfile=/path-to-your-project/storage/logs/queue-worker.log
```

## Usage

### Frontend Integration

Add the chat widget to any page by including the Livewire component:

```blade
<livewire:chat-widget />
```

### Proactive Triggers

Trigger proactive assistance from your application:

```javascript
// When user views a package
Livewire.dispatch('packageViewed', { packageId: 123 });

// When cart is abandoned
Livewire.dispatch('cartAbandoned', { cartData: {...} });

// When booking is completed
Livewire.dispatch('bookingCompleted', { bookingId: 456 });
```

### API Endpoints

The chatbot provides REST API endpoints:

- `GET /api/chat/conversation` - Get or create conversation
- `POST /api/chat/message` - Send message and get AI response
- `GET /api/chat/history/{conversationId}` - Get conversation history
- `POST /api/chat/handoff/{conversationId}` - Request human handoff
- `GET /api/chat/recommendations` - Get package recommendations
- `POST /api/chat/availability` - Check package availability
- `POST /api/chat/calculate-price` - Calculate package price
- `POST /api/chat/generate-itinerary` - Generate travel itinerary
- `GET /api/chat/weather` - Get weather information
- `GET /api/chat/cultural-tips` - Get cultural tips
- `POST /api/chat/checklist` - Get pre-booking checklist
- `POST /api/chat/post-booking-tips` - Get post-booking tips

## Admin Panel

Access the chat conversation management panel at:

```
/admin/chat/conversations
```

Features:
- View all conversations with filtering and search
- Take over conversations from AI
- Send messages as human agent
- Close or delete conversations
- View conversation statistics

## Broadcasting Channels

The chatbot uses Laravel broadcasting for real-time updates. Configure your broadcasting driver in `.env`:

```env
BROADCAST_DRIVER=pusher
PUSHER_APP_ID=your_app_id
PUSHER_APP_KEY=your_app_key
PUSHER_APP_SECRET=your_app_secret
PUSHER_APP_CLUSTER=mt1
```

Install the required JavaScript dependencies:

```bash
npm install --save-dev laravel-echo pusher-js
```

## Customization

### Modifying the System Prompt

Edit the `buildSystemPrompt()` method in `app/Services/AIChatbotService.php` to customize the AI's behavior and personality.

### Adding Travel Functions

Add new travel-specific functions to the `AIChatbotService` class:

```php
public function yourCustomFunction(array $params): array
{
    // Your implementation
    return $result;
}
```

### Custom Handoff Logic

Modify the `shouldHandoffToHuman()` method to add custom handoff triggers.

## Monitoring and Logging

The chatbot logs all activities to Laravel's log system. Monitor:

- `storage/logs/laravel.log` - General application logs
- Chat processing times
- API errors and failures
- Rate limit violations

## Performance Optimization

### Caching

Responses are cached for 24 hours by default. Adjust `CHATBOT_CACHE_TTL` in your `.env` file.

### Rate Limiting

The default rate limit is 30 messages per hour per user. Adjust `CHATBOT_RATE_LIMIT_MESSAGES` and `CHATBOT_RATE_LIMIT_WINDOW` as needed.

### Queue Optimization

For high-traffic scenarios, increase queue workers:

```bash
php artisan queue:work --queue=high,default --max-jobs=1000 --max-time=3600
```

## Security Considerations

1. **API Key Security**: Never commit your OpenAI API key to version control
2. **Rate Limiting**: Always enforce rate limiting to prevent API abuse
3. **User Authentication**: Ensure proper authentication for sensitive operations
4. **Input Validation**: All user inputs are validated through Laravel's validation rules
5. **CORS**: Configure CORS settings if accessing API from different domains

## Troubleshooting

### OpenAI API Errors

If you encounter OpenAI API errors:
- Verify your API key is correct
- Check your OpenAI account has sufficient credits
- Review rate limits on your OpenAI plan

### Queue Not Processing

If messages aren't being processed:
- Ensure queue worker is running: `php artisan queue:work`
- Check queue configuration in `.env`
- Review queue logs in `storage/logs/queue-worker.log`

### Broadcasting Not Working

If real-time updates aren't working:
- Verify Pusher credentials are correct
- Check broadcasting driver in `.env`
- Ensure client-side Laravel Echo is configured

### Rate Limiting Issues

If users are being rate-limited incorrectly:
- Check `CHATBOT_RATE_LIMIT_MESSAGES` and `CHATBOT_RATE_LIMIT_WINDOW` settings
- Review `chat_rate_limits` table for stuck entries
- Clear stale rate limit entries if needed

## Testing

### Unit Tests

Run the test suite:

```bash
php artisan test --filter=Chatbot
```

### Manual Testing

Test the chatbot by:
1. Navigate to any page with the chat widget
2. Send a message in English, Sinhala, or Tamil
3. Verify AI responds in the correct language
4. Check conversation history persists
5. Test rate limiting by sending 31+ messages
6. Test handoff functionality

## Cost Management

OpenAI API costs can add up. To manage costs:

1. **Enable Caching**: Responses are cached by default
2. **Use GPT-3.5-Turbo**: For non-critical queries, use a cheaper model
3. **Monitor Usage**: Track API usage in OpenAI dashboard
4. **Set Budget Limits**: Configure spending limits in OpenAI account

## Support

For issues or questions:
- Check Laravel logs: `storage/logs/laravel.log`
- Review OpenAI API documentation: https://platform.openai.com/docs
- Contact development team for platform-specific issues

## Future Enhancements

Potential improvements:
- Voice input/output support
- Image recognition for travel photos
- Integration with booking system for direct bookings
- Sentiment analysis for user satisfaction
- Multi-turn conversation optimization
- Custom training on travel-specific data
