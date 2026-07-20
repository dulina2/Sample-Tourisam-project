<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Enable/Disable Google2FA
    |--------------------------------------------------------------------------
    |
    | This option allows you to enable or disable Google2FA for your application.
    |
    */
    'enabled' => env('GOOGLE2FA_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Company Name
    |--------------------------------------------------------------------------
    |
    | The company name that will be displayed in the Google Authenticator app.
    |
    */
    'company_name' => env('APP_NAME', 'Smart Tourism Platform'),

    /*
    |--------------------------------------------------------------------------
    | Secret Key
    |--------------------------------------------------------------------------
    |
    | The secret key used for encryption. You should generate a random string
    | and set it in your .env file.
    |
    */
    'secret' => env('GOOGLE2FA_SECRET'),

    /*
    |--------------------------------------------------------------------------
    | View Prefix
    |--------------------------------------------------------------------------
    |
    | The prefix for the views used by the package.
    |
    */
    'view' => [
        'prefix' => 'google2fa',
    ],

    /*
    |--------------------------------------------------------------------------
    | QR Code Service
    |--------------------------------------------------------------------------
    |
    | The service to use for generating QR codes.
    |
    */
    'qr_code' => [
        'service' => 'svg', // Options: svg, image, inline
    ],

    /*
    |--------------------------------------------------------------------------
    | OTP Window
    |--------------------------------------------------------------------------
    |
    | The number of seconds the OTP is valid for.
    |
    */
    'otp_window' => 1,

    /*
    |--------------------------------------------------------------------------
    | Recovery Codes
    |--------------------------------------------------------------------------
    |
    | The number of recovery codes to generate.
    |
    */
    'recovery_codes' => [
        'count' => 8,
        'length' => 12,
    ],
];
