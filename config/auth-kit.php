<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Route prefix
    |--------------------------------------------------------------------------
    |
    | The package's own pages (account security, recovery codes and the
    | bundled CSS/JS assets) are registered under this prefix. Fortify's
    | own routes (login, register, two-factor challenge, ...) are not
    | changed by this package.
    |
    */
    'route_prefix' => 'auth-kit',

    /*
    |--------------------------------------------------------------------------
    | Layout
    |--------------------------------------------------------------------------
    |
    | The Blade layout used by the bundled screens. Publish the views
    | (php artisan vendor:publish --tag=auth-kit-views) to customise them,
    | or point this at any view name in your application.
    |
    */
    'layout' => 'auth-kit::layout',

    /*
    |--------------------------------------------------------------------------
    | Fortify views
    |--------------------------------------------------------------------------
    |
    | Register the bundled Blade views with Fortify. Set this to false if
    | your application renders its own login/register/2FA screens.
    |
    */
    'register_fortify_views' => true,

    /*
    |--------------------------------------------------------------------------
    | User model
    |--------------------------------------------------------------------------
    |
    | The model used for authentication. When null, the model configured on
    | the default auth provider (usually App\Models\User) is used.
    |
    */
    'user_model' => null,

    /*
    |--------------------------------------------------------------------------
    | Password policy
    |--------------------------------------------------------------------------
    |
    | Applied to registration and password reset. "uncompromised" checks
    | the Have I Been Pwned password range API, which needs outbound HTTPS.
    |
    */
    'password' => [
        'min' => 12,
        'mixed_case' => true,
        'numbers' => true,
        'symbols' => true,
        'uncompromised' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Rate limits
    |--------------------------------------------------------------------------
    |
    | Maximum attempts per minute for the authentication endpoints.
    |
    */
    'rate_limits' => [
        'login' => 5,
        'two_factor' => 5,
        'passkeys' => 10,
        'confirm_password' => 6,
        'registration' => 5,
        'password_reset' => 5,
        'email_otp' => 6,
    ],

    /*
    |--------------------------------------------------------------------------
    | Multi-factor session lifetime
    |--------------------------------------------------------------------------
    |
    | The "auth-kit.mfa" middleware requires the current session to have
    | verified a second factor (passkey, authenticator-app code, or email
    | sign-in code) within this many seconds. Remember-me and password-only
    | sessions must re-verify.
    |
    */
    'mfa' => [
        'session_ttl' => 43200,
    ],

    /*
    |--------------------------------------------------------------------------
    | Email sign-in code (email OTP)
    |--------------------------------------------------------------------------
    |
    | When enabled, a verified user without an authenticator app receives a
    | 6-digit code by email after a successful password check. This is in
    | addition to email address verification, which uses a signed link.
    |
    */
    'email_otp' => [
        'enabled' => true,
        'expires_after' => 600,      // seconds a code is valid
        'resend_cooldown' => 60,     // seconds between code emails
        'max_attempts' => 5,         // wrong guesses before the code is destroyed
    ],

    /*
    |--------------------------------------------------------------------------
    | Email queue
    |--------------------------------------------------------------------------
    |
    | Set AUTH_KIT_EMAIL_QUEUE=true to send verification links, password
    | resets and security alerts through Laravel's queue. Sign-in codes use
    | a dedicated high-priority queue so they are not delayed by bulk mail.
    | A queue worker must be running when this is enabled.
    |
    */
    'email' => [
        'queue' => [
            'enabled' => env('AUTH_KIT_EMAIL_QUEUE', false),
            'connection' => env('AUTH_KIT_EMAIL_QUEUE_CONNECTION') ?: null,
            'queues' => [
                'email_otp' => env('AUTH_KIT_EMAIL_QUEUE_OTP', 'mail-otp'),
                'verification' => env('AUTH_KIT_EMAIL_QUEUE_VERIFICATION', 'mail-verification'),
                'notifications' => env('AUTH_KIT_EMAIL_QUEUE_NOTIFICATIONS', 'mail-notifications'),
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Passkeys
    |--------------------------------------------------------------------------
    |
    | "autofill" enables the browser's passkey autofill dropdown on the
    | email field of the login screen (supported browsers only).
    |
    */
    'passkeys' => [
        'autofill' => false,
    ],

    /*
    |--------------------------------------------------------------------------
    | Security notifications
    |--------------------------------------------------------------------------
    |
    | Send the account's email address a notification when a security
    | setting changes (2FA enabled/disabled, passkey added/removed).
    |
    */
    'notifications' => [
        'security_changes' => true,
    ],
];
