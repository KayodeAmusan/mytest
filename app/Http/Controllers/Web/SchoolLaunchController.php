<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Middleware\AuthenticateHubWebSession;
use App\Models\ExternalIdentity;
use App\Models\GuardianLink;
use App\Models\HubAccessToken;
use App\Services\SignedLaunchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SchoolLaunchController extends Controller
{
    public function __invoke(Request $request, SignedLaunchService $launches): RedirectResponse
    {
        $validated = $request->validate(['token' => ['required', 'string', 'max:4096']]);
        $claims = $launches->verify($validated['token']);
        $role = strtolower((string) $claims['role']);
        abort_unless(in_array($role, ['student', 'parent', 'teacher', 'admin', 'school_admin'], true), 403);

        $context = is_array($claims['context'] ?? null) ? $claims['context'] : [];
        $assignments = is_array($context['assignments'] ?? null) ? $context['assignments'] : [];
        $assignedClasses = collect($assignments)
            ->filter(fn ($assignment) => is_array($assignment) && isset($assignment['class_ref']))
            ->pluck('class_ref')->map(fn ($value) => (string) $value)->unique()->values()->all();
        if ($assignedClasses === []) {
            $assignedClasses = is_array($claims['assigned_classes'] ?? null)
                ? array_values(array_unique(array_map('strval', $claims['assigned_classes'])))
                : [];
        }
        $approvalAssignments = collect(is_array($context['approval_assignments'] ?? null) ? $context['approval_assignments'] : [])
            ->filter(fn ($assignment) => is_array($assignment) && isset($assignment['class_ref']))
            ->map(fn ($assignment) => [
                'class_ref' => (string) $assignment['class_ref'],
                'section_ref' => isset($assignment['section_ref']) ? (string) $assignment['section_ref'] : null,
            ])->unique()->values()->all();

        $identity = ExternalIdentity::query()->firstOrNew([
            'tenant_id' => $claims['_tenant_id'],
            'opaque_id' => (string) $claims['sub'],
        ]);
        $identity->public_id ??= (string) Str::uuid();
        $identity->fill([
            'role' => $role,
            'status' => 'active',
            'attributes' => array_filter([
                'class' => $context['class_ref'] ?? $claims['class'] ?? null,
                'section' => $context['section_ref'] ?? $claims['section'] ?? null,
                'assigned_classes' => $assignedClasses ?: null,
                'approval_assignments' => $approvalAssignments ?: null,
                'brand' => $this->safeBrand($context['brand'] ?? null),
                'teacher_approval_enabled' => (bool) data_get(
                    $context,
                    'approval_policy.teacher_approval_enabled',
                    data_get($claims, 'approval_policy.teacher_approval_enabled', false)
                ),
            ], fn ($value) => $value !== null),
            'last_seen_at' => now(),
        ])->save();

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
        $minutes = max(5, (int) config('assessment.access_token_ttl_minutes', 60));
        HubAccessToken::query()->create([
            'external_identity_id' => $identity->id,
            'token_hash' => hash('sha256', $plainToken),
            'expires_at' => now()->addMinutes($minutes),
        ]);

        $intent = is_string($claims['intent'] ?? null) ? $claims['intent'] : null;
        $cookie = cookie(AuthenticateHubWebSession::COOKIE, $plainToken, $minutes, '/', null,
            app()->environment('production'), true, false, 'lax');

        return redirect()->route($this->destination($role, $intent))->withCookie($cookie);
    }

    private function destination(string $role, ?string $intent): string
    {
        $allowed = match ($role) {
            'student' => ['dashboard' => 'student.dashboard', 'practice' => 'student.practice.new', 'request' => 'student.access.request'],
            'parent' => ['dashboard' => 'parent.dashboard'],
            'teacher' => ['dashboard' => 'teacher.analytics', 'analytics' => 'teacher.analytics', 'approvals' => 'school.access-requests'],
            'admin', 'school_admin' => ['dashboard' => 'school.access-requests', 'approvals' => 'school.access-requests', 'billing' => 'school.billing'],
            default => [],
        };
        abort_if($allowed === [], 403);

        return $allowed[$intent] ?? $allowed['dashboard'];
    }

    /** @return array<string,string>|null */
    private function safeBrand(mixed $brand): ?array
    {
        if (! is_array($brand)) {
            return null;
        }

        return array_filter([
            'school_name' => isset($brand['school_name']) ? mb_substr(strip_tags((string) $brand['school_name']), 0, 120) : null,
            'primary_color' => preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($brand['primary_color'] ?? '')) ? $brand['primary_color'] : null,
            'secondary_color' => preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($brand['secondary_color'] ?? '')) ? $brand['secondary_color'] : null,
        ]);
    }
}
