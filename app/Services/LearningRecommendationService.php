<?php

namespace App\Services;

use App\Models\AttemptResponse;
use App\Models\ExternalIdentity;
use App\Models\PracticeSession;
use Illuminate\Support\Collection;

class LearningRecommendationService
{
    /** @return array<int,array<string,mixed>> */
    public function priorities(ExternalIdentity $learner, int $limit = 5): array
    {
        $rows = AttemptResponse::query()
            ->join('practice_sessions', 'practice_sessions.id', '=', 'attempt_responses.practice_session_id')
            ->where('practice_sessions.learner_identity_id', $learner->id)
            ->where('practice_sessions.status', 'completed')
            ->whereNotNull('attempt_responses.topic')
            ->get(['attempt_responses.*', 'practice_sessions.subject', 'practice_sessions.exam_type']);

        return $rows->groupBy(fn ($row) => $row->subject.'|'.$row->topic)
            ->map(function (Collection $attempts) {
                $attempted = $attempts->count();
                $correct = $attempts->where('is_correct', true)->count();
                $accuracy = round(($correct / max(1, $attempted)) * 100);
                $first = $attempts->first();
                $slow = $attempts->filter(fn ($row) => $row->duration_seconds && $row->estimated_time_seconds && $row->duration_seconds > $row->estimated_time_seconds * 1.25)->count();
                $alignment = collect($attempts->pluck('curriculum_alignment')->filter()->flatten())->filter()->unique()->values()->take(3)->all();
                $subtopics = $attempts->pluck('subtopic')->filter()->unique()->values()->take(3)->all();
                $evidence = $attempted < 3 ? 'early' : ($attempted < 10 ? 'developing' : 'strong');

                return [
                    'subject' => ucfirst((string) $first->subject), 'name' => ucfirst((string) $first->topic),
                    'accuracy' => $accuracy, 'questions' => $attempted, 'evidence' => $evidence,
                    'subtopics' => $subtopics, 'curriculum' => $alignment,
                    'advice' => $this->advice($accuracy, $attempted, $slow, $subtopics, $alignment),
                    'priority_score' => (100 - $accuracy) + min(20, $attempted) + min(15, $slow * 3),
                ];
            })->sortByDesc('priority_score')->take($limit)->values()->all();
    }

    /** @return array{label:string,direction:string,points:?float} */
    public function trend(ExternalIdentity $learner, ?PracticeSession $current = null): array
    {
        $query = PracticeSession::query()->where('learner_identity_id', $learner->id)
            ->where('status', 'completed')->whereNotNull('score_percent')->oldest('completed_at');
        if ($current) {
            $query->where('subject', $current->subject)->where('exam_type', $current->exam_type)->where('id', '<=', $current->id);
        }
        $scores = $query->pluck('score_percent')->map(fn ($score) => (float) $score)->values();
        if ($scores->count() < 2) {
            return ['label' => 'First measured attempt', 'direction' => 'neutral', 'points' => null];
        }
        $window = min(3, intdiv($scores->count(), 2));
        $change = round($scores->take(-$window)->avg() - $scores->take($window)->avg(), 1);

        return [
            'label' => $change > 1 ? "+{$change} points" : ($change < -1 ? "{$change} points" : 'Holding steady'),
            'direction' => $change > 1 ? 'up' : ($change < -1 ? 'down' : 'steady'), 'points' => $change,
        ];
    }

    private function advice(int $accuracy, int $attempted, int $slow, array $subtopics, array $alignment): string
    {
        if ($attempted < 3) {
            return 'Answer a few more questions in this topic before treating the result as a firm learning gap.';
        }
        $focus = $subtopics[0] ?? $alignment[0] ?? 'the core syllabus objectives';
        if ($accuracy < 50) {
            return "Review {$focus}, work through examples, then try a short diagnostic again.";
        }
        if ($slow > 0) {
            return "Accuracy is developing. Revise {$focus}, then practise timed questions to improve speed.";
        }

        return "Keep consolidating {$focus} with mixed questions so the skill remains reliable.";
    }
}
