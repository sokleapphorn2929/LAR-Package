<?php

namespace LarPackage\AuthKit\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SecuritySettingChanged extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        public string $setting,
        public string $action,
    ) {
        $this->connection = config('auth-kit.email.queue.connection');
        $this->queue = config('auth-kit.email.queue.queues.notifications', 'mail-notifications');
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
            ->subject(ucfirst($this->setting).' '.$this->action)
            ->greeting('Security alert')
            ->line('The '.$this->setting.' for your account was '.$this->action.'.')
            ->line('If you did not make this change, secure your account immediately.');
    }
}
