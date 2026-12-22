<?php

namespace Tests\Feature;

use App\Models\ExternalIdentity;
use App\Models\HubAccessToken;
use App\Models\Tenant;
use App\Models\TenantClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

abstract class AssessmentHubTestCase extends TestCase
{
    use RefreshDatabase;

    protected function tenant(string $code = 'school-a', ?int $cap = 100): Tenant
    {
        return Tenant::query()->create([
            'uuid' => (string) Str::uuid(), 'code' => $code, 'name' => $code,
            'status' => 'active', 'past_questions_enabled' => true, 'monthly_seat_cap' => $cap,
        ]);
    }

    protected function client(Tenant $tenant, string $secret = 'a-very-long-school-signing-secret'): TenantClient
    {
        return TenantClient::query()->create(['tenant_id' => $tenant->id, 'key_id' => 'kid-'.$tenant->code, 'signing_secret' => $secret]);
    }

    protected function launchToken(TenantClient $client, array $claims, string $secret = 'a-very-long-school-signing-secret'): string
    {
        $header = $this->base64Url(json_encode(['alg' => 'HS256', 'kid' => $client->key_id], JSON_THROW_ON_ERROR));
        $payload = $this->base64Url(json_encode(array_merge([
            'iss' => $client->tenant->code, 'aud' => 'auracle-tutorial-hub',
            'tenant' => $client->tenant->code, 'iat' => now()->timestamp, 'exp' => now()->addSeconds(60)->timestamp,
            'nonce' => (string) Str::uuid(),
        ], $claims), JSON_THROW_ON_ERROR));
        $signature = $this->base64Url(hash_hmac('sha256', $header.'.'.$payload, $secret, true));

        return $header.'.'.$payload.'.'.$signature;
    }

    protected function identity(Tenant $tenant, string $role, string $opaque, array $attributes = []): ExternalIdentity
    {
        return ExternalIdentity::query()->create([
            'tenant_id' => $tenant->id, 'public_id' => (string) Str::uuid(), 'opaque_id' => $opaque,
            'role' => $role, 'status' => 'active', 'attributes' => $attributes,
        ]);
    }

    protected function bearer(ExternalIdentity $identity): string
    {
        $plain = Str::random(80);
        HubAccessToken::query()->create([
            'external_identity_id' => $identity->id, 'token_hash' => hash('sha256', $plain), 'expires_at' => now()->addHour(),
        ]);

        return $plain;
    }

    private function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
