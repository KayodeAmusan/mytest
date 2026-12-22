<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StartPracticeRequest;
use App\Models\ExternalIdentity;
use App\Models\PracticeSession;
use App\Services\PracticeSessionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PracticeController extends Controller
{
    public function store(StartPracticeRequest $request, PracticeSessionService $service): RedirectResponse
    {
        $identity = $this->identity($request);
        $session = $service->start($identity, $request->validated(), (string) Str::uuid());

        return redirect()->route('student.practice.show', $session);
    }

    public function show(Request $request, PracticeSession $practiceSession, PracticeSessionService $service)
    {
        $identity = $this->identity($request);
        $questions = $service->questions($practiceSession, $identity);
        $remaining = (int) max(0, now()->diffInSeconds($practiceSession->expires_at, false));

        return view('student.practice', $this->base($identity) + [
            'mode' => 'take',
            'session' => [
                'id' => $practiceSession->public_id, 'exam_body' => $practiceSession->exam_type,
                'subject' => ucfirst($practiceSession->subject), 'question_count' => count($questions),
                'seconds_remaining' => $remaining, 'sections' => $practiceSession->provider_sections ?? [],
            ],
            'questions' => $questions,
            'submitUrl' => route('student.practice.submit', $practiceSession),
        ]);
    }

    public function submit(Request $request, PracticeSession $practiceSession, PracticeSessionService $service): RedirectResponse
    {
        $validated = $request->validate([
            'answers' => ['required', 'array', 'min:1', 'max:180'],
            'answers.*' => ['required', 'string', 'max:32'],
            'durations' => ['nullable', 'array', 'max:180'],
            'durations.*' => ['nullable', 'integer', 'min:0', 'max:7200'],
        ]);
        $responses = collect($validated['answers'])->map(fn ($answer, $questionId) => [
            'question_id' => (string) $questionId,
            'selected_answer' => (string) $answer,
            'duration_seconds' => (int) data_get($validated, 'durations.'.$questionId, 0),
        ])->values()->all();
        $service->submit($practiceSession, $this->identity($request), $responses);

        return redirect()->route('student.results.show', $practiceSession);
    }

    private function identity(Request $request): ExternalIdentity
    {
        return $request->attributes->get('hubIdentity');
    }

    /** @return array<string,mixed> */
    private function base(ExternalIdentity $identity): array
    {
        return [
            'viewer' => ['name' => 'Secure school user', 'role' => 'Student'],
            'brand' => (array) data_get($identity->attributes, 'brand', []),
            'navigation' => [
                ['label' => 'Dashboard', 'url' => route('student.dashboard'), 'active' => false],
                ['label' => 'Practice', 'url' => route('student.practice.new'), 'active' => true],
                ['label' => 'History', 'url' => route('student.history'), 'active' => false],
                ['label' => 'Request access', 'url' => route('student.access.request'), 'active' => false],
            ],
        ];
    }
}
