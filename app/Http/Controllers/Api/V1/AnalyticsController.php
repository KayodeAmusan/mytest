<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ExternalIdentity;
use App\Models\GuardianLink;
use App\Models\PracticeSession;
use App\Models\TopicMasterySnapshot;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AnalyticsController extends Controller
{
    public function show(Request $request, ExternalIdentity $learner): JsonResponse
    {
        $actor = $request->attributes->get('hubIdentity');
        $this->authorizeLearner($actor, $learner);

        return response()->json(['data' => [
            'learner_id' => $learner->public_id,
            'topics' => TopicMasterySnapshot::query()->where('learner_identity_id', $learner->id)->orderBy('accuracy_percent')->get(),
            'recent_sessions' => PracticeSession::query()->where('learner_identity_id', $learner->id)->where('status', 'completed')->latest('completed_at')->limit(20)->get(),
        ]]);
    }

    private function authorizeLearner(ExternalIdentity $actor, ExternalIdentity $learner): void
    {
        if ($actor->role === 'auracle_admin' || $actor->id === $learner->id) {
            return;
        }
        if ($actor->tenant_id !== $learner->tenant_id) {
            throw new AuthorizationException('Cross-tenant analytics access is forbidden.');
        }
        if (in_array($actor->role, ['admin', 'school_admin'], true)) {
            return;
        }
        if ($actor->role === 'parent' && GuardianLink::query()->where('guardian_identity_id', $actor->id)->where('learner_identity_id', $learner->id)->exists()) {
            return;
        }
        if ($actor->role === 'teacher') {
            $assigned = array_map('strval', (array) data_get($actor->attributes, 'assigned_classes', []));
            if (in_array((string) data_get($learner->attributes, 'class'), $assigned, true)) {
                return;
            }
        }
        throw new AuthorizationException('You cannot view this learner analytics.');
    }
}
