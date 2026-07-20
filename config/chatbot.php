<?php

return [
    /*
    |--------------------------------------------------------------------------
    | AI Chatbot Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration options for the AI travel chatbot system
    |
    */

    // OpenAI Model Configuration
    'model' => env('OPENAI_DEFAULT_MODEL', 'gpt-4'),
    
    // Rate Limiting
    'rate_limit_messages' => env('CHATBOT_RATE_LIMIT_MESSAGES', 30),
    'rate_limit_window' => env('CHATBOT_RATE_LIMIT_WINDOW', 60), // minutes
    
    // Caching
    'cache_ttl' => env('CHATBOT_CACHE_TTL', 1440), // minutes (24 hours)
    'cache_prefix' => 'chatbot:',
    
    // Context Management
    'max_context_messages' => env('CHATBOT_MAX_CONTEXT_MESSAGES', 10),
    
    // Streaming
    'enable_streaming' => env('CHATBOT_ENABLE_STREAMING', true),
    
    // Fallback
    'fallback_enabled' => env('CHATBOT_FALLBACK_ENABLED', true),
    'fallback_message' => 'I apologize, but I\'m experiencing technical difficulties right now. Please try again later or contact our support team for immediate assistance.',
    
    // Handoff
    'handoff_keywords' => [
        'complaint',
        'refund',
        'cancel booking',
        'payment issue',
        'emergency',
        'speak to human',
        'talk to agent',
        'manager',
        'support ticket',
        'billing problem',
    ],
    
    // Language Detection
    'supported_languages' => ['en', 'si', 'ta'],
    'default_language' => 'en',
    
    // Proactive Assistance
    'proactive_enabled' => true,
    'proactive_triggers' => [
        'package_viewed' => true,
        'cart_abandoned' => true,
        'booking_completed' => true,
    ],
];
