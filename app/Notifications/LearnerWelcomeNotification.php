<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LearnerWelcomeNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Welcome to MyTest by Auracle')
            ->greeting('Welcome to MyTest')
            ->line('Your independent learner account is ready.')
            ->line('Use your dashboard to practise, review your test history and see which syllabus topics to study next.')
            ->action('Open MyTest', route('public.login'))
            ->line('Never share your password. Auracle will never ask for it by email.');
    }
}
