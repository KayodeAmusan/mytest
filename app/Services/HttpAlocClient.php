<?php

namespace App\Services;

use App\Contracts\AssessmentProvider;
use App\Models\AssessmentProviderSetting;
use App\Models\PracticeSession;
use App\Models\ProviderApiCall;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class HttpAlocClient implements AssessmentProvider
{
    public function createSession(PracticeSession $session): array
    {
        $response = $this->request('POST', '/assessments/sessions', [
            'subject' => $session->subject,
            'examType' => $session->exam_type,
            'preset' => $session->preset,
            'seed' => hash_hmac('sha256', $session->public_id, (string) config('app.key')),
        ], $session);

        $data = (array) $response->json('data', []);
        $sessionId = $data['sessionId'] ?? $data['session_id'] ?? null;
        if (! is_string($sessionId) || $sessionId === '') {
            throw new RuntimeException('ALOC did not return a session identifier.');
        }

        return [
            'session_id' => $sessionId,
            'total_questions' => (int) ($data['totalQuestions'] ?? 0),
            'expires_at' => (string) ($data['expiresAt'] ?? now()->addHours(2)->toIso8601String()),
            'sections' => is_array($data['sections'] ?? null) ? $data['sections'] : null,
            'difficulty_breakdown' => is_array($data['difficultyBreakdown'] ?? null) ? $data['difficultyBreakdown'] : null,
            'topics_covered' => is_array($data['topicsCovered'] ?? null) ? $data['topicsCovered'] : null,
            'credits_used' => $this->creditsUsed($response),
        ];
    }

    public function questions(PracticeSession $session): array
    {
        $cached = Cache::get($this->publicQuestionsKey($session));
        if (is_array($cached)) {
            return $cached;
        }

        $response = $this->request('GET', '/assessments/sessions/'.$session->provider_session_id.'/questions', [], $session);
        $questions = $response->json('data', []);
        if (! is_array($questions)) {
            throw new RuntimeException('ALOC returned an invalid question payload.');
        }

        $evaluation = [];
        $public = [];
        foreach ($questions as $question) {
            if (! is_array($question) || ! isset($question['id']) || ! preg_match('/^[A-Za-z0-9._:-]{1,128}$/', (string) $question['id'])) {
                continue;
            }
            $metadata = is_array($question['metadata'] ?? null) ? $question['metadata'] : [];
            $evaluation[(string) $question['id']] = [
                'answer' => isset($question['correctAnswer']) ? (string) $question['correctAnswer'] : (isset($question['correct_answer']) ? (string) $question['correct_answer'] : null),
                'topic' => isset($metadata['topic']) ? (string) $metadata['topic'] : null,
                'subtopic' => isset($metadata['subtopic']) ? (string) $metadata['subtopic'] : null,
                'difficulty' => isset($metadata['difficultyScore']) ? (int) $metadata['difficultyScore'] : null,
                'estimated_time_seconds' => isset($metadata['estimatedTime']) ? (int) $metadata['estimatedTime'] : null,
                'tags' => is_array($metadata['tags'] ?? null) ? array_values(array_map('strval', $metadata['tags'])) : null,
                'curriculum_alignment' => is_array($metadata['curriculumAlignment'] ?? null) ? $metadata['curriculumAlignment'] : null,
                'classification_confidence' => is_numeric($metadata['classificationConfidence'] ?? null) ? (float) $metadata['classificationConfidence'] : null,
                'exam_year' => is_numeric($question['year'] ?? null) ? (int) $question['year'] : null,
                'provenance' => is_array($question['provenance'] ?? null) ? $question['provenance'] : null,
            ];
            unset($question['correctAnswer'], $question['correct_answer'], $question['answer'], $question['explanation'], $question['simplifiedExplanation'], $question['commonMistakes']);
            $public[] = $question;
        }

        Cache::put($this->evaluationKey($session), Crypt::encryptString(json_encode($evaluation, JSON_THROW_ON_ERROR)), now()->addMinutes((int) config('assessment.question_cache_minutes')));
        Cache::put($this->publicQuestionsKey($session), $public, now()->addMinutes((int) config('assessment.question_cache_minutes')));

        return $public;
    }

    public function evaluationContext(PracticeSession $session): array
    {
        $encrypted = Cache::get($this->evaluationKey($session));
        if (! is_string($encrypted)) {
            $this->questions($session);
            $encrypted = Cache::get($this->evaluationKey($session));
        }
        if (! is_string($encrypted)) {
            throw new RuntimeException('Question evaluation context is unavailable.');
        }

        return (array) json_decode(Crypt::decryptString($encrypted), true, 512, JSON_THROW_ON_ERROR);
    }

    private function request(string $method, string $endpoint, array $payload, PracticeSession $session): Response
    {
        $settings = AssessmentProviderSetting::query()->where('provider', 'aloc')->first();
        $enabled = $settings?->enabled ?? (bool) config('assessment.aloc.enabled', false);
        if (! $enabled) {
            throw new RuntimeException('The assessment provider is disabled by the platform operator.');
        }
        $openUntil = Cache::get('assessment:aloc:circuit-open-until');
        if (is_numeric($openUntil) && (int) $openUntil > now()->timestamp) {
            throw new RuntimeException('The assessment provider circuit breaker is open.');
        }

        $apiKey = (string) ($settings?->api_key ?: config('assessment.aloc.api_key'));
        if ($apiKey === '') {
            throw new RuntimeException('ALOC_API_KEY is not configured.');
        }

        $attempts = max(1, (int) config('assessment.aloc.max_attempts', 3));
        $started = hrtime(true);
        $response = null;
        $caught = null;

        for ($attempt = 1; $attempt <= $attempts; $attempt++) {
            try {
                $baseUrl = (string) ($settings?->base_url ?: config('assessment.aloc.base_url'));
                $request = Http::baseUrl(rtrim($baseUrl, '/'))
                    ->withHeaders(['X-API-Key' => $apiKey])
                    ->acceptJson()
                    ->asJson()
                    ->connectTimeout((int) config('assessment.aloc.connect_timeout_seconds', 3))
                    ->timeout((int) config('assessment.aloc.timeout_seconds', 10));
                $response = $method === 'GET'
                    ? $request->get($endpoint, $payload)
                    : $request->send($method, $endpoint, ['json' => $payload]);
                if (in_array($response->status(), [401, 403], true)
                    || ! in_array($response->status(), [429, 500, 502, 503, 504], true)
                    || $attempt === $attempts) {
                    break;
                }
                $retryAfter = min(3, max(1, (int) $response->header('Retry-After', $attempt)));
                usleep($retryAfter * 1_000_000);
            } catch (ConnectionException $exception) {
                $caught = $exception;
                if ($attempt === $attempts) {
                    break;
                }
                usleep(min(3, $attempt) * 250_000);
            }
        }

        $latencyMs = (int) ((hrtime(true) - $started) / 1_000_000);
        $this->recordCall($method, $endpoint, $session, $response, $latencyMs, $caught);

        if ($caught || ($response && $response->serverError())) {
            $this->registerCircuitFailure();
        } elseif ($response && $response->successful()) {
            Cache::forget('assessment:aloc:circuit-failures');
            Cache::forget('assessment:aloc:circuit-open-until');
        }

        if ($caught && ! $response) {
            throw new RuntimeException('The assessment provider is temporarily unreachable.', previous: $caught);
        }
        if (! $response || ! $response->successful()) {
            throw new RuntimeException('The assessment provider rejected the request ('.($response?->status() ?? 0).').');
        }

        return $response;
    }

    private function recordCall(string $method, string $endpoint, PracticeSession $session, ?Response $response, int $latencyMs, ?Throwable $error): void
    {
        ProviderApiCall::query()->create([
            'tenant_id' => $session->learner?->tenant_id,
            'learner_identity_id' => $session->learner_identity_id,
            'practice_session_id' => $session->id,
            'method' => $method,
            'endpoint' => $endpoint,
            'status_code' => $response?->status(),
            'latency_ms' => $latencyMs,
            'credits_used' => $response ? $this->creditsUsed($response) : 0,
            'credits_remaining' => $response && is_numeric($response->header('X-Credits-Remaining')) ? (int) $response->header('X-Credits-Remaining') : null,
            'provider_request_id' => $response?->header('X-Request-ID') ?? $response?->json('meta.requestId'),
            'error_code' => $error ? class_basename($error) : ($response && ! $response->successful() ? 'http_'.$response->status() : null),
            'occurred_at' => now(),
        ]);
    }

    private function creditsUsed(Response $response): int
    {
        return (int) ($response->header('X-Credits-Used') ?? $response->json('meta.creditsUsed', 0));
    }

    private function evaluationKey(PracticeSession $session): string
    {
        return 'assessment:evaluation:'.$session->public_id;
    }

    private function publicQuestionsKey(PracticeSession $session): string
    {
        return 'assessment:questions:'.$session->public_id;
    }

    private function registerCircuitFailure(): void
    {
        $key = 'assessment:aloc:circuit-failures';
        if (! Cache::has($key)) {
            Cache::put($key, 0, now()->addMinutes(max(1, (int) config('assessment.aloc.circuit_open_minutes', 2))));
        }
        $failures = (int) Cache::increment($key);
        if ($failures >= max(1, (int) config('assessment.aloc.circuit_failure_threshold', 5))) {
            Cache::put(
                'assessment:aloc:circuit-open-until',
                now()->addMinutes(max(1, (int) config('assessment.aloc.circuit_open_minutes', 2)))->timestamp,
                now()->addMinutes(max(1, (int) config('assessment.aloc.circuit_open_minutes', 2)))
            );
        }
    }
}
