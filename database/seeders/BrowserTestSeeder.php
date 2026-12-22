<?php

namespace Database\Seeders;

use App\Models\AttemptResponse;
use App\Models\Entitlement;
use App\Models\ExternalIdentity;
use App\Models\Plan;
use App\Models\PracticeSession;
use App\Models\PriceVersion;
use App\Models\Tenant;
use App\Models\TenantClient;
use App\Models\TopicMasterySnapshot;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class BrowserTestSeeder extends Seeder
{
    public const ACTIVE_SESSION = '11111111-1111-4111-8111-111111111111';

    public const CLIENT_ID = 'playwright-school';

    public const CLIENT_SECRET = 'playwright-signing-secret-1234567890';

    public function run(): void
    {
        $operator = User::query()->create([
            'name' => 'Playwright Operator', 'email' => 'operator@mytest.test', 'password' => Hash::make('PlaywrightPass1!'),
        ]);
        ExternalIdentity::query()->create([
            'user_id' => $operator->id, 'public_id' => (string) Str::uuid(), 'opaque_id' => 'operator:playwright',
            'role' => 'auracle_admin', 'status' => 'active', 'attributes' => ['first_party' => true],
        ]);

        $tenant = Tenant::query()->create([
            'uuid' => (string) Str::uuid(), 'code' => 'playwright-school', 'name' => 'Best Solution School',
            'status' => 'active', 'past_questions_enabled' => true, 'monthly_seat_cap' => 100,
        ]);
        TenantClient::query()->create([
            'tenant_id' => $tenant->id, 'key_id' => self::CLIENT_ID, 'signing_secret' => self::CLIENT_SECRET,
        ]);
        $learner = ExternalIdentity::query()->create([
            'tenant_id' => $tenant->id, 'public_id' => (string) Str::uuid(), 'opaque_id' => 'playwright-student',
            'role' => 'student', 'status' => 'active',
            'attributes' => ['class' => 'JSS3', 'brand' => ['school_name' => 'Best Solution School', 'primary_color' => '#10B981', 'secondary_color' => '#2563EB']],
        ]);
        $plan = Plan::query()->create(['code' => 'playwright-plan', 'name' => 'Playwright plan', 'monthly_credit_limit' => 100]);
        $price = PriceVersion::query()->create([
            'plan_id' => $plan->id, 'audience' => 'school', 'currency' => 'NGN', 'amount_minor' => 50000,
            'effective_from' => now()->subDay(), 'active' => true,
        ]);
        $entitlement = Entitlement::query()->create([
            'public_id' => (string) Str::uuid(), 'tenant_id' => $tenant->id, 'learner_identity_id' => $learner->id,
            'price_version_id' => $price->id, 'status' => 'active', 'starts_at' => now()->subDay(),
            'ends_at' => now()->addMonth(), 'provider_credit_limit' => 100, 'provider_credits_used' => 5,
            'approval_snapshot' => ['exam_bodies' => ['jamb', 'waec', 'neco']],
        ]);

        $historical = PracticeSession::query()->create([
            'public_id' => (string) Str::uuid(), 'learner_identity_id' => $learner->id, 'entitlement_id' => $entitlement->id,
            'exam_type' => 'jamb', 'subject' => 'mathematics', 'preset' => 'micro_test_10',
            'provider_session_id' => 'playwright-history', 'status' => 'completed', 'question_count' => 3,
            'correct_count' => 1, 'score_percent' => 33.33, 'started_at' => now()->subDays(2)->subMinutes(10),
            'completed_at' => now()->subDays(2), 'topic_summary' => ['algebra' => ['attempted' => 3, 'correct' => 1, 'accuracy_percent' => 33.33]],
        ]);
        AttemptResponse::query()->create([
            'practice_session_id' => $historical->id, 'provider_question_id' => 'history-q1', 'selected_answer' => 'a',
            'is_correct' => false, 'topic' => 'algebra', 'subtopic' => 'linear equations', 'difficulty' => 3,
            'duration_seconds' => 60, 'estimated_time_seconds' => 30, 'tags' => ['equations'],
            'curriculum_alignment' => ['Solve linear equations'], 'classification_confidence' => .95, 'exam_year' => 2022,
        ]);
        foreach (['history-q2', 'history-q3'] as $questionId) {
            AttemptResponse::query()->create([
                'practice_session_id' => $historical->id, 'provider_question_id' => $questionId, 'selected_answer' => 'a',
                'is_correct' => false, 'topic' => 'algebra', 'subtopic' => 'linear equations', 'difficulty' => 3,
                'duration_seconds' => 55, 'estimated_time_seconds' => 30, 'tags' => ['equations'],
                'curriculum_alignment' => ['Solve linear equations'], 'classification_confidence' => .95, 'exam_year' => 2021,
            ]);
        }
        TopicMasterySnapshot::query()->create([
            'learner_identity_id' => $learner->id, 'exam_type' => 'jamb', 'subject' => 'mathematics',
            'topic' => 'algebra', 'attempted' => 3, 'correct' => 1, 'accuracy_percent' => 33.33, 'calculated_at' => now()->subDays(2),
        ]);

        $session = PracticeSession::query()->create([
            'public_id' => self::ACTIVE_SESSION, 'learner_identity_id' => $learner->id, 'entitlement_id' => $entitlement->id,
            'exam_type' => 'jamb', 'subject' => 'mathematics', 'preset' => 'micro_test_10',
            'provider_session_id' => 'playwright-active', 'status' => 'active', 'question_count' => 3,
            'started_at' => now(), 'expires_at' => now()->addHours(2),
        ]);
        $questions = [
            ['id' => 'q1', 'text' => 'What is 2 + 2?', 'options' => ['a' => '3', 'b' => '4', 'c' => '5', 'd' => '6'], 'year' => 2020],
            ['id' => 'q2', 'section' => 'Read this short passage carefully before answering.', 'text' => 'Which answer best describes the passage?', 'options' => ['a' => 'Clear', 'b' => 'Long', 'c' => 'Unknown', 'd' => 'None'], 'year' => 2021],
            ['id' => 'q3', 'text' => 'Solve x + 3 = 8.', 'options' => ['a' => '2', 'b' => '3', 'c' => '5', 'd' => '11'], 'year' => 2022],
        ];
        $evaluation = [
            'q1' => ['answer' => 'b', 'topic' => 'arithmetic', 'subtopic' => 'addition', 'difficulty' => 1, 'estimated_time_seconds' => 20, 'tags' => ['number'], 'curriculum_alignment' => ['Basic operations'], 'classification_confidence' => .98, 'exam_year' => 2020, 'provenance' => ['contentSource' => 'fixture']],
            'q2' => ['answer' => 'a', 'topic' => 'comprehension', 'subtopic' => 'main idea', 'difficulty' => 2, 'estimated_time_seconds' => 30, 'tags' => ['reading'], 'curriculum_alignment' => ['Identify main ideas'], 'classification_confidence' => .96, 'exam_year' => 2021, 'provenance' => ['contentSource' => 'fixture']],
            'q3' => ['answer' => 'c', 'topic' => 'algebra', 'subtopic' => 'linear equations', 'difficulty' => 3, 'estimated_time_seconds' => 30, 'tags' => ['equations'], 'curriculum_alignment' => ['Solve linear equations'], 'classification_confidence' => .97, 'exam_year' => 2022, 'provenance' => ['contentSource' => 'fixture']],
        ];
        Cache::put('assessment:questions:'.$session->public_id, $questions, now()->addHours(3));
        Cache::put('assessment:evaluation:'.$session->public_id, Crypt::encryptString(json_encode($evaluation, JSON_THROW_ON_ERROR)), now()->addHours(3));
    }
}
