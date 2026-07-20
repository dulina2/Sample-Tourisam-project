<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Supported Languages
    |--------------------------------------------------------------------------
    |
    | This array defines all languages supported by the application.
    | Each language includes its code, native name, English name, and locale settings.
    |
    */

    'supported' => [
        'en' => [
            'name' => 'English',
            'native_name' => 'English',
            'locale' => 'en_US',
            'flag' => '🇺🇸',
            'direction' => 'ltr',
            'currency' => 'USD',
            'date_format' => 'F j, Y',
            'time_format' => 'g:i A',
        ],
        'si' => [
            'name' => 'Sinhala',
            'native_name' => 'සිංහල',
            'locale' => 'si_LK',
            'flag' => '🇱🇰',
            'direction' => 'ltr',
            'currency' => 'LKR',
            'date_format' => 'Y F j',
            'time_format' => 'H:i',
        ],
        'ta' => [
            'name' => 'Tamil',
            'native_name' => 'தமிழ்',
            'locale' => 'ta_LK',
            'flag' => '🇱🇰',
            'direction' => 'ltr',
            'currency' => 'LKR',
            'date_format' => 'Y F j',
            'time_format' => 'H:i',
        ],
        'fr' => [
            'name' => 'French',
            'native_name' => 'Français',
            'locale' => 'fr_FR',
            'flag' => '🇫🇷',
            'direction' => 'ltr',
            'currency' => 'EUR',
            'date_format' => 'j F Y',
            'time_format' => 'H:i',
        ],
        'de' => [
            'name' => 'German',
            'native_name' => 'Deutsch',
            'locale' => 'de_DE',
            'flag' => '🇩🇪',
            'direction' => 'ltr',
            'currency' => 'EUR',
            'date_format' => 'j. F Y',
            'time_format' => 'H:i',
        ],
        'ru' => [
            'name' => 'Russian',
            'native_name' => 'Русский',
            'locale' => 'ru_RU',
            'flag' => '🇷🇺',
            'direction' => 'ltr',
            'currency' => 'RUB',
            'date_format' => 'j F Y',
            'time_format' => 'H:i',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Default Language
    |--------------------------------------------------------------------------
    |
    | The default language for the application. This is used as the base language
    | for all content and as a fallback when translations are not available.
    |
    */

    'default' => 'en',

    /*
    |--------------------------------------------------------------------------
    | Auto-Detection
    |--------------------------------------------------------------------------
    |
    | Enable automatic language detection from browser settings.
    |
    */

    'auto_detect' => true,

    /*
    |--------------------------------------------------------------------------
    | Translation Cache Duration
    |--------------------------------------------------------------------------
    |
    | How long to cache translations in minutes. Set to null to cache forever.
    |
    */

    'cache_duration' => 60 * 24 * 7, // 1 week

    /*
    |--------------------------------------------------------------------------
    | OpenAI Configuration
    |--------------------------------------------------------------------------
    |
    | Settings for AI-powered translations.
    |
    */

    'openai' => [
        'model' => env('OPENAI_TRANSLATION_MODEL', 'gpt-4'),
        'temperature' => env('OPENAI_TRANSLATION_TEMPERATURE', 0.3),
        'max_tokens' => env('OPENAI_TRANSLATION_MAX_TOKENS', 2000),
        'min_confidence' => 0.7, // Minimum confidence score to auto-approve
    ],

    /*
    |--------------------------------------------------------------------------
    | Quality Thresholds
    |--------------------------------------------------------------------------
    |
    | Thresholds for translation quality assurance.
    |
    */

    'quality' => [
        'min_confidence' => 0.5, // Below this, flag for review
        'max_flags' => 3, // After this many flags, disable translation
    ],
];
