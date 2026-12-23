<?php

namespace LarPackage\AuthKit\Listeners;

use Laravel\Fortify\Events\PasswordUpdatedViaController;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;
use Laravel\Fortify\Events\TwoFactorAuthenticationEnabled;
use Laravel\Passkeys\Events\PasskeyDeleted;
use Laravel\Passkeys\Events\PasskeyRegistered;
use LarPackage\AuthKit\Notifications\SecuritySettingChanged;
use LarPackage\AuthKit\Support\AuthKit;

class NotifyUserOfSecurityChange
{
    /**
     * Map events to a human readable setting / action pair.
     *
     * @var array<class-string, array{0: string, 1: string}>
     */
    protected array $changes = [
        TwoFactorAuthenticationEnabled::class => ['two-factor authentication', 'enabled'],
        TwoFactorAuthenticationDisabled::class => ['two-factor authentication', 'disabled'],
        PasswordUpdatedViaController::class => ['password', 'changed'],
        PasskeyRegistered::class => ['passkey', 'added'],
        PasskeyDeleted::class => ['passkey', 'removed'],
    ];

    /**
     * Handle the event.
     */
    public function handle(object $event): void
    {
        if (! config('auth-kit.notifications.security_changes', true)) {
            return;
        }

        $change = $this->changes[$event::class] ?? null;
        $user = $event->user ?? null;

        if ($change === null || $user === null || ! method_exists($user, 'notify')) {
            return;
        }

        rescue(function () use ($user, $change) {
            $notification = new SecuritySettingChanged($change[0], $change[1]);

            if (AuthKit::emailQueueEnabled()) {
                $user->notify($notification);
            } else {
                $user->notifyNow($notification);
            }
        });
    }
}
