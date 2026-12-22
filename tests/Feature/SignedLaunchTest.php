<?php

namespace Tests\Feature;

use App\Models\ExternalIdentity;
use App\Models\GuardianLink;

class SignedLaunchTest extends AssessmentHubTestCase
{
    public function test_launch_rejects_a_token_issued_for_another_audience(): void
    {
        $tenant = $this->tenant();
        $client = $this->client($tenant);
        $token = $this->launchToken($client, [
            'sub' => 'student-12',
            'role' => 'student',
            'aud' => 'another-service',
        ]);

        $this->postJson('/api/v1/launch/exchange', ['token' => $token])->assertUnprocessable();
    }

    public function test_nested_context_creates_parent_links_before_child_login_and_prevents_replay(): void
    {
        $tenant = $this->tenant();
        $client = $this->client($tenant);
        $token = $this->launchToken($client, [
            'sub' => 'parent-44', 'role' => 'parent',
            'context' => ['child_refs' => ['student-12']],
        ]);

        $this->postJson('/api/v1/launch/exchange', ['token' => $token])->assertOk()->assertJsonPath('data.identity.role', 'parent');
        $child = ExternalIdentity::query()->where('opaque_id', 'student-12')->firstOrFail();
        $this->assertSame('placeholder', $child->status);
        $this->assertDatabaseHas('guardian_links', ['learner_identity_id' => $child->id]);
        $this->postJson('/api/v1/launch/exchange', ['token' => $token])->assertUnprocessable();

        $studentToken = $this->launchToken($client, ['sub' => 'student-12', 'role' => 'student', 'context' => ['class_ref' => 'JSS3']]);
        $this->postJson('/api/v1/launch/exchange', ['token' => $studentToken])->assertOk();
        $this->assertSame('active', $child->refresh()->status);
        $this->assertSame('JSS3', data_get($child->refresh()->attributes, 'class'));
        $this->assertSame(1, GuardianLink::query()->count());
    }

    public function test_school_brand_context_is_sanitised_for_the_hub_ui(): void
    {
        $tenant = $this->tenant();
        $client = $this->client($tenant);
        $token = $this->launchToken($client, [
            'sub' => 'student-brand', 'role' => 'student',
            'context' => ['brand' => ['school_name' => '<b>Example School</b>', 'primary_color' => '#10B981', 'secondary_color' => 'javascript:bad']],
        ]);

        $this->get('/school/launch?token='.urlencode($token))->assertRedirect();
        $identity = ExternalIdentity::query()->where('opaque_id', 'student-brand')->firstOrFail();
        $this->assertSame('Example School', data_get($identity->attributes, 'brand.school_name'));
        $this->assertSame('#10B981', data_get($identity->attributes, 'brand.primary_color'));
        $this->assertNull(data_get($identity->attributes, 'brand.secondary_color'));
    }
}
