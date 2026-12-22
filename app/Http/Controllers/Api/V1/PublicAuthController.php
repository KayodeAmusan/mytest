<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ExternalIdentity;
use App\Models\HubAccessToken;
use App\Models\PublicLearnerProfile;
use App\Models\User;
use App\Notifications\LearnerWelcomeNotification;
use App\Services\GuardianConsentService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

class PublicAuthController extends Controller
{
    public function register(Request $request, GuardianConsentService $consents): JsonResponse
    {
        abort_unless((bool) config('assessment.public_registration_enabled', false), 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'email:rfc', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:10', 'confirmed'],
            'birth_date' => ['required', 'date', 'before:today'],
            'guardian_name' => ['nullable', 'string', 'max:160'],
            'guardian_email' => ['nullable', 'email:rfc', 'max:255', 'different:email'],
            'guardian_contact_acknowledged' => ['nullable', 'boolean'],
            'privacy_notice_acknowledged' => ['accepted'],
            'consent_version' => ['required', 'string', 'max:32'],
        ]);

        $minor = CarbonImmutable::parse($data['birth_date'])->age < 18;
        if ($minor) {
            $request->validate([
                'guardian_name' => ['required', 'string', 'max:160'],
                'guardian_email' => ['required', 'email:rfc', 'max:255', 'different:email'],
                'guardian_contact_acknowledged' => ['accepted'],
            ]);
        }

        [$identity, $profile] = DB::transaction(function () use ($data, $minor) {
            $user = User::query()->create(['name' => $data['name'], 'email' => strtolower($data['email']), 'password' => $data['password']]);
            $profile = PublicLearnerProfile::query()->create([
                'user_id' => $user->id,
                'birth_date' => $data['birth_date'],
                'guardian_name' => $minor ? $data['guardian_name'] : null,
                'guardian_email' => $minor ? strtolower($data['guardian_email']) : null,
                'consent_recorded_at' => null,
                'consent_version' => $data['consent_version'],
            ]);
            $identity = ExternalIdentity::query()->create([
                'user_id' => $user->id,
                'public_id' => (string) Str::uuid(),
                'opaque_id' => 'public:'.$user->id,
                'role' => 'student',
                'status' => 'active',
                'attributes' => ['audience' => 'public', 'minor' => $minor],
                'last_seen_at' => now(),
            ]);

            return [$identity, $profile];
        });

        if ($minor) {
            $consents->issue($profile);
        }
        Notification::route('mail', $identity->user->email)->notify(new LearnerWelcomeNotification);

        $plainToken = $this->issueToken($identity);

        return response()->json(['data' => [
            'access_token' => $plainToken,
            'token_type' => $plainToken ? 'Bearer' : null,
            'verification_required' => false,
            'guardian_notice_sent' => $minor,
            'identity' => ['id' => $identity->public_id, 'role' => 'student', 'status' => $identity->status],
        ]], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email:rfc'], 'password' => ['required', 'string']]);
        $user = User::query()->where('email', strtolower($data['email']))->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['error' => ['code' => 'INVALID_CREDENTIALS', 'message' => 'The supplied credentials are invalid.']], 422);
        }
        $identity = ExternalIdentity::query()->where('user_id', $user->id)->whereNull('tenant_id')->firstOrFail();
        if ($identity->status !== 'active') {
            return response()->json(['error' => ['code' => 'ACCOUNT_INACTIVE', 'message' => 'This learner account is not active.']], 403);
        }
        $identity->update(['last_seen_at' => now()]);

        return response()->json(['data' => ['access_token' => $this->issueToken($identity), 'token_type' => 'Bearer', 'identity' => ['id' => $identity->public_id, 'role' => $identity->role]]]);
    }

    public function verifyGuardianConsent(Request $request, GuardianConsentService $consents): JsonResponse
    {
        $data = $request->validate(['token' => ['required', 'string', 'max:255']]);
        $consents->verify($data['token']);

        return response()->json(['data' => ['verified' => true]]);
    }

    private function issueToken(ExternalIdentity $identity): string
    {
        $plain = Str::random(80);
        HubAccessToken::query()->create([
            'external_identity_id' => $identity->id,
            'token_hash' => hash('sha256', $plain),
            'expires_at' => now()->addMinutes((int) config('assessment.access_token_ttl_minutes')),
        ]);

        return $plain;
    }
}
