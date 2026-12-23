<?php

namespace LarPackage\AuthKit\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;

class QueuedResetPassword extends ResetPassword implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(#[\SensitiveParameter] $token)
    {
        parent::__construct($token);

        $this->connection = config('auth-kit.email.queue.connection');
        $this->queue = config('auth-kit.email.queue.queues.notifications', 'mail-notifications');
    }
}
