<?php

namespace Tests\Feature;

use App\Contracts\AssessmentProvider;
use App\Models\AttemptResponse;
use App\Models\Entitlement;
use App\Models\ExternalIdentity;
use App\Models\Plan;
use App\Models\PracticeSession;
use App\Models\PriceVersion;
use App\Services\LearningRecommendationService;
use App\Services\PracticeSessionService;
use Illuminate\Support\Str;

class LearningExperienceTest extends AssessmentHubTestCase
{
    public function test_web_setup_and_history_work_at_the_authenticated_boundary(): void
    {
        $tenant = $this->tenant();
        $learner = $this->identity($tenant, 'student', 'web-learner', ['brand' => ['school_name' => 'Demo School', 'primary_color' => '#10B981']]);
        $token = $this->bearer($learner);
        $this->withCookie('auracle_hub_session', $token)->get('/student/practice/new')
            ->assertOk()->assertSee('Choose a focused practice')->assertSee('Demo School');
        $this->withCookie('auracle_hub_session', $token)->get('/student/history')
            ->assertOk()->assertSee('See how your work is changing');
    }

    public function test_rich_provider_metadata_drives_a_syllabus_recommendation(): void
    {
        [$learner, $session] = $this->createSessionFixture();
        $provider = new class implements AssessmentProvider
        {
            public function createSession(PracticeSession $session): array
            {
                return [];
            }

            public function questions(PracticeSession $session): array
            {
                return [];
            }

            public function evaluationContext(PracticeSession $session): array
            {
                return [
                    'q1' => ['answer' => 'b', 'topic' => 'algebra', 'subtopic' => 'linear equations', 'difficulty' => 3, 'estimated_time_seconds' => 30, 'tags' => ['equations'], 'curriculum_alignment' => ['Solve linear equations'], 'classification_confidence' => .94, 'exam_year' => 2022, 'provenance' => ['contentSource' => 'official']],
                    'q2' => ['answer' => 'b', 'topic' => 'algebra', 'subtopic' => 'linear equations', 'difficulty' => 3, 'estimated_time_seconds' => 30, 'tags' => ['equations'], 'curriculum_alignment' => ['Solve linear equations'], 'classification_confidence' => .94, 'exam_year' => 2021, 'provenance' => ['contentSource' => 'official']],
                    'q3' => ['answer' => 'b', 'topic' => 'algebra', 'subtopic' => 'linear equations', 'difficulty' => 3, 'estimated_time_seconds' => 30, 'tags' => ['equations'], 'curriculum_alignment' => ['Solve linear equations'], 'classification_confidence' => .94, 'exam_year' => 2020, 'provenance' => ['contentSource' => 'official']],
                ];
            }
        };
        (new PracticeSessionService($provider))->submit($session, $learner, [
            ['question_id' => 'q1', 'selected_answer' => 'a', 'duration_seconds' => 60],
            ['question_id' => 'q2', 'selected_answer' => 'a', 'duration_seconds' => 55],
            ['question_id' => 'q3', 'selected_answer' => 'b', 'duration_seconds' => 45],
        ]);

        $attempt = AttemptResponse::query()->firstOrFail();
        $this->assertSame(['equations'], $attempt->tags);
        $this->assertSame(30, $attempt->estimated_time_seconds);
        $priority = app(LearningRecommendationService::class)->priorities($learner)[0];
        $this->assertSame('Algebra', $priority['name']);
        $this->assertStringContainsString('linear equations', $priority['advice']);
    }

    /** @return array{0:ExternalIdentity,1:PracticeSession} */
    private function createSessionFixture(): array
    {
        $tenant = $this->tenant();
        $learner = $this->identity($tenant, 'student', 'learning-learner');
        $plan = Plan::query()->create(['code' => 'learning', 'name' => 'Learning']);
        $price = PriceVersion::query()->create(['plan_id' => $plan->id, 'audience' => 'school', 'currency' => 'NGN', 'amount_minor' => 50000, 'effective_from' => now()]);
        $entitlement = Entitlement::query()->create(['public_id' => (string) Str::uuid(), 'tenant_id' => $tenant->id, 'learner_identity_id' => $learner->id, 'price_version_id' => $price->id, 'starts_at' => now(), 'ends_at' => now()->addMonth()]);
        $session = PracticeSession::query()->create(['public_id' => (string) Str::uuid(), 'learner_identity_id' => $learner->id, 'entitlement_id' => $entitlement->id, 'exam_type' => 'jamb', 'subject' => 'mathematics', 'preset' => 'micro_test_10', 'provider_session_id' => 'rich-session', 'status' => 'active', 'expires_at' => now()->addHour(), 'started_at' => now()->subMinutes(10)]);

        return [$learner, $session];
    }
}
