<?php

namespace App\Services;

use App\Contracts\AssessmentProvider;
use App\Models\AttemptResponse;
use App\Models\Entitlement;
use App\Models\ExternalIdentity;
use App\Models\PracticeSession;
use App\Models\TopicMasterySnapshot;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PracticeSessionService
{
    public function __construct(private readonly AssessmentProvider $provider) {}

    public function start(ExternalIdentity $learner, array $input, ?string $idempotencyKey): PracticeSession
    {
        $requestKey = $idempotencyKey ? hash('sha256', $learner->id.'|'.$idempotencyKey) : null;
        if ($requestKey && $existing = PracticeSession::query()->where('request_key', $requestKey)->first()) {
            return $existing;
        }

        $expectedCredits = $input['preset'] === 'jamb_utme_180' ? 20 : 5;
        [$entitlement, $session] = DB::transaction(function () use ($learner, $input, $requestKey, $expectedCredits) {
            $entitlement = Entitlement::query()
                ->where('learner_identity_id', $learner->id)
                ->where('status', 'active')
                ->where('starts_at', '<=', now())
                ->where('ends_at', '>', now())
                ->latest('ends_at')
                ->lockForUpdate()
                ->first();
            if (! $entitlement || ! $entitlement->isUsable()) {
                throw ValidationException::withMessages(['entitlement' => 'An active past-questions entitlement is required.']);
            }

            $allowedBodies = (array) data_get($entitlement->approval_snapshot, 'exam_bodies', []);
            if (! in_array($input['exam_type'], $allowedBodies, true)) {
                throw ValidationException::withMessages(['exam_type' => 'This exam body is not included in the entitlement.']);
            }
            if ($entitlement->provider_credits_used + $expectedCredits > $entitlement->provider_credit_limit) {
                throw ValidationException::withMessages(['entitlement' => 'The monthly practice allowance has been exhausted.']);
            }

            $entitlement->increment('provider_credits_used', $expectedCredits);
            $session = PracticeSession::query()->create([
                'public_id' => (string) Str::uuid(),
                'learner_identity_id' => $learner->id,
                'entitlement_id' => $entitlement->id,
                'request_key' => $requestKey,
                'exam_type' => $input['exam_type'],
                'subject' => strtolower(trim($input['subject'])),
                'preset' => $input['preset'],
            ]);

            return [$entitlement->refresh(), $session];
        });

        try {
            $providerSession = $this->provider->createSession($session->load('learner'));
            DB::transaction(function () use ($session, $entitlement, $providerSession, $expectedCredits) {
                $session->update([
                    'provider_session_id' => $providerSession['session_id'],
                    'question_count' => $providerSession['total_questions'],
                    'expires_at' => $providerSession['expires_at'],
                    'provider_sections' => $providerSession['sections'] ?? null,
                    'difficulty_breakdown' => $providerSession['difficulty_breakdown'] ?? null,
                    'topics_covered' => $providerSession['topics_covered'] ?? null,
                    'status' => 'active',
                    'started_at' => now(),
                ]);
                $additionalCredits = max(0, (int) $providerSession['credits_used'] - $expectedCredits);
                if ($additionalCredits > 0) {
                    Entitlement::query()->whereKey($entitlement->id)->increment('provider_credits_used', $additionalCredits);
                }
            });
        } catch (\Throwable $exception) {
            DB::transaction(function () use ($session, $entitlement, $expectedCredits) {
                $session->update(['status' => 'provider_failed']);
                $locked = Entitlement::query()->lockForUpdate()->find($entitlement->id);
                if ($locked) {
                    $locked->update(['provider_credits_used' => max(0, $locked->provider_credits_used - $expectedCredits)]);
                }
            });
            throw $exception;
        }

        return $session->refresh();
    }

    public function questions(PracticeSession $session, ExternalIdentity $actor): array
    {
        $this->assertOwner($session, $actor);
        if ($session->status !== 'active' || ($session->expires_at && $session->expires_at->isPast())) {
            throw ValidationException::withMessages(['session' => 'This practice session is no longer active.']);
        }

        return $this->provider->questions($session->load('learner'));
    }

    public function submit(PracticeSession $session, ExternalIdentity $actor, array $responses): PracticeSession
    {
        $this->assertOwner($session, $actor);
        if ($session->status === 'completed') {
            return $session;
        }
        if ($session->status !== 'active') {
            throw ValidationException::withMessages(['session' => 'This practice session cannot be submitted.']);
        }

        $context = $this->provider->evaluationContext($session->load('learner'));
        $summary = [];
        $correct = 0;

        DB::transaction(function () use ($session, $responses, $context, &$summary, &$correct) {
            $locked = PracticeSession::query()->lockForUpdate()->findOrFail($session->id);
            if ($locked->status === 'completed') {
                return;
            }
            foreach ($responses as $response) {
                $questionId = (string) $response['question_id'];
                if (! isset($context[$questionId])) {
                    throw ValidationException::withMessages(['responses' => "Question {$questionId} is not part of this session."]);
                }
                $meta = $context[$questionId];
                $isCorrect = $meta['answer'] !== null && strtolower(trim((string) $response['selected_answer'])) === strtolower(trim((string) $meta['answer']));
                $correct += $isCorrect ? 1 : 0;
                $topic = $meta['topic'] ?: 'Unclassified';
                $summary[$topic] ??= ['attempted' => 0, 'correct' => 0];
                $summary[$topic]['attempted']++;
                $summary[$topic]['correct'] += $isCorrect ? 1 : 0;

                AttemptResponse::query()->updateOrCreate(
                    ['practice_session_id' => $locked->id, 'provider_question_id' => $questionId],
                    [
                        'selected_answer' => (string) $response['selected_answer'],
                        'is_correct' => $isCorrect,
                        'topic' => $meta['topic'],
                        'subtopic' => $meta['subtopic'],
                        'difficulty' => $meta['difficulty'],
                        'duration_seconds' => $response['duration_seconds'] ?? null,
                        'estimated_time_seconds' => $meta['estimated_time_seconds'] ?? null,
                        'tags' => $meta['tags'] ?? null,
                        'curriculum_alignment' => $meta['curriculum_alignment'] ?? null,
                        'classification_confidence' => $meta['classification_confidence'] ?? null,
                        'exam_year' => $meta['exam_year'] ?? null,
                        'provenance' => $meta['provenance'] ?? null,
                    ]
                );
            }

            foreach ($summary as $topic => &$values) {
                $values['accuracy_percent'] = round(($values['correct'] / max(1, $values['attempted'])) * 100, 2);
                $cumulative = AttemptResponse::query()
                    ->join('practice_sessions', 'practice_sessions.id', '=', 'attempt_responses.practice_session_id')
                    ->where('practice_sessions.learner_identity_id', $locked->learner_identity_id)
                    ->where('practice_sessions.exam_type', $locked->exam_type)
                    ->where('practice_sessions.subject', $locked->subject)
                    ->where('attempt_responses.topic', $topic)
                    ->selectRaw('COUNT(*) as attempted, SUM(CASE WHEN is_correct = 1 THEN 1 ELSE 0 END) as correct')
                    ->first();
                $cumulativeAttempted = (int) ($cumulative->attempted ?? 0);
                $cumulativeCorrect = (int) ($cumulative->correct ?? 0);
                $cumulativeAccuracy = round(($cumulativeCorrect / max(1, $cumulativeAttempted)) * 100, 2);
                TopicMasterySnapshot::query()->updateOrCreate(
                    ['learner_identity_id' => $locked->learner_identity_id, 'exam_type' => $locked->exam_type, 'subject' => $locked->subject, 'topic' => $topic],
                    ['attempted' => $cumulativeAttempted, 'correct' => $cumulativeCorrect, 'accuracy_percent' => $cumulativeAccuracy, 'calculated_at' => now()]
                );
            }

            $total = count($responses);
            $locked->update([
                'status' => 'completed',
                'correct_count' => $correct,
                'score_percent' => round(($correct / max(1, $total)) * 100, 2),
                'completed_at' => now(),
                'topic_summary' => $summary,
            ]);
        });

        return $session->refresh();
    }

    private function assertOwner(PracticeSession $session, ExternalIdentity $actor): void
    {
        if ($actor->role !== 'student' || $session->learner_identity_id !== $actor->id) {
            throw new AuthorizationException('You cannot access this practice session.');
        }
    }
}
