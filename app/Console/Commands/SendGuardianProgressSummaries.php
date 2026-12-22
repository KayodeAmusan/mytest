<?php

namespace App\Console\Commands;

use App\Models\ExternalIdentity;
use App\Models\NotificationDelivery;
use App\Models\PracticeSession;
use App\Models\PublicLearnerProfile;
use App\Notifications\GuardianWeeklyProgressNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class SendGuardianProgressSummaries extends Command
{
    protected $signature = 'assessment:send-guardian-progress';

    protected $description = 'Queue privacy-safe weekly progress summaries for guardians of public minor learners';

    public function handle(): int
    {
        $period = now()->startOfWeek()->toDateString();
        PublicLearnerProfile::query()->with('user')->whereNotNull('guardian_email')->chunkById(100, function ($profiles) use ($period) {
            foreach ($profiles as $profile) {
                $identity = ExternalIdentity::query()->where('user_id', $profile->user_id)->whereNull('tenant_id')->where('status', 'active')->first();
                if (! $identity || ! $profile->user) {
                    continue;
                }
                $eventKey = 'guardian-weekly:'.$profile->id.':'.$period;
                if (! $this->reserve($eventKey, $profile->guardian_email, GuardianWeeklyProgressNotification::class)) {
                    continue;
                }
                $sessions = PracticeSession::query()->where('learner_identity_id', $identity->id)
                    ->where('status', 'completed')->where('completed_at', '>=', now()->subDays(7))->get();
                $seconds = (int) $sessions->sum(fn ($session) => $session->started_at && $session->completed_at ? $session->started_at->diffInSeconds($session->completed_at) : 0);
                $topics = $sessions->pluck('topic_summary')->filter()->flatMap(fn ($summary) => array_keys((array) $summary))->countBy()->sortDesc();
                Notification::route('mail', $profile->guardian_email)->notify(new GuardianWeeklyProgressNotification(
                    $profile->user->name,
                    [
                        'sessions' => $sessions->count(),
                        'average_score' => $sessions->isEmpty() ? '—' : round((float) $sessions->avg('score_percent')).'%',
                        'practice_time' => max(0, round($seconds / 60)).' minutes',
                        'focus_topic' => $topics->keys()->first(),
                    ]
                ));
            }
        });

        return self::SUCCESS;
    }

    private function reserve(string $key, string $recipient, string $type): bool
    {
        return NotificationDelivery::query()->firstOrCreate(['event_key' => $key], [
            'recipient' => $recipient, 'notification_type' => $type, 'queued_at' => now(),
        ])->wasRecentlyCreated;
    }
}
