<?php

namespace App\Console\Commands;

use App\Models\Entitlement;
use App\Models\NotificationDelivery;
use App\Models\PublicLearnerProfile;
use App\Notifications\SubscriptionExpiryNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class SendSubscriptionExpiryReminders extends Command
{
    protected $signature = 'assessment:send-expiry-reminders';

    protected $description = 'Queue seven-day and three-day public subscription reminders';

    public function handle(): int
    {
        foreach ([7, 3] as $days) {
            Entitlement::query()->with('learner.user')->whereNull('tenant_id')->where('status', 'active')
                ->whereBetween('ends_at', [now()->addDays($days)->startOfDay(), now()->addDays($days)->endOfDay()])
                ->chunkById(100, function ($entitlements) use ($days) {
                    foreach ($entitlements as $entitlement) {
                        $user = $entitlement->learner?->user;
                        if (! $user) {
                            continue;
                        }
                        $profile = PublicLearnerProfile::query()->where('user_id', $user->id)->first();
                        foreach (array_filter([$user->email, $profile?->guardian_email]) as $recipient) {
                            $key = 'expiry:'.$entitlement->id.':'.$days.':'.hash('sha256', strtolower($recipient));
                            if (! NotificationDelivery::query()->firstOrCreate(['event_key' => $key], [
                                'recipient' => $recipient, 'notification_type' => SubscriptionExpiryNotification::class, 'queued_at' => now(),
                            ])->wasRecentlyCreated) {
                                continue;
                            }
                            Notification::route('mail', $recipient)->notify(new SubscriptionExpiryNotification($user->name, $days));
                        }
                    }
                });
        }

        return self::SUCCESS;
    }
}
