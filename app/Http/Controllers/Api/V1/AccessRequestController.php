<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAccessRequest;
use App\Models\AccessRequest;
use App\Models\ExternalIdentity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class AccessRequestController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $actor = $request->attributes->get('hubIdentity');
        $query = AccessRequest::query()->latest('requested_at');
        if ($actor->role === 'student') {
            $query->where('learner_identity_id', $actor->id);
        } elseif (in_array($actor->role, ['admin', 'school_admin'], true)) {
            $query->where('tenant_id', $actor->tenant_id);
        } elseif ($actor->role === 'teacher') {
            $classes = array_map('strval', (array) data_get($actor->attributes, 'assigned_classes', []));
            $learnerIds = ExternalIdentity::query()
                ->where('tenant_id', $actor->tenant_id)
                ->where('role', 'student')
                ->get(['id', 'attributes'])
                ->filter(fn ($identity) => in_array((string) data_get($identity->attributes, 'class'), $classes, true))
                ->pluck('id');
            $query->whereIn('learner_identity_id', $learnerIds);
        } elseif ($actor->role !== 'auracle_admin') {
            throw new AccessDeniedHttpException('This role cannot list access requests.');
        }

        return response()->json(['data' => $query->paginate(25)]);
    }

    public function store(StoreAccessRequest $request): JsonResponse
    {
        $learner = $request->attributes->get('hubIdentity');
        $existing = AccessRequest::query()->where('learner_identity_id', $learner->id)->where('status', 'pending')->first();
        if ($existing) {
            return response()->json(['data' => $existing], 200);
        }

        $access = AccessRequest::query()->create([
            'public_id' => (string) Str::uuid(),
            'tenant_id' => $learner->tenant_id,
            'learner_identity_id' => $learner->id,
            'exam_bodies' => array_values(array_unique($request->validated('exam_bodies'))),
            'subjects' => $request->validated('subjects'),
            'request_note' => $request->validated('request_note'),
            'requested_at' => now(),
        ]);

        return response()->json(['data' => $access], 201);
    }
}
