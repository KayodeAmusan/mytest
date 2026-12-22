<?php

namespace App\Contracts;

use App\Models\PracticeSession;

interface AssessmentProvider
{
    /** @return array{session_id:string,total_questions:int,expires_at:string,credits_used:int} */
    public function createSession(PracticeSession $session): array;

    /** @return array<int, array<string, mixed>> Questions with answer keys removed. */
    public function questions(PracticeSession $session): array;

    /** @return array<string, array{answer:string|null,topic:string|null,subtopic:string|null,difficulty:int|null}> */
    public function evaluationContext(PracticeSession $session): array;
}
