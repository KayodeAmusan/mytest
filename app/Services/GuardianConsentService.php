<?php

namespace App\Services;

use App\Models\ExternalIdentity;
use App\Models\GuardianConsentToken;
use App\Models\PublicLearnerProfile;
use App\Notifications\GuardianConsentVerificationNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class GuardianConsentService
{
    public function issue(PublicLearnerProfile $profile): void
    {
        $plain = Str::random(80);
        GuardianConsentToken::query()->where('public_learner_profile_id', $profile->id)->whereNull('used_at')->delete();
        GuardianConsentToken::query()->create([
            'public_learner_profile_id' => $profile->id,
            'token_hash' => hash('sha256', $plain),
            'expires_at' => now()->addDays(30),
        ]);
        $profile->update(['guardian_notified_at' => now()]);
        Notification::route('mail', $profile->guardian_email)
            ->notify(new GuardianConsentVerificationNotification($plain));
    }

    public function verify(string $plain): void
    {
        DB::transaction(function () use ($plain) {
            $token = GuardianConsentToken::query()->with('profile')->where('token_hash', hash('sha256', $plain))->lockForUpdate()->first();
            if (! $token || $token->used_at || $token->expires_at->isPast()) {
                throw ValidationException::withMessages(['token' => 'This guardian management link is invalid or expired.']);
            }
            $token->profile->update([
                'consent_verified_at' => now(),
                'guardian_action_status' => 'acknowledged',
                'guardian_action_requested_at' => now(),
            ]);
            $token->update(['used_at' => now()]);
        });
    }

    public function decline(string $plain): void
    {
        DB::transaction(function () use ($plain) {
            $token = GuardianConsentToken::query()->where('token_hash', hash('sha256', $plain))->lockForUpdate()->first();
            if (! $token || $token->used_at || $token->expires_at->isPast()) {
                throw ValidationException::withMessages(['token' => 'This guardian management link is invalid or expired.']);
            }

            $token->profile->update(['guardian_action_status' => 'suspended', 'guardian_action_requested_at' => now()]);
            ExternalIdentity::query()->where('user_id', $token->profile->user_id)->whereNull('tenant_id')->update(['status' => 'suspended_by_guardian']);
            $token->update(['used_at' => now()]);
        });
    }

    public function requestDeletion(string $plain): void
    {
        DB::transaction(function () use ($plain) {
            $token = GuardianConsentToken::query()->with('profile')->where('token_hash', hash('sha256', $plain))->lockForUpdate()->first();
            if (! $token || $token->used_at || $token->expires_at->isPast()) {
                throw ValidationException::withMessages(['token' => 'This guardian management link is invalid or expired.']);
            }
            $token->profile->update(['guardian_action_status' => 'deletion_requested', 'guardian_action_requested_at' => now()]);
            ExternalIdentity::query()->where('user_id', $token->profile->user_id)->whereNull('tenant_id')->update(['status' => 'deletion_requested']);
            $token->update(['used_at' => now()]);
        });
    }
}
