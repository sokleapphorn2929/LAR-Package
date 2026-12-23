<?php

namespace LarPackage\AuthKit\Concerns;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use LarPackage\AuthKit\Notifications\QueuedResetPassword;
use LarPackage\AuthKit\Notifications\QueuedVerifyEmail;
use LarPackage\AuthKit\Support\AuthKit;

trait QueuesAuthEmails
{
    /**
     * Send the email verification notification (queued when enabled).
     */
    public function sendEmailVerificationNotification()
    {
        if (AuthKit::emailQueueEnabled()) {
            $this->notify(new QueuedVerifyEmail);

            return;
        }

        $this->notifyNow(new VerifyEmail);
    }

    /**
     * Send the password reset notification (queued when enabled).
     */
    public function sendPasswordResetNotification(#[\SensitiveParameter] $token)
    {
        if (AuthKit::emailQueueEnabled()) {
            $this->notify(new QueuedResetPassword($token));

            return;
        }

        $this->notifyNow(new ResetPassword($token));
    }
}
