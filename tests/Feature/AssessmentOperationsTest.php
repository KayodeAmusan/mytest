<?php

namespace Tests\Feature;

use App\Models\Entitlement;
use App\Models\PriceVersion;
use App\Models\Tenant;
use App\Models\TenantClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AssessmentOperationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_school_provisioning_creates_an_enabled_tenant_and_encrypted_client_secret(): void
    {
        $this->artisan('assessment:provision-school', [
            'code' => 'best-abuja',
            'name' => 'Best Solution Abuja',
            '--seat-cap' => 250,
            '--enable' => true,
        ])->assertSuccessful();

        $tenant = Tenant::query()->where('code', 'best-abuja')->firstOrFail();
        $client = TenantClient::query()->where('tenant_id', $tenant->id)->firstOrFail();

        $this->assertTrue($tenant->past_questions_enabled);
        $this->assertSame(250, $tenant->monthly_seat_cap);
        $this->assertGreaterThanOrEqual(64, strlen($client->signing_secret));
        $this->assertNotSame($client->signing_secret, $client->getRawOriginal('signing_secret'));
    }

    public function test_expiry_command_only_expires_elapsed_active_entitlements(): void
    {
        $this->seed();
        $tenant = Tenant::query()->create([
            'uuid' => (string) Str::uuid(), 'code' => 'school-a', 'name' => 'School A',
            'status' => 'active', 'past_questions_enabled' => true,
        ]);
        $identity = $tenant->identities()->create([
            'public_id' => (string) Str::uuid(), 'opaque_id' => 'student-a', 'role' => 'student', 'status' => 'active',
        ]);
        $price = PriceVersion::query()->where('audience', 'school')->firstOrFail();

        $expired = Entitlement::query()->create([
            'public_id' => (string) Str::uuid(), 'tenant_id' => $tenant->id,
            'learner_identity_id' => $identity->id, 'price_version_id' => $price->id,
            'status' => 'active', 'starts_at' => now()->subMonth(), 'ends_at' => now()->subMinute(),
            'provider_credit_limit' => 100, 'provider_credits_used' => 0,
        ]);
        $current = Entitlement::query()->create([
            'public_id' => (string) Str::uuid(), 'tenant_id' => $tenant->id,
            'learner_identity_id' => $identity->id, 'price_version_id' => $price->id,
            'status' => 'active', 'starts_at' => now(), 'ends_at' => now()->addMonth(),
            'provider_credit_limit' => 100, 'provider_credits_used' => 0,
        ]);

        $this->artisan('assessment:expire-entitlements')->assertSuccessful();

        $this->assertSame('expired', $expired->refresh()->status);
        $this->assertSame('active', $current->refresh()->status);
    }
}
