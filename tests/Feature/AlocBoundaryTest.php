<?php

namespace Tests\Feature;

use App\Contracts\AssessmentProvider;
use App\Models\Entitlement;
use App\Models\Plan;
use App\Models\PracticeSession;
use App\Models\PriceVersion;
use App\Services\PracticeSessionService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class AlocBoundaryTest extends AssessmentHubTestCase
{
    public function test_provider_failure_releases_reserved_credits(): void
    {
        $tenant = $this->tenant();
        $learner = $this->identity($tenant, 'student', 'reserved-credit-learner');
        $plan = Plan::query()->create(['code' => 'reserved-credit-plan', 'name' => 'Reserved Credit Plan']);
        $price = PriceVersion::query()->create([
            'plan_id' => $plan->id, 'audience' => 'school', 'currency' => 'NGN',
            'amount_minor' => 50000, 'effective_from' => now(),
        ]);
        $entitlement = Entitlement::query()->create([
            'public_id' => (string) Str::uuid(), 'tenant_id' => $tenant->id,
            'learner_identity_id' => $learner->id, 'price_version_id' => $price->id,
            'starts_at' => now(), 'ends_at' => now()->addMonth(),
            'provider_credit_limit' => 100, 'provider_credits_used' => 0,
            'approval_snapshot' => ['exam_bodies' => ['jamb']],
        ]);
        $provider = new class implements AssessmentProvider
        {
            public function createSession(PracticeSession $session): array
            {
                throw new RuntimeException('Provider unavailable.');
            }

            public function questions(PracticeSession $session): array
            {
                return [];
            }

            public function evaluationContext(PracticeSession $session): array
            {
                return [];
            }
        };

        try {
            (new PracticeSessionService($provider))->start($learner, [
                'exam_type' => 'jamb', 'subject' => 'mathematics', 'preset' => 'micro_test_10',
            ], 'reservation-test');
            $this->fail('Expected the provider exception.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Provider unavailable.', $exception->getMessage());
        }

        $this->assertSame(0, $entitlement->refresh()->provider_credits_used);
        $this->assertDatabaseHas('practice_sessions', ['learner_identity_id' => $learner->id, 'status' => 'provider_failed']);
    }

    public function test_provider_answer_keys_are_never_returned_to_the_browser_boundary(): void
    {
        config(['assessment.aloc.api_key' => 'test-key', 'assessment.aloc.enabled' => true]);
        Http::fake([
            'https://dev.aloc.com.ng/api/v1/assessments/sessions/provider-1/questions' => Http::response([
                'data' => [[
                    'id' => 'q1', 'text' => '2 + 2?', 'options' => ['a' => '3', 'b' => '4'], 'correctAnswer' => 'b',
                    'metadata' => ['topic' => 'Arithmetic', 'subtopic' => 'Addition', 'difficultyScore' => 1],
                ]],
            ], 200, ['X-Credits-Used' => '0']),
        ]);

        $tenant = $this->tenant();
        $learner = $this->identity($tenant, 'student', 's1');
        $plan = Plan::query()->create(['code' => 'p', 'name' => 'P']);
        $price = PriceVersion::query()->create(['plan_id' => $plan->id, 'audience' => 'school', 'currency' => 'NGN', 'amount_minor' => 50000, 'effective_from' => now()]);
        $entitlement = Entitlement::query()->create([
            'public_id' => (string) Str::uuid(), 'tenant_id' => $tenant->id, 'learner_identity_id' => $learner->id,
            'price_version_id' => $price->id, 'starts_at' => now(), 'ends_at' => now()->addMonth(),
        ]);
        $session = PracticeSession::query()->create([
            'public_id' => (string) Str::uuid(), 'learner_identity_id' => $learner->id, 'entitlement_id' => $entitlement->id,
            'exam_type' => 'jamb', 'subject' => 'mathematics', 'preset' => 'micro_test_10', 'provider_session_id' => 'provider-1',
            'status' => 'active', 'expires_at' => now()->addHour(),
        ]);

        $provider = app(AssessmentProvider::class);
        $questions = $provider->questions($session->load('learner'));
        $this->assertArrayNotHasKey('correctAnswer', $questions[0]);
        $this->assertArrayNotHasKey('answer', $questions[0]);
        $this->assertSame('b', $provider->evaluationContext($session)['q1']['answer']);
    }

    public function test_provider_kill_switch_prevents_outbound_calls(): void
    {
        config(['assessment.aloc.api_key' => 'test-key', 'assessment.aloc.enabled' => false]);
        Http::fake();

        $provider = app(AssessmentProvider::class);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('disabled');

        try {
            $provider->questions($this->practiceSession());
        } finally {
            Http::assertNothingSent();
        }
    }

    public function test_server_failure_opens_circuit_and_blocks_the_next_call(): void
    {
        config([
            'assessment.aloc.api_key' => 'test-key',
            'assessment.aloc.enabled' => true,
            'assessment.aloc.max_attempts' => 1,
            'assessment.aloc.circuit_failure_threshold' => 1,
        ]);
        Cache::flush();
        Http::fake(['*' => Http::response(['message' => 'unavailable'], 503)]);

        $provider = app(AssessmentProvider::class);
        $session = $this->practiceSession();

        try {
            $provider->questions($session);
            $this->fail('Expected the provider failure to be surfaced.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('(503)', $exception->getMessage());
        }

        $this->assertNotNull(Cache::get('assessment:aloc:circuit-open-until'));

        try {
            $provider->questions($session);
            $this->fail('Expected the open circuit to block the call.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('circuit breaker is open', $exception->getMessage());
        }

        Http::assertSentCount(1);
    }

    public function test_provider_authentication_failure_is_not_retried_or_counted_for_the_circuit(): void
    {
        config([
            'assessment.aloc.api_key' => 'invalid-test-key',
            'assessment.aloc.enabled' => true,
            'assessment.aloc.max_attempts' => 3,
            'assessment.aloc.circuit_failure_threshold' => 1,
        ]);
        Cache::flush();
        Http::fake(['*' => Http::response(['message' => 'unauthorized'], 401)]);

        try {
            app(AssessmentProvider::class)->questions($this->practiceSession());
            $this->fail('Expected the authentication failure to be surfaced.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('(401)', $exception->getMessage());
        }

        Http::assertSentCount(1);
        $this->assertNull(Cache::get('assessment:aloc:circuit-open-until'));
    }

    private function practiceSession(): PracticeSession
    {
        $tenant = $this->tenant();
        $learner = $this->identity($tenant, 'student', 's1');
        $plan = Plan::query()->create(['code' => (string) Str::uuid(), 'name' => 'P']);
        $price = PriceVersion::query()->create([
            'plan_id' => $plan->id,
            'audience' => 'school',
            'currency' => 'NGN',
            'amount_minor' => 50000,
            'effective_from' => now(),
        ]);
        $entitlement = Entitlement::query()->create([
            'public_id' => (string) Str::uuid(),
            'tenant_id' => $tenant->id,
            'learner_identity_id' => $learner->id,
            'price_version_id' => $price->id,
            'starts_at' => now(),
            'ends_at' => now()->addMonth(),
        ]);

        return PracticeSession::query()->create([
            'public_id' => (string) Str::uuid(),
            'learner_identity_id' => $learner->id,
            'entitlement_id' => $entitlement->id,
            'exam_type' => 'jamb',
            'subject' => 'mathematics',
            'preset' => 'micro_test_10',
            'provider_session_id' => 'provider-1',
            'status' => 'active',
            'expires_at' => now()->addHour(),
        ])->load('learner');
    }
}
