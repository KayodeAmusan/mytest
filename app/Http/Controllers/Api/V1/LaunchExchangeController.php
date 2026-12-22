<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\LaunchExchangeRequest;
use App\Models\ExternalIdentity;
use App\Models\GuardianLink;
use App\Models\HubAccessToken;
use App\Services\SignedLaunchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class LaunchExchangeController extends Controller
{
    public function __invoke(LaunchExchangeRequest $request, SignedLaunchService $launches): JsonResponse
    {
        $claims = $launches->verify($request->validated('token'));
        $role = strtolower((string) $claims['role']);
        abort_unless(in_array($role, ['student', 'parent', 'teacher', 'admin', 'school_admin'], true), 403);

        $context = is_array($claims['context'] ?? null) ? $claims['context'] : [];
        $assignments = is_array($context['assignments'] ?? null) ? $context['assignments'] : [];
        $assignedClasses = collect($assignments)
            ->filter(fn ($assignment) => is_array($assignment) && isset($assignment['class_ref']))
            ->pluck('class_ref')->map(fn ($value) => (string) $value)->unique()->values()->all();
        if ($assignedClasses === []) {
            $assignedClasses = is_array($claims['assigned_classes'] ?? null) ? array_values(array_unique(array_map('strval', $claims['assigned_classes']))) : [];
        }
        $approvalAssignments = collect(is_array($context['approval_assignments'] ?? null) ? $context['approval_assignments'] : [])
            ->filter(fn ($assignment) => is_array($assignment) && isset($assignment['class_ref']))
            ->map(fn ($assignment) => [
                'class_ref' => (string) $assignment['class_ref'],
                'section_ref' => isset($assignment['section_ref']) ? (string) $assignment['section_ref'] : null,
            ])->unique()->values()->all();

        $attributes = array_filter([
            'class' => $context['class_ref'] ?? $claims['class'] ?? null,
            'section' => $context['section_ref'] ?? $claims['section'] ?? null,
            'assigned_classes' => $assignedClasses ?: null,
            'approval_assignments' => $approvalAssignments ?: null,
            'teacher_approval_enabled' => (bool) data_get($context, 'approval_policy.teacher_approval_enabled', data_get($claims, 'approval_policy.teacher_approval_enabled', false)),
        ], fn ($value) => $value !== null);

        $identity = ExternalIdentity::query()->firstOrNew(['tenant_id' => $claims['_tenant_id'], 'opaque_id' => (string) $claims['sub']]);
        $identity->public_id ??= (string) Str::uuid();
        $identity->fill(['role' => $role, 'status' => 'active', 'attributes' => $attributes, 'last_seen_at' => now()])->save();

        $childRefs = $context['child_refs'] ?? $claims['children'] ?? [];
        if ($role === 'parent' && is_array($childRefs)) {
            foreach (array_values(array_unique(array_map('strval', $childRefs))) as $childRef) {
                $child = ExternalIdentity::query()->firstOrNew(['tenant_id' => $identity->tenant_id, 'opaque_id' => $childRef]);
                $child->public_id ??= (string) Str::uuid();
                if (! $child->exists) {
                    $child->fill(['role' => 'student', 'status' => 'placeholder', 'attributes' => []])->save();
                }
                GuardianLink::query()->firstOrCreate([
                    'tenant_id' => $identity->tenant_id,
                    'guardian_identity_id' => $identity->id,
                    'learner_identity_id' => $child->id,
                ]);
            }
        }

        $plainToken = Str::random(80);
        HubAccessToken::query()->create([
            'external_identity_id' => $identity->id,
            'token_hash' => hash('sha256', $plainToken),
            'expires_at' => now()->addMinutes((int) config('assessment.access_token_ttl_minutes')),
        ]);

        return response()->json(['data' => [
            'access_token' => $plainToken,
            'token_type' => 'Bearer',
            'expires_in' => (int) config('assessment.access_token_ttl_minutes') * 60,
            'identity' => ['id' => $identity->public_id, 'role' => $identity->role],
        ]]);
    }
}
