<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StartPracticeRequest;
use App\Http\Requests\SubmitPracticeRequest;
use App\Models\PracticeSession;
use App\Services\PracticeSessionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PracticeController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $actor = $request->attributes->get('hubIdentity');

        return response()->json(['data' => PracticeSession::query()->where('learner_identity_id', $actor->id)->latest()->paginate(20)]);
    }

    public function store(StartPracticeRequest $request, PracticeSessionService $service): JsonResponse
    {
        $session = $service->start($request->attributes->get('hubIdentity'), $request->validated(), $request->header('Idempotency-Key'));

        return response()->json(['data' => $session], 201);
    }

    public function questions(Request $request, PracticeSession $practiceSession, PracticeSessionService $service): JsonResponse
    {
        return response()->json(['data' => $service->questions($practiceSession, $request->attributes->get('hubIdentity'))]);
    }

    public function submit(SubmitPracticeRequest $request, PracticeSession $practiceSession, PracticeSessionService $service): JsonResponse
    {
        return response()->json(['data' => $service->submit($practiceSession, $request->attributes->get('hubIdentity'), $request->validated('responses'))]);
    }
}
