<?php

namespace Tests\Feature;

use App\Contracts\AssessmentProvider;
use App\Models\Entitlement;
use App\Models\Plan;
use App\Models\PracticeSession;
use App\Models\PriceVersion;
use App\Models\TopicMasterySnapshot;
use App\Services\PracticeSessionService;
use Illuminate\Support\Str;

class TopicMasteryTest extends AssessmentHubTestCase
{
    public function test_topic_mastery_is_cumulative_across_sessions(): void
    {
        $tenant = $this->tenant();
        $learner = $this->identity($tenant, 'student', 'learner-1');
        $plan = Plan::query()->create(['code' => 'school-basic', 'name' => 'School Basic']);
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
        $sessions = collect(['q1', 'q2'])->map(fn (string $questionId) => PracticeSession::query()->create([
            'public_id' => (string) Str::uuid(),
            'learner_identity_id' => $learner->id,
            'entitlement_id' => $entitlement->id,
            'exam_type' => 'jamb',
            'subject' => 'mathematics',
            'preset' => 'micro_test_10',
            'provider_session_id' => 'provider-'.$questionId,
            'status' => 'active',
            'expires_at' => now()->addHour(),
        ]));

        $provider = new class implements AssessmentProvider
        {
            public function createSession(PracticeSession $session): array
            {
                throw new \LogicException('Not used by this test.');
            }

            public function questions(PracticeSession $session): array
            {
                return [];
            }

            public function evaluationContext(PracticeSession $session): array
            {
                $questionId = str_ends_with((string) $session->provider_session_id, 'q1') ? 'q1' : 'q2';

                return [$questionId => [
                    'answer' => 'a',
                    'topic' => 'Algebra',
                    'subtopic' => 'Equations',
                    'difficulty' => 2,
                ]];
            }
        };
        $service = new PracticeSessionService($provider);

        $service->submit($sessions[0], $learner, [['question_id' => 'q1', 'selected_answer' => 'a']]);
        $service->submit($sessions[1], $learner, [['question_id' => 'q2', 'selected_answer' => 'b']]);

        $mastery = TopicMasterySnapshot::query()->sole();
        $this->assertSame(2, $mastery->attempted);
        $this->assertSame(1, $mastery->correct);
        $this->assertSame('50.00', $mastery->accuracy_percent);
    }
}
