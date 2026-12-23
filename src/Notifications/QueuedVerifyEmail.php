<?php

namespace LarPackage\AuthKit\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

class QueuedVerifyEmail extends VerifyEmail implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct()
    {
        $this->connection = config('auth-kit.email.queue.connection');
        $this->queue = config('auth-kit.email.queue.queues.verification', 'mail-verification');
    }
}
