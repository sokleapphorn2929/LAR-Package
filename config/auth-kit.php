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
    ],

    /*
    |--------------------------------------------------------------------------
    | Multi-factor session lifetime
    |--------------------------------------------------------------------------
    |
    | The "auth-kit.mfa" middleware requires the current session to have
    | verified a passkey or an authenticator-app code within this many
    | seconds. Remember-me and password-only sessions must re-verify.
    |
    */
    'mfa' => [
        'session_ttl' => 43200,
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
