# Lar Package Auth Kit

An install-and-done Laravel authentication package: login, registration, password reset, **authenticator app (TOTP) two-factor authentication**, and **passkeys (WebAuthn)**, with a bundled Blade UI, CSS and JavaScript.

The package is a thin UI and hardening layer over first-party Laravel packages:

| Concern | Powered by |
| --- | --- |
| Login / register / password reset / sessions | [Laravel Fortify](https://laravel.com/docs/fortify) |
| Authenticator app (TOTP, recovery codes) | Fortify + `pragmarx/google2fa` |
| Passkeys (WebAuthn) | [laravel/passkeys](https://github.com/laravel/passkeys-server) + Fortify's `passkeys` feature |
| Browser WebAuthn client | bundled `@laravel/passkeys` 0.4.2 + `@simplewebauthn/browser` 13.0.0 |

## Requirements

- PHP **8.2+**
- Laravel **12** or **13**
- Composer
- HTTPS in production (WebAuthn works on `http://localhost` for development)

Tested with PHP 8.2.34, Laravel 12, Fortify 1.45.0 and `laravel/passkeys` 0.3.1.

## Install in another project

### 1. Make the package available to Composer

While developing locally, add a path repository to the target project (`composer.json`):

```json
{
    "repositories": [
        {
            "type": "path",
            "url": "../LAR-Package"
        }
    ]
}
```

For real reuse, push this folder to a Git host and use a VCS repository (or your private registry / Packagist):

```json
{
    "repositories": [
        {
            "type": "vcs",
            "url": "https://github.com/your-name/lar-package"
        }
    ]
}
```

### 2. Require it and run the installer

```bash
composer require lar-package/auth-kit:@dev   # omit @dev once tagged
php artisan auth-kit:install
php artisan migrate
```

The installer:

- publishes `config/fortify.php` (features, hardening options, rate limiters, passkey settings),
- publishes `config/auth-kit.php`,
- copies the migration that adds the Fortify two-factor columns to `users` and creates the `passkeys` table,
- adds `TwoFactorAuthenticatable`, `PasskeyAuthenticatable` and `PasskeyUser` to your user model (with a backup under `storage/auth-kit-backups`),
- checks `APP_KEY` and `APP_URL` and prints the URLs to open.

Options:

```bash
php artisan auth-kit:install --views    # also publish Blade views for editing
php artisan auth-kit:install --migrate  # run migrations right away
php artisan auth-kit:install --skip-model
php artisan auth-kit:install --force    # overwrite existing configs / views / migration
```

### 3. Configure the URL

Set `.env`:

```dotenv
APP_URL=https://your-app.example.com
```

Passkey registration and sign-in are tied to this origin. In production it must be the real `https://` address. For local development `http://localhost:8000` works.

### 4. Open the app

| Page | Path |
| --- | --- |
| Register | `/register` |
| Sign in (passkey or password) | `/login` |
| Two-factor challenge | `/two-factor-challenge` |
| Account security (2FA + passkeys + recovery codes) | `/auth-kit/account` |
| Password reset | `/forgot-password` |

After signing in, users land on the account security page (`fortify.home` is set to `/auth-kit/account` by the published Fortify config). Change `home` in `config/fortify.php` to your own dashboard whenever you like.

## What the user sees

1. **Register** with name, email and a strong password.
2. On the account page, confirm the password once (Fortify's `password.confirm` protection) before changing security settings.
3. **Set up authenticator app**: a QR code (plus a manual setup key) is shown; the user enters a 6-digit code to confirm; eight one-time recovery codes are displayed.
4. **Add a passkey**: the browser (or password manager) creates a passkey protected by fingerprint, face or device PIN. Several passkeys can be registered and removed.
5. **Sign in** with any of:
   - a passkey (passwordless, phishing-resistant),
   - email + password + authenticator code,
   - email + password + a one-time recovery code.

The page is also reachable as `/auth-kit/account` and shows recovery codes again only after password confirmation.

## Security features included

- Strong password policy through Laravel's `Password` rule: minimum length 12, mixed case, numbers, symbols, and a Have I Been Pwned **uncompromised** check (configurable; fails open if the HIBP API is unreachable).
- Email addresses are normalised to lowercase and must be unique.
- Rate limiters on login (5/min, case-insensitive email + IP), the 2FA challenge (5/min), passkey endpoints (10/min, keyed by user ID or IP rather than the attacker-supplied credential ID), password confirmation (6/min), registration (5/min per IP) and password-reset link requests (5/min per IP).
- Fortify's TOTP provider already tracks the last accepted time step, so a code cannot be replayed.
- Recovery codes are single-use and stored encrypted by Fortify; once used, a code is replaced.
- TOTP secrets and recovery codes are encrypted at rest (Fortify).
- Two-factor authentication must be **confirmed** with a code before it becomes active.
- Enabling/disabling 2FA, viewing recovery codes, and registering/removing passkeys require a recent password confirmation (`confirmPassword`).
- The confirm-password screen also accepts a passkey for re-authentication.
- Passkeys: server-side WebAuthn validation through `laravel/passkeys`; relying party ID / allowed origins come from `config/fortify.php`; challenges are stored in the session and single-use; credentials belong to the signed-in user.
- Passkey deletion is authorised by owner ID; registration/deletion are rate limited and require password confirmation by default.
- Login/register/2FA use Fortify's session regeneration; logout invalidates the session.
- Email notification (configurable) when 2FA is enabled/disabled, a passkey is added/removed, or the password is changed.
- All forms use CSRF protection; passkey fetch requests send the CSRF token from the layout meta tag.
- `auth-kit.mfa` middleware alias to require that **the current session** verified an authenticator code or a passkey. It does not accept a password-only session just because the account happens to have a passkey registered.

### Enforcing MFA on app routes

```php
Route::middleware(['auth', 'auth-kit.mfa'])->group(function () {
    Route::get('/dashboard', DashboardController::class);
});
```

The middleware marks the session after a successful TOTP/recovery-code login, a passkey login or passkey re-confirmation, confirming a TOTP setup, or registering a passkey. Remember-me sessions, and password-only sign-ins of users who have a passkey but no TOTP enabled, do not carry that mark: they are redirected to the account security page with a message to sign out and sign in again using their second factor.

## Configuration

`config/auth-kit.php`:

| Key | Default | Purpose |
| --- | --- | --- |
| `route_prefix` | `auth-kit` | Prefix for the package's account pages and assets |
| `layout` | `auth-kit::layout` | Layout used by package views |
| `register_fortify_views` | `true` | Register the bundled Fortify views |
| `user_model` | `null` | Override the authenticatable model (defaults to the auth provider model) |
| `password.min` | `12` | Minimum password length |
| `password.mixed_case` / `numbers` / `symbols` | `true` | Required character classes |
| `password.uncompromised` | `true` | Check HIBP (needs outbound HTTPS) |
| `rate_limits.login` / `two_factor` / `passkeys` / `confirm_password` | `5` / `5` / `10` / `6` | Attempts per minute |
| `rate_limits.registration` / `password_reset` | `5` / `5` | Attempts per minute per IP for Fortify's unthrottled register and forgot-password routes |
| `mfa.session_ttl` | `43200` | Seconds a verified MFA session stays valid for `auth-kit.mfa` |
| `passkeys.autofill` | `false` | Enable the browser passkey autofill dropdown on the email field |
| `notifications.security_changes` | `true` | Email the user when security settings change |

`config/fortify.php` (published from `stubs/fortify.php`) enables registration, password reset, 2FA (with confirmation and password confirmation) and passkeys (with password confirmation), and wires rate limiters and passkey relying-party settings.

### Using an existing Fortify setup

If your app already publishes `config/fortify.php`, the installer leaves it alone. Merge these features/options:

```php
'features' => [
    Features::registration(),
    Features::resetPasswords(),
    Features::twoFactorAuthentication([
        'confirm' => true,
        'confirmPassword' => true,
    ]),
    Features::passkeys([
        'confirmPassword' => true,
    ]),
],

'passkeys' => [
    'relying_party_id' => parse_url(config('app.url'), PHP_URL_HOST),
    'allowed_origins' => [config('app.url')],
    'user_handle_secret' => env('PASSKEYS_USER_HANDLE_SECRET', config('app.key')),
    'timeout' => 60000,
],
```

The package's provider supplies security defaults when Fortify's options are absent, binds hardened registration/password-reset actions when the app has not bound its own, and defines its named rate limiters.

## Publishing / customising

```bash
php artisan vendor:publish --tag=auth-kit-config
php artisan vendor:publish --tag=auth-kit-views      # -> resources/views/vendor/auth-kit
php artisan vendor:publish --tag=auth-kit-migrations
php artisan vendor:publish --tag=auth-kit-fortify-config
```

Set `auth-kit.layout` to your own layout if you want the screens inside your app chrome. Your layout needs `@yield('content')`; include the package CSS/JS (`auth_kit()->asset('auth-kit.css')`, `auth_kit()->asset('auth-kit.js')`) if you use the bundled passkey buttons/forms, and keep `<meta name="csrf-token" content="{{ csrf_token() }}">` so the passkey client can send its CSRF header.

## The user model

If you prefer to patch it yourself instead of running the installer's automatic step:

```php
<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

class User extends Authenticatable implements PasskeyUser
{
    use Notifiable, TwoFactorAuthenticatable, PasskeyAuthenticatable;
}
```

The migration adds to the user table:

- `two_factor_secret` (text, nullable, encrypted by Fortify)
- `two_factor_recovery_codes` (text, nullable, encrypted by Fortify)
- `two_factor_confirmed_at` (timestamp, nullable)

and creates `passkeys` (name, credential id, credential JSON, last used at). If you use UUID user keys or a non-default user table, edit the published migration or the model before migrating.

## Endpoints

Fortify routes are standard (`/login`, `/register`, `/forgot-password`, `/reset-password/{token}`, `/two-factor-challenge`, `/user/confirm-password`, `/user/two-factor-*`, `/user/passkeys`). The package adds:

| Method | Path | Name | Notes |
| --- | --- | --- | --- |
| GET | `/auth-kit/account` | `auth-kit.account` | Security overview (auth required) |
| GET | `/auth-kit/account/confirm-password` | `auth-kit.account.confirm-password` | Leads through Fortify's password confirmation |
| GET | `/auth-kit/account/recovery-codes` | `auth-kit.account.recovery-codes` | Recovery codes, behind `password.confirm` |
| GET | `/auth-kit/assets/{path}` | `auth-kit.asset` | Bundled CSS/JS modules |

No npm build step is needed in the host project. The browser-side passkey code is served from the package itself.

## Deployment checklist

- `APP_URL` is your real HTTPS origin (and matches the domain users visit; `www` vs non-`www` matters).
- Run `php artisan migrate` and `php artisan config:cache` (then clear caches after config edits).
- Mail is configured if you keep security-change notifications enabled.
- Outbound HTTPS works if you keep the HIBP password check enabled.
- HTTPS is enforced (passkeys will not appear over plain HTTP outside `localhost`).
- Consider requiring `auth-kit.mfa` on sensitive routes.

## Testing

During development a throwaway Laravel 12 app in `testapp/` (not part of the Composer package distribution) was used to verify installation and every flow:

- `testapp/tests/Feature/AuthKitTest.php`: 22 tests / 165 assertions covering pages, registration, password policy, login, rate limiting (login, registration, reset request, passkey), password reset, 2FA enable/confirm/login, TOTP replay rejection, recovery codes, passkey options/removal, cross-user passkey deletion, XSS escaping of passkey names, account guards, and session-level MFA enforcement.
- `testapp/tests/e2e/auth-kit.cjs`: headless Chrome + CDP virtual authenticator: register → confirm password → register passkey → enable/confirm authenticator app → passkey sign-in → password + TOTP sign-in → recovery-code sign-in.

See `testapp/README.md` in the development workspace for how to run the demo and the tests.

## Notes and limits

- Passkeys are a passwordless primary factor. When enabled, a passkey sign-in does not also ask for a TOTP code (a passkey is already possession + user verification). If you need TOTP on top of passkeys for specific roles, that is an application-level policy.
- Authenticator-app codes can still be phished; passkeys are the phishing-resistant option. Offer both and keep recovery codes safe.
- Email-based account recovery is not included; a user who loses both their authenticator and all passkeys uses a recovery code. Plan an administrator reset process if needed.
- **Remember-me reduces the value of 2FA on a stolen cookie.** Fortify's "remember" cookie re-authenticates a new session without the 2FA challenge. Sessions protected by `auth-kit.mfa` still have to re-verify, but other authenticated pages do not. For high-security deployments, remove the remember-me checkbox from your published login view and consider overriding Fortify's login/remember behaviour; the package does not force this.
- A password reset rotates the remember token but does not terminate other already-authenticated sessions. If you need immediate global logout, purge server-side sessions for that user on password reset (session driver dependent) or use a "logout other devices" feature.
- Registration returns a validation error when an email already exists, which allows account enumeration. This mirrors standard Laravel validation; replace it with a generic response if enumeration is a concern for your threat model.
- The bundled JavaScript is the official `@laravel/passkeys` client (MIT) with `@simplewebauthn/browser` (MIT); see `THIRD_PARTY_NOTICES.md`.

## License

MIT — see `LICENSE`.
