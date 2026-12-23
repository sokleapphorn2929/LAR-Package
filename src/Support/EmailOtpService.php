<?php

namespace LarPackage\AuthKit\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Cache;
use LarPackage\AuthKit\Notifications\EmailLoginCode;
use Throwable;

class EmailOtpService
{
    /**
     * Is the email sign-in code feature enabled?
     */
    public function enabled(): bool
    {
        return (bool) config('auth-kit.email_otp.enabled', true);
    }

    /**
     * Should this user be challenged with an email code after a password check?
     */
    public function requiresChallenge(?Authenticatable $user): bool
    {
        if (! $this->enabled() || $user === null) {
            return false;
        }

        if (! AuthKit::emailVerificationEnabled()) {
            return false;
        }

        if (! $this->emailVerified($user) || $this->emailFor($user) === null) {
            return false;
        }

        if (AuthKit::twoFactorEnabled()
            && method_exists($user, 'hasEnabledTwoFactorAuthentication')
            && $user->hasEnabledTwoFactorAuthentication()) {
            return false;
        }

        return method_exists($user, 'notify');
    }

    /**
     * Send a fresh code unless the cooldown is active.
     *
     * @return array{sent: bool, reason: string, retry_after: int}
     */
    public function send(Authenticatable $user): array
    {
        $retryAfter = $this->cooldownRemaining($user);

        if ($retryAfter > 0) {
            return ['sent' => false, 'reason' => 'cooldown', 'retry_after' => $retryAfter];
        }

        if ($this->emailFor($user) === null) {
            return ['sent' => false, 'reason' => 'missing_email', 'retry_after' => 0];
        }

        $expires = max(60, (int) config('auth-kit.email_otp.expires_after', 600));
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        Cache::put($this->codeKey($user), [
            'hash' => $this->hash($code),
            'expires_at' => time() + $expires,
            'attempts' => 0,
        ], $expires);

        try {
            $notification = new EmailLoginCode($code, (int) ceil($expires / 60));

            if (AuthKit::emailQueueEnabled()) {
                $user->notify($notification);
            } else {
                $user->notifyNow($notification);
            }
        } catch (Throwable $e) {
            Cache::forget($this->codeKey($user));
            report($e);

            return ['sent' => false, 'reason' => 'failed', 'retry_after' => 0];
        }

        $cooldown = max(0, (int) config('auth-kit.email_otp.resend_cooldown', 60));

        if ($cooldown > 0) {
            Cache::put($this->cooldownKey($user), time() + $cooldown, $cooldown);
        }

        return ['sent' => true, 'reason' => 'sent', 'retry_after' => 0];
    }

    /**
     * Verify a code for the user. Codes are single-use and expire.
     */
    public function verify(Authenticatable $user, string $code): bool
    {
        $key = $this->codeKey($user);
        $payload = Cache::get($key);
        $code = preg_replace('/\D+/', '', trim($code)) ?? '';

        if (! is_array($payload)
            || ! is_string($payload['hash'] ?? null)
            || (int) ($payload['expires_at'] ?? 0) < time()) {
            Cache::forget($key);

            return false;
        }

        if (hash_equals($payload['hash'], $this->hash($code))) {
            Cache::forget($key);
            Cache::forget($this->cooldownKey($user));

            return true;
        }

        $attempts = (int) ($payload['attempts'] ?? 0) + 1;
        $maxAttempts = max(1, (int) config('auth-kit.email_otp.max_attempts', 5));

        if ($attempts >= $maxAttempts) {
            Cache::forget($key);
        } else {
            $payload['attempts'] = $attempts;
            Cache::put($key, $payload, max(1, (int) $payload['expires_at'] - time()));
        }

        return false;
    }

    /**
     * Seconds until another code may be requested.
     */
    public function cooldownRemaining(Authenticatable $user): int
    {
        $until = (int) Cache::get($this->cooldownKey($user), 0);

        return max(0, $until - time());
    }

    /**
     * Forget any pending code and cooldown for the user.
     */
    public function clear(Authenticatable $user): void
    {
        Cache::forget($this->codeKey($user));
        Cache::forget($this->cooldownKey($user));
    }

    /**
     * The email address used for sign-in codes.
     */
    public function emailFor(Authenticatable $user): ?string
    {
        $email = method_exists($user, 'getEmailForVerification')
            ? $user->getEmailForVerification()
            : ($user->email ?? null);

        return is_string($email) && $email !== '' ? $email : null;
    }

    /**
     * Has the user verified their email address?
     */
    protected function emailVerified(Authenticatable $user): bool
    {
        return method_exists($user, 'hasVerifiedEmail')
            ? (bool) $user->hasVerifiedEmail()
            : true;
    }

    protected function codeKey(Authenticatable $user): string
    {
        return 'auth-kit:email-otp:code:'.$user->getAuthIdentifier();
    }

    protected function cooldownKey(Authenticatable $user): string
    {
        return 'auth-kit:email-otp:cooldown:'.$user->getAuthIdentifier();
    }

    protected function hash(string $code): string
    {
        return hash_hmac('sha256', $code, (string) config('app.key'));
    }
}
