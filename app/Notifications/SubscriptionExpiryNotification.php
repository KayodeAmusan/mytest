<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SubscriptionExpiryNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly string $learnerName, public readonly int $daysRemaining) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('MyTest access expires in '.$this->daysRemaining.' days')
            ->greeting('Subscription reminder')
            ->line($this->learnerName.'’s MyTest access expires in '.$this->daysRemaining.' days.')
            ->line('Renewing before expiry keeps practice access available; existing learning history remains protected.')
            ->action('Review subscription', route('public.login'));
    }
}
