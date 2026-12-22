<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class GuardianConsentVerificationNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly string $plainToken) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = route('guardian.consent', ['token' => $this->plainToken]);

        return (new MailMessage)
            ->subject('A learner account listed you as guardian')
            ->greeting('Guardian account notice')
            ->line('A learner registered for MyTest by Auracle using this guardian email address. The learner can sign in immediately under Auracle’s published educational-service privacy terms.')
            ->line('Review the data used for practice and choose whether to acknowledge, suspend access, or request deletion.')
            ->action('Review or manage access', $url)
            ->line('You may also reply to this email to request support. This secure management link expires in 30 days.');
    }
}
