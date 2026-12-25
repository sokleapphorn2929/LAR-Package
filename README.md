# Lar Package Auth Kit

An install-and-done Laravel authentication package: login, registration, **email address verification**, password reset, **authenticator app (TOTP) two-factor authentication**, **email sign-in codes**, and **passkeys (WebAuthn)**, with a bundled Blade UI, CSS and JavaScript.

> **Documentation website:** a standalone docs site (Vue 3 + Tailwind CSS, animated, with English and Khmer) is included in [`docs/index.html`](docs/index.html). It can be published from the `/docs` folder with GitHub Pages. To preview it locally, run `cd docs`, then `npm install` and `npm run dev` (open `http://127.0.0.1:5173`).

The package is a thin UI and hardening layer over first-party Laravel packages:

| Concern | Powered by |
| --- | --- |
| Login / register / password reset / sessions | [Laravel Fortify](https://laravel.com/docs/fortify) |
| Email address verification | Fortify's `emailVerification` feature + signed links |
| Authenticator app (TOTP, recovery codes) | Fortify + `pragmarx/google2fa` |
| Email sign-in codes | this package (6-digit, hashed, expiring codes) |
| Passkeys (WebAuthn) | [laravel/passkeys](https://github.com/laravel/passkeys-server) + Fortify's `passkeys` feature |
| Browser WebAuthn client | bundled `@laravel/passkeys` 0.4.2 + `@simplewebauthn/browser` 13.0.0 |

## Requirements

- PHP **8.2+**
- Laravel **12** or **13**
- Composer
- A working Laravel mailer for verification links and sign-in codes (the demo uses `MAIL_MAILER=log`)
- A cache store that persists across requests for email codes (Laravel's default `database` or `file` cache is fine; do not use `array` in production)
- A running queue worker if you enable queued email (`AUTH_KIT_EMAIL_QUEUE=true`)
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
            "url": "https://github.com/sokleapphorn2929/LAR-Package"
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

- publishes `config/fortify.php` (features including `emailVerification`, hardening options, rate limiters, passkey settings),
- publishes `config/auth-kit.php`,
- copies the migration that adds the Fortify two-factor columns to `users` and creates the `passkeys` table,
- adds `TwoFactorAuthenticatable`, `PasskeyAuthenticatable`, `QueuesAuthEmails`, `PasskeyUser` and `MustVerifyEmail` to your user model (with a backup under `storage/auth-kit-backups`),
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

### 4. Configure email

Email verification links, email sign-in codes, password-reset links and security-change notifications are sent through Laravel's mailer.

- **Production:** configure your SMTP or API mailer with `MAIL_*` values and `MAIL_FROM_ADDRESS` (see [Email configuration](#email-configuration)).
- **Local testing:** `MAIL_MAILER=log` writes each email to `storage/logs/laravel.log` — no email server is needed.
- **Queue (optional):** set `AUTH_KIT_EMAIL_QUEUE=true` to send emails through a queue worker (see [Queueing email](#queueing-email)).

### 5. Open the app

| Page | Path |
| --- | --- |
| Register | `/register` |
| Verify email address | `/email/verify` |
| Sign in (passkey or password) | `/login` |
| Two-factor challenge | `/two-factor-challenge` |
| Email sign-in code (after password) | `/auth-kit/email-code` |
| Account security (2FA + passkeys + recovery codes) | `/auth-kit/account` |
| Password reset | `/forgot-password` |

After signing in, users land on the account security page (`fortify.home` is set to `/auth-kit/account` by the published Fortify config). Change `home` in `config/fortify.php` to your own dashboard whenever you like. Until the email address is verified, the package's account routes redirect to `/email/verify`.

## What the user sees

1. **Register** with name, email and a strong password. A verification email with a signed link is sent; the account page stays locked until the address is verified.
2. After verifying, on the account page confirm the password once (Fortify's `password.confirm` protection) before changing security settings.
3. **Set up authenticator app**: a QR code (plus a manual setup key) is shown; the user enters a 6-digit code to confirm; eight one-time recovery codes are displayed.
4. **Add a passkey**: the browser (or password manager) creates a passkey protected by fingerprint, face or device PIN. Several passkeys can be registered and removed.
5. **Sign in** with any of:
   - a passkey (passwordless, phishing-resistant; skips the email code and authenticator app),
   - email + password → **6-digit email code** → signed in (for verified accounts without an authenticator app),
   - email + password → **6-digit email code** → **authenticator code** → signed in (when an authenticator app is enabled),
   - at the authenticator step, a one-time recovery code can be used instead of the authenticator code.

The email code is sent automatically after a successful password check when Fortify's `emailVerification` feature is enabled and the account's email address is verified. It is 6 digits, valid for 10 minutes, single-use, hashed in the cache, limited to 5 wrong attempts, and resendable once per 60 seconds. After the email code is verified, accounts with a confirmed authenticator app must also pass the TOTP challenge before they are signed in. Unverified accounts do not receive email codes; they must verify their email first.

The page is also reachable as `/auth-kit/account` and shows recovery codes again only after password confirmation.

## Email configuration

Email features depend on two settings being correct:

1. **`APP_URL`** — verification links are generated from it. Locally use `http://localhost:8000`; in production use your real `https://` origin.
2. **`MAIL_*`** — a real mailer in production; the `log` mailer is fine for local development.

### Production SMTP example

Update `.env` with the details from your mail provider:

```dotenv
APP_URL=https://your-domain.com

MAIL_MAILER=smtp
MAIL_SCHEME=null
MAIL_HOST=smtp.your-domain.com
MAIL_PORT=587
MAIL_USERNAME=your-smtp-username
MAIL_PASSWORD=your-smtp-password
MAIL_FROM_ADDRESS="no-reply@your-domain.com"
MAIL_FROM_NAME="${APP_NAME}"
```

- Laravel 12 uses `MAIL_SCHEME` instead of the older `MAIL_ENCRYPTION`. Leave `MAIL_SCHEME=null` (or `smtp`) for port `587` (STARTTLS); use `smtps` with port `465`.
- `MAIL_FROM_ADDRESS` should be an address on a domain you own and have verified with your provider.
- Configure SPF, DKIM and DMARC records for the sending domain to improve deliverability.
- For Amazon SES, Mailgun, Postmark or Resend, install Laravel's driver package and set `MAIL_MAILER` to `ses`, `mailgun`, `postmark` or `resend`. See the [Laravel mail documentation](https://laravel.com/docs/mail).
- After changing `.env`, run `php artisan config:clear` (or rebuild with `php artisan config:cache`).

### Gmail example (testing only)

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=you@gmail.com
MAIL_PASSWORD=your-16-character-app-password
MAIL_SCHEME=null
MAIL_FROM_ADDRESS="you@gmail.com"
MAIL_FROM_NAME="${APP_NAME}"
```

Gmail requires 2-Step Verification and an **App Password** (not your normal password). Gmail is fine for local/small tests; use a transactional provider in production.

**No domain yet?** This Gmail setup needs no domain: set `MAIL_FROM_ADDRESS` to the same Gmail address. Because verification links use `APP_URL` (`http://localhost:8000`), open them on the same computer and browser where you registered — `localhost` does not exist on a phone or another machine. If Gmail App Passwords are unavailable (for example a managed Google Workspace account), use Mailtrap's sandbox SMTP or the `log` mailer for testing.

### Queueing email

By default, emails are sent synchronously during the request. To use Laravel's queue (recommended for production and high-traffic applications), add:

```dotenv
AUTH_KIT_EMAIL_QUEUE=true
```

Then keep a queue worker running:

```bash
php artisan queue:work --queue=mail-otp,mail-verification,mail-notifications
```

Queue names can be customised with `AUTH_KIT_EMAIL_QUEUE_OTP`, `AUTH_KIT_EMAIL_QUEUE_VERIFICATION` and `AUTH_KIT_EMAIL_QUEUE_NOTIFICATIONS`. Set `AUTH_KIT_EMAIL_QUEUE_CONNECTION` (for example `redis`) to choose a connection; when unset, Laravel's default queue connection is used. For local testing, `QUEUE_CONNECTION=database` is enough (Laravel's default `jobs` table is created by `php artisan migrate`).

| Email | Default queue | Priority |
| --- | --- | --- |
| Sign-in code | `mail-otp` | High — user is waiting to sign in |
| Verification link | `mail-verification` | Normal |
| Password reset / security alerts | `mail-notifications` | Normal |

- The sign-in code notification and password-reset notification are queued as encrypted jobs (`ShouldBeEncrypted`), so their codes/tokens are not stored in plain text in the queue payload. Verification links are generated when the job runs, not when it is queued.
- Use a transactional provider (SES, Postmark, Resend, Mailgun) and Redis/SQS with Horizon or Supervisor in production rather than Gmail SMTP.
- **A worker must be running.** If the worker stops, users will not receive sign-in codes or verification emails. Monitor failed jobs with `php artisan queue:failed`.
- Sign-in codes expire after 10 minutes; keep the `mail-otp` queue fast and lightly loaded.
- Set `AUTH_KIT_EMAIL_QUEUE=false` to return to synchronous sending.
- After changing `.env`, run `php artisan config:clear`.

### Local development with the log mailer

Keep the default:

```dotenv
MAIL_MAILER=log
```

No email is delivered. Laravel writes the complete message to `storage/logs/laravel.log`, which is the easiest way to test locally.

**PowerShell — find the latest verification link:**

```powershell
Select-String -Path storage\logs\laravel.log -Pattern 'email/verify/' | Select-Object -Last 1
```

**PowerShell — find the latest 6-digit sign-in code:**

```powershell
Select-String -Path storage\logs\laravel.log -Pattern 'Enter this 6-digit code' -Context 0,3
```

**Bash:**

```bash
grep 'email/verify/' storage/logs/laravel.log | tail -n 1
grep -A3 'Enter this 6-digit code' storage/logs/laravel.log | tail -n 5
```

Copy the full verification URL (including `?expires=...&signature=...`) into the same browser session where you registered. The log contains live verification links and codes — never share it and never use `MAIL_MAILER=log` in production (users would receive no emails).

### Troubleshooting

- Changed `.env` but nothing happened: run `php artisan config:clear` (or `php artisan config:cache`).
- No log file: send a registration/reset request first; check that `storage/logs` is writable.
- SMTP errors: check `storage/logs/laravel.log` and your provider's host, port, username and password. Gmail needs an App Password.
- Verification link points to the wrong host: set `APP_URL` to the exact URL and port you use in the browser.
- "Too many attempts" while testing: wait a minute, or run `php artisan cache:clear` in local development.

## Local testing guide

### 1. Create a test Laravel app

```bash
composer create-project laravel/laravel auth-test
cd auth-test
composer config repositories.auth-kit path ../LAR-Package
composer require lar-package/auth-kit:@dev
php artisan auth-kit:install
php artisan migrate
```

Adjust the path if the package is somewhere else (for a Git install, use a `vcs` repository instead).

### 2. Use the log mailer and the correct URL

Set these in `auth-test/.env`:

```dotenv
APP_URL=http://localhost:8000
MAIL_MAILER=log
```

Then run `php artisan config:clear`. The default Laravel 12 `CACHE_STORE=database` and `SESSION_DRIVER=database` are fine because `php artisan migrate` creates those tables.

### 3. Start the app

```bash
php artisan serve --host=localhost --port=8000
```

### 4. Test registration and email verification

1. Open http://localhost:8000/register and create an account.
2. You are redirected to `/auth-kit/account`, which sends you to `/email/verify` because the email is not verified yet.
3. Find the verification link in the log:

   ```powershell
   Select-String -Path storage\logs\laravel.log -Pattern 'email/verify/' | Select-Object -Last 1
   ```

4. Open that full URL in the **same browser** where you registered. Your email is now verified and the account page unlocks.

### 5. Test the email sign-in code

1. Sign out, then sign in at `/login` with your email and password.
2. Because no authenticator app is enabled, you are redirected to `/auth-kit/email-code` and a 6-digit code is logged:

   ```powershell
   Select-String -Path storage\logs\laravel.log -Pattern 'Enter this 6-digit code' -Context 0,3
   ```

3. Enter the code to finish signing in. You land on `/auth-kit/account` with a verified MFA session.

### 6. Test authenticator app and passkey

1. On `/auth-kit/account`, click **Confirm password**, then:
   - **Set up authenticator app** and confirm the 6-digit code, or
   - **Add passkey** (needs `http://localhost:8000` or HTTPS; the browser will ask for fingerprint/face/PIN).
2. Sign out and sign in again:
   - **Sign in with a passkey** → no password and no email code.
   - Email + password when an authenticator app is enabled → authenticator code, not email code.
   - Email + password when only email code is available → 6-digit email code.

Use the same host/port in the browser as `APP_URL`; otherwise passkey registration fails and verification links point to the wrong place.

### 7. Optional — test queue mode locally

To test queued email with the database queue:

```dotenv
AUTH_KIT_EMAIL_QUEUE=true
QUEUE_CONNECTION=database
```

Run `php artisan config:clear`, then start the worker in a second terminal while `php artisan serve` runs:

```bash
php artisan queue:work --queue=mail-otp,mail-verification,mail-notifications
```

Register and sign in again — the log file will only show emails after the worker processes the jobs. Set `AUTH_KIT_EMAIL_QUEUE=false` and run `php artisan config:clear` to return to synchronous sending.

## Security features included

- Strong password policy through Laravel's `Password` rule: minimum length 12, mixed case, numbers, symbols, and a Have I Been Pwned **uncompromised** check (configurable; fails open if the HIBP API is unreachable).
- Email addresses are normalised to lowercase and must be unique.
- **Email verification** uses a signed, time-limited link. The package's account routes apply the `verified` middleware while Fortify's `emailVerification` feature is enabled.
- **Email sign-in codes** are generated with `random_int`, stored as an HMAC hash (never plain text), expire after 10 minutes, are invalidated after 5 wrong attempts, use a 60-second send cooldown, and are protected by a per-user/IP rate limiter (6/min). Sending happens only after the password has been verified. A code is never accepted for an unverified email address. When an authenticator app is enabled, login order is **password → email code → authenticator code**; passing the email step alone does not sign the user in.
- Rate limiters on login (5/min, case-insensitive email + IP), the 2FA challenge (5/min), passkey endpoints (10/min, keyed by user ID or IP rather than the attacker-supplied credential ID), password confirmation (6/min), email-code verification/resend (6/min), registration (5/min per IP) and password-reset link requests (5/min per IP).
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
- `auth-kit.mfa` middleware alias to require that **the current session** verified a second factor: an authenticator code, passkey, or email sign-in code. It does not accept a password-only session just because the account happens to have a passkey registered.

### Enforcing MFA on app routes

```php
Route::middleware(['auth', 'auth-kit.mfa'])->group(function () {
    Route::get('/dashboard', DashboardController::class);
});
```

The middleware marks the session after the final successful login: a TOTP/recovery-code login, an email-code-only login (accounts without an authenticator app), a passkey login or passkey re-confirmation, confirming a TOTP setup, or registering a passkey. Passing only the email-code step for an account that also has an authenticator app does not mark the session because the user is not signed in yet. Remember-me sessions, and password-only sign-ins that did not complete a second factor, do not carry that mark: they are redirected to the account security page with a message to sign out and sign in again using their second factor.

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
| `rate_limits.email_otp` | `6` | Attempts per minute for email-code verification and resend (per user/IP) |
| `mfa.session_ttl` | `43200` | Seconds a verified MFA session stays valid for `auth-kit.mfa` |
| `email_otp.enabled` | `true` | Require an emailed 6-digit code after password login when TOTP is not active (also requires Fortify's `emailVerification` feature and a verified email) |
| `email_otp.expires_after` | `600` | Seconds an email code stays valid |
| `email_otp.resend_cooldown` | `60` | Seconds between sending email codes |
| `email_otp.max_attempts` | `5` | Wrong guesses before a code is destroyed |
| `email.queue.enabled` | `false` (`AUTH_KIT_EMAIL_QUEUE`) | Send verification/reset/security emails and sign-in codes through the queue |
| `email.queue.connection` | `null` | Queue connection; `null` uses Laravel's default |
| `email.queue.queues.email_otp` / `verification` / `notifications` | `mail-otp` / `mail-verification` / `mail-notifications` | Queue names |
| `passkeys.autofill` | `false` | Enable the browser passkey autofill dropdown on the email field |
| `notifications.security_changes` | `true` | Email the user when security settings change |

`config/fortify.php` (published from `stubs/fortify.php`) enables registration, password reset, email verification, 2FA (with confirmation and password confirmation) and passkeys (with password confirmation), and wires rate limiters and passkey relying-party settings.

### Using an existing Fortify setup

If your app already publishes `config/fortify.php`, the installer leaves it alone. Merge these features/options:

```php
'features' => [
    Features::registration(),
    Features::resetPasswords(),
    Features::emailVerification(),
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

The email-code step is inserted into Fortify's login pipeline automatically when `email_otp.enabled` is true and no custom `pipelines.login` array is configured. It runs **before** Fortify's two-factor redirect, so the order is: password → email code → authenticator app challenge → signed in. If you use a custom login pipeline or `Fortify::authenticateThrough()`, add `LarPackage\AuthKit\Actions\EmailOtpChallenge::class` before `Laravel\Fortify\Contracts\RedirectsIfTwoFactorAuthenticatable` (or `RedirectIfTwoFactorAuthenticatable`) and before `Laravel\Fortify\Actions\AttemptToAuthenticate::class`. If you use `Fortify::authenticateUsing()`, the email-code challenge is skipped because that callback owns credential validation.

### Upgrading from an earlier version

If `config/fortify.php` already exists, the installer will not overwrite it. Add `Features::emailVerification()` to its `features` array, then run `php artisan auth-kit:install` to add `MustVerifyEmail` and the `QueuesAuthEmails` trait to your user model (or add them manually). Set `email_otp.enabled` to `false` in `config/auth-kit.php` if you only want email verification and do not want email sign-in codes. The `QueuesAuthEmails` trait is what makes verification and password-reset emails respect `AUTH_KIT_EMAIL_QUEUE`.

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
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use LarPackage\AuthKit\Concerns\QueuesAuthEmails;

class User extends Authenticatable implements PasskeyUser, MustVerifyEmail
{
    use Notifiable, TwoFactorAuthenticatable, PasskeyAuthenticatable, QueuesAuthEmails;
}
```

The migration adds to the user table:

- `two_factor_secret` (text, nullable, encrypted by Fortify)
- `two_factor_recovery_codes` (text, nullable, encrypted by Fortify)
- `two_factor_confirmed_at` (timestamp, nullable)

and creates `passkeys` (name, credential id, credential JSON, last used at). If you use UUID user keys or a non-default user table, edit the published migration or the model before migrating.

## Endpoints

Fortify routes are standard (`/login`, `/register`, `/email/verify`, `/email/verify/{id}/{hash}`, `/forgot-password`, `/reset-password/{token}`, `/two-factor-challenge`, `/user/confirm-password`, `/user/two-factor-*`, `/user/passkeys`). The package adds:

| Method | Path | Name | Notes |
| --- | --- | --- | --- |
| GET | `/auth-kit/account` | `auth-kit.account` | Security overview (auth required) |
| GET | `/auth-kit/account/confirm-password` | `auth-kit.account.confirm-password` | Leads through Fortify's password confirmation |
| GET | `/auth-kit/account/recovery-codes` | `auth-kit.account.recovery-codes` | Recovery codes, behind `password.confirm` |
| GET | `/auth-kit/email-code` | `auth-kit.email-code.challenge` | Email sign-in code form (guest, pending password login) |
| POST | `/auth-kit/email-code` | `auth-kit.email-code.verify` | Verify the email code and sign in |
| POST | `/auth-kit/email-code/resend` | `auth-kit.email-code.resend` | Send a new code (cooldown enforced) |
| GET | `/auth-kit/assets/{path}` | `auth-kit.asset` | Bundled CSS/JS modules |

No npm build step is needed in the host project. The browser-side passkey code is served from the package itself.

## Deployment checklist

- `APP_URL` is your real HTTPS origin (and matches the domain users visit; `www` vs non-`www` matters).
- Run `php artisan migrate` and `php artisan config:cache` (then clear caches after config edits).
- Mail is configured and deliverable — see [Email configuration](#email-configuration). Verification links and email sign-in codes depend on it.
- If `AUTH_KIT_EMAIL_QUEUE=true`, run and monitor a queue worker (Horizon/Supervisor) for `mail-otp`, `mail-verification` and `mail-notifications`.
- Add the `verified` middleware to your own application routes that require a confirmed email address.
- Outbound HTTPS works if you keep the HIBP password check enabled.
- HTTPS is enforced (passkeys will not appear over plain HTTP outside `localhost`).
- Consider requiring `auth-kit.mfa` on sensitive routes.

## Automated tests

During development a throwaway Laravel 12 app (not part of the Composer package distribution) was used to verify installation and every flow. The full suite passes **37 tests / 313 assertions**, covering pages, registration, email verification links, password policy, email-code login (cooldown, invalid codes, max attempts, single use, hashed storage, rate limiting), queued email delivery (verification, sign-in codes on `mail-otp`, security alerts, encrypted password-reset jobs, synchronous fallback), email-code-before-authenticator login order, login/registration/reset/passkey rate limits, password reset, 2FA enable/confirm/login, TOTP replay rejection, recovery codes, passkey options/removal, cross-user passkey deletion, XSS escaping of passkey names, account guards, and session-level MFA enforcement.

The passkey and authenticator-app flows were also exercised end to end in headless Chrome with a virtual authenticator before the email features were added; the email flows are covered by the feature suite above.

## Notes and limits

- Passkeys are a passwordless primary factor. When enabled, a passkey sign-in does not also ask for a TOTP code (a passkey is already possession + user verification). If you need TOTP on top of passkeys for specific roles, that is an application-level policy.
- Authenticator-app codes can still be phished; passkeys are the phishing-resistant option. Offer both and keep recovery codes safe.
- **Email sign-in codes are weaker than authenticator apps or passkeys:** anyone who controls the email inbox can use them. They are enabled by default because verified email is already required. Set `email_otp.enabled` to `false` if you want authenticator-app/passkey-only second factors.
- Email-based account recovery is not included; a user who loses both their authenticator and all passkeys uses a recovery code. Plan an administrator reset process if needed.
- **Remember-me reduces the value of 2FA (including email codes) on a stolen cookie.** Fortify's "remember" cookie re-authenticates a new session without the second-factor challenge. Sessions protected by `auth-kit.mfa` still have to re-verify, but other authenticated pages do not. For high-security deployments, remove the remember-me checkbox from your published login view and consider overriding Fortify's login/remember behaviour; the package does not force this.
- A password reset rotates the remember token but does not terminate other already-authenticated sessions. If you need immediate global logout, purge server-side sessions for that user on password reset (session driver dependent) or use a "logout other devices" feature.
- Registration returns a validation error when an email already exists, which allows account enumeration. This mirrors standard Laravel validation; replace it with a generic response if enumeration is a concern for your threat model.
- The bundled JavaScript is the official `@laravel/passkeys` client (MIT) with `@simplewebauthn/browser` (MIT); see `THIRD_PARTY_NOTICES.md`.

## License

MIT — see `LICENSE`.
