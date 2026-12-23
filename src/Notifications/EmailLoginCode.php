<?php

namespace LarPackage\AuthKit\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EmailLoginCode extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        public string $code,
        public int $expiresMinutes,
    ) {
        $this->connection = config('auth-kit.email.queue.connection');
        $this->queue = config('auth-kit.email.queue.queues.email_otp', 'mail-otp');
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Build the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your sign-in code')
            ->greeting('Sign-in verification')
            ->line('Enter this 6-digit code to finish signing in to your account:')
            ->line($this->code)
            ->line("The code expires in {$this->expiresMinutes} minutes and can only be used once.")
            ->line('If you did not try to sign in, change your password immediately.');
    }
}
