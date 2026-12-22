<?php

namespace Tests\Feature;

use App\Models\Entitlement;
use App\Models\ExternalIdentity;
use App\Models\PaymentProviderSetting;
use App\Models\Plan;
use App\Models\PriceVersion;
use App\Models\PublicLearnerProfile;
use App\Notifications\GuardianConsentVerificationNotification;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;

class PublicCommercialFlowTest extends AssessmentHubTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['assessment.public_registration_enabled' => true]);
    }

    public function test_public_registration_can_be_disabled_by_the_operator(): void
    {
        config(['assessment.public_registration_enabled' => false]);

        $this->postJson('/api/v1/public/register', [])->assertNotFound();
    }

    public function test_minor_receives_immediate_access_while_guardian_gets_hashed_management_link(): void
    {
        Notification::fake();
        $response = $this->postJson('/api/v1/public/register', [
            'name' => 'Learner One', 'email' => 'learner@example.test', 'password' => 'StrongPassword1!',
            'password_confirmation' => 'StrongPassword1!', 'birth_date' => now()->subYears(15)->toDateString(),
            'guardian_name' => 'Guardian', 'guardian_email' => 'guardian@example.test', 'guardian_contact_acknowledged' => true,
            'consent_version' => '2026-12', 'privacy_notice_acknowledged' => true,
        ])->assertCreated()->assertJsonPath('data.verification_required', false)
            ->assertJsonPath('data.guardian_notice_sent', true);

        $identity = ExternalIdentity::query()->where('opaque_id', 'public:1')->firstOrFail();
        $this->assertSame('active', $identity->status);
        $this->assertDatabaseCount('guardian_consent_tokens', 1);
        $this->postJson('/api/v1/public/login', ['email' => 'learner@example.test', 'password' => 'StrongPassword1!'])->assertOk();

        $plain = null;
        Notification::assertSentOnDemand(GuardianConsentVerificationNotification::class, function ($notification) use (&$plain) {
            $plain = $notification->plainToken;

            return true;
        });
        $this->assertNotNull($plain);
        $this->assertDatabaseHas('guardian_consent_tokens', ['token_hash' => hash('sha256', $plain)]);

        $this->get('/guardian-consent/'.urlencode($plain))->assertOk();
        $this->assertSame('active', $identity->refresh()->status);
        $this->post('/guardian-consent/'.urlencode($plain), [
            'decision' => 'acknowledge',
            'understood' => '1',
        ])->assertOk();
        $this->assertSame('active', $identity->refresh()->status);
        $this->assertDatabaseHas('public_learner_profiles', ['guardian_action_status' => 'acknowledged']);
    }

    public function test_guardian_can_suspend_access_or_request_deletion(): void
    {
        foreach ([
            'suspend' => ['identity' => 'suspended_by_guardian', 'profile' => 'suspended'],
            'delete' => ['identity' => 'deletion_requested', 'profile' => 'deletion_requested'],
        ] as $decision => $expected) {
            Notification::fake();
            $email = $decision.'-learner@example.test';
            $this->postJson('/api/v1/public/register', [
                'name' => ucfirst($decision).' Learner', 'email' => $email, 'password' => 'StrongPassword1!',
                'password_confirmation' => 'StrongPassword1!', 'birth_date' => now()->subYears(15)->toDateString(),
                'guardian_name' => 'Guardian', 'guardian_email' => $decision.'-guardian@example.test',
                'guardian_contact_acknowledged' => true, 'consent_version' => '2026-12',
                'privacy_notice_acknowledged' => true,
            ])->assertCreated();

            $plain = null;
            Notification::assertSentOnDemand(GuardianConsentVerificationNotification::class, function ($notification) use (&$plain) {
                $plain = $notification->plainToken;

                return true;
            });
            $this->post('/guardian-consent/'.urlencode($plain), ['decision' => $decision])->assertOk();

            $identity = ExternalIdentity::query()->whereHas('user', fn ($query) => $query->where('email', $email))->firstOrFail();
            $this->assertSame($expected['identity'], $identity->status);
            $profile = PublicLearnerProfile::query()->where('user_id', $identity->user_id)->firstOrFail();
            $this->assertSame($expected['profile'], $profile->guardian_action_status);
            $this->postJson('/api/v1/public/login', ['email' => $email, 'password' => 'StrongPassword1!'])->assertForbidden();
        }
    }

    public function test_flutterwave_checkout_is_idempotent_and_verified_webhook_activates_one_entitlement(): void
    {
        PaymentProviderSetting::query()->create([
            'provider' => 'flutterwave', 'mode' => 'test', 'public_key' => 'flutterwave-public-test',
            'secret_key' => 'flutterwave-secret-test', 'webhook_secret' => 'flutterwave-webhook-test',
        ]);
        Http::fake([
            'https://api.flutterwave.com/v3/payments' => Http::response([
                'status' => 'success', 'data' => ['link' => 'https://checkout.test/1'],
            ]),
        ]);

        $this->postJson('/api/v1/public/register', [
            'name' => 'Adult Learner', 'email' => 'adult@example.test', 'password' => 'StrongPassword1!',
            'password_confirmation' => 'StrongPassword1!', 'birth_date' => now()->subYears(20)->toDateString(),
            'consent_version' => '2026-12', 'privacy_notice_acknowledged' => true,
        ])->assertCreated();
        $identity = ExternalIdentity::query()->where('opaque_id', 'public:1')->firstOrFail();
        $plan = Plan::query()->create(['code' => 'public-basic', 'name' => 'Public Basic', 'monthly_credit_limit' => 100]);
        PriceVersion::query()->create(['plan_id' => $plan->id, 'audience' => 'public', 'currency' => 'NGN', 'amount_minor' => 100000, 'effective_from' => now()->subMinute()]);

        $token = $this->bearer($identity);
        $headers = ['Authorization' => 'Bearer '.$token, 'Idempotency-Key' => 'checkout-one'];
        $first = $this->postJson('/api/v1/public/subscriptions/initialize', [], $headers)->assertCreated();
        $this->postJson('/api/v1/public/subscriptions/initialize', [], $headers)->assertCreated()
            ->assertJsonPath('data.reference', $first->json('data.reference'));
        $this->assertDatabaseCount('public_payment_intents', 1);
        Http::assertSentCount(1);

        $reference = $first->json('data.reference');
        Http::fake([
            'https://api.flutterwave.com/v3/transactions/9876/verify' => Http::response([
                'status' => 'success', 'data' => [
                    'id' => 9876, 'tx_ref' => $reference, 'amount' => 1000, 'currency' => 'NGN', 'status' => 'successful',
                ],
            ]),
        ]);
        $payload = json_encode(['event' => 'charge.completed', 'data' => [
            'id' => 9876, 'tx_ref' => $reference,
        ]], JSON_THROW_ON_ERROR);
        $this->call('POST', '/api/v1/webhooks/flutterwave', [], [], [], [
            'HTTP_VERIF_HASH' => 'flutterwave-webhook-test', 'CONTENT_TYPE' => 'application/json',
        ], $payload)->assertOk();
        $this->call('POST', '/api/v1/webhooks/flutterwave', [], [], [], [
            'HTTP_VERIF_HASH' => 'flutterwave-webhook-test', 'CONTENT_TYPE' => 'application/json',
        ], $payload)->assertOk();

        $this->assertDatabaseHas('public_payment_intents', ['status' => 'paid']);
        $this->assertDatabaseHas('public_payments', [
            'provider' => 'flutterwave',
            'provider_transaction_id' => '9876',
            'amount_minor' => 100000,
            'currency' => 'NGN',
            'status' => 'paid',
        ]);
        $this->assertSame(1, Entitlement::query()->where('learner_identity_id', $identity->id)->count());
        $this->assertDatabaseCount('public_payments', 1);
        $this->assertDatabaseCount('webhook_events', 1);
    }
}
