<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class GuardianWeeklyProgressNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly string $learnerName, public readonly array $summary) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $sessions = (int) ($this->summary['sessions'] ?? 0);
        $message = (new MailMessage)
            ->subject($this->learnerName.' — weekly MyTest progress')
            ->greeting('Weekly learning update')
            ->line($sessions > 0
                ? $this->learnerName.' completed '.$sessions.' practice '.($sessions === 1 ? 'session' : 'sessions').' this week.'
                : $this->learnerName.' did not complete a practice session this week.')
            ->line('Average score: '.($this->summary['average_score'] ?? '—'))
            ->line('Time spent practising: '.($this->summary['practice_time'] ?? '0 minutes'));

        if (filled($this->summary['focus_topic'] ?? null)) {
            $message->line('Suggested focus: '.$this->summary['focus_topic']);
        }

        return $message
            ->action('Open MyTest', route('public.login'))
            ->line('This email contains a short summary only. Detailed learning activity remains inside the secure account.');
    }
}
