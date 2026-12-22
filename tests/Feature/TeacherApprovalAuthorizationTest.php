<?php

namespace Tests\Feature;

use App\Models\AccessRequest;
use App\Models\Plan;
use App\Models\PriceVersion;
use Illuminate\Support\Str;

class TeacherApprovalAuthorizationTest extends AssessmentHubTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $plan = Plan::query()->create(['code' => 'school-basic', 'name' => 'School Basic', 'monthly_credit_limit' => 100]);
        PriceVersion::query()->create(['plan_id' => $plan->id, 'audience' => 'school', 'currency' => 'NGN', 'amount_minor' => 50000, 'effective_from' => now()->subMinute()]);
    }

    public function test_teacher_must_be_enabled_and_assigned_to_the_learner_class(): void
    {
        $tenant = $this->tenant();
        $learner = $this->identity($tenant, 'student', 's1', ['class' => 'JSS3', 'section' => 'A']);
        $access = AccessRequest::query()->create([
            'public_id' => (string) Str::uuid(), 'tenant_id' => $tenant->id, 'learner_identity_id' => $learner->id,
            'exam_bodies' => ['jamb'], 'status' => 'pending', 'requested_at' => now(),
        ]);

        $disabled = $this->identity($tenant, 'teacher', 't1', ['approval_assignments' => [['class_ref' => 'JSS3', 'section_ref' => 'A']], 'teacher_approval_enabled' => false]);
        $this->withToken($this->bearer($disabled))->postJson("/api/v1/access-requests/{$access->public_id}/decision", ['action' => 'approve'])->assertForbidden();

        $wrongClass = $this->identity($tenant, 'teacher', 't2', ['approval_assignments' => [['class_ref' => 'JSS2', 'section_ref' => 'A']], 'teacher_approval_enabled' => true]);
        $this->withToken($this->bearer($wrongClass))->postJson("/api/v1/access-requests/{$access->public_id}/decision", ['action' => 'approve'])->assertForbidden();

        $wrongSection = $this->identity($tenant, 'teacher', 't3', ['approval_assignments' => [['class_ref' => 'JSS3', 'section_ref' => 'B']], 'teacher_approval_enabled' => true]);
        $this->withToken($this->bearer($wrongSection))->postJson("/api/v1/access-requests/{$access->public_id}/decision", ['action' => 'approve'])->assertForbidden();

        $allowed = $this->identity($tenant, 'teacher', 't4', ['approval_assignments' => [['class_ref' => 'JSS3', 'section_ref' => 'A']], 'teacher_approval_enabled' => true]);
        $this->withToken($this->bearer($allowed))->postJson("/api/v1/access-requests/{$access->public_id}/decision", ['action' => 'approve'])->assertOk();
        $this->assertDatabaseHas('entitlements', ['learner_identity_id' => $learner->id, 'status' => 'active']);
    }

    public function test_teacher_cannot_approve_another_tenant_request(): void
    {
        $tenantA = $this->tenant('school-a');
        $tenantB = $this->tenant('school-b');
        $learner = $this->identity($tenantB, 'student', 's2', ['class' => 'JSS3']);
        $access = AccessRequest::query()->create([
            'public_id' => (string) Str::uuid(), 'tenant_id' => $tenantB->id, 'learner_identity_id' => $learner->id,
            'exam_bodies' => ['jamb'], 'status' => 'pending', 'requested_at' => now(),
        ]);
        $teacher = $this->identity($tenantA, 'teacher', 't1', ['approval_assignments' => [['class_ref' => 'JSS3', 'section_ref' => null]], 'teacher_approval_enabled' => true]);
        $this->withToken($this->bearer($teacher))->postJson("/api/v1/access-requests/{$access->public_id}/decision", ['action' => 'approve'])->assertForbidden();
    }
}
