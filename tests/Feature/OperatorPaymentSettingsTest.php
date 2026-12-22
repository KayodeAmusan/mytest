<?php

namespace Tests\Feature;

use App\Http\Middleware\AuthenticateHubWebSession;
use App\Models\AssessmentProviderSetting;
use App\Models\ExternalIdentity;
use App\Models\HubAccessToken;
use App\Models\PaymentProviderSetting;
use App\Models\Tenant;
use App\Models\TenantClient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class OperatorPaymentSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_operator_can_store_flutterwave_keys_encrypted_without_rendering_them(): void
    {
        $user = User::query()->create(['name' => 'Operator', 'email' => 'operator@example.test', 'password' => 'StrongPassword1!']);
        $identity = ExternalIdentity::query()->create([
            'user_id' => $user->id, 'public_id' => (string) Str::uuid(), 'opaque_id' => 'operator:1',
            'role' => 'auracle_admin', 'status' => 'active', 'attributes' => ['first_party' => true],
        ]);
        $plain = Str::random(80);
        HubAccessToken::query()->create([
            'external_identity_id' => $identity->id, 'token_hash' => hash('sha256', $plain), 'expires_at' => now()->addHour(),
        ]);

        $this->withCookie(AuthenticateHubWebSession::COOKIE, $plain)->put('/operator/payments', [
            'mode' => 'test', 'public_key' => 'FLWPUBK_TEST_EXAMPLE',
            'secret_key' => 'FLWSECK_TEST_EXAMPLE', 'webhook_secret' => 'a-long-random-webhook-secret',
        ])->assertRedirect();

        $settings = PaymentProviderSetting::query()->firstOrFail();
        $this->assertSame('FLWSECK_TEST_EXAMPLE', $settings->secret_key);
        $this->assertNotSame('FLWSECK_TEST_EXAMPLE', $settings->getRawOriginal('secret_key'));
        $this->withCookie(AuthenticateHubWebSession::COOKIE, $plain)->get('/operator/payments')
            ->assertOk()->assertDontSee('FLWSECK_TEST_EXAMPLE')->assertDontSee('a-long-random-webhook-secret');
    }

    public function test_operator_can_configure_aloc_and_flutterwave_from_one_integration_screen(): void
    {
        $user = User::query()->create(['name' => 'Operator', 'email' => 'integrations@example.test', 'password' => 'StrongPassword1!']);
        $identity = ExternalIdentity::query()->create([
            'user_id' => $user->id, 'public_id' => (string) Str::uuid(), 'opaque_id' => 'operator:integrations',
            'role' => 'auracle_admin', 'status' => 'active', 'attributes' => ['first_party' => true],
        ]);
        $plain = Str::random(80);
        HubAccessToken::query()->create([
            'external_identity_id' => $identity->id, 'token_hash' => hash('sha256', $plain), 'expires_at' => now()->addHour(),
        ]);

        $this->withCookie(AuthenticateHubWebSession::COOKIE, $plain)->put('/operator/integrations/aloc', [
            'base_url' => 'https://api.aloc.example/v1', 'api_key' => 'aloc-example-secret-key', 'enabled' => '1',
        ])->assertRedirect();
        $settings = AssessmentProviderSetting::query()->firstOrFail();
        $this->assertTrue($settings->enabled);
        $this->assertSame('aloc-example-secret-key', $settings->api_key);
        $this->assertNotSame('aloc-example-secret-key', $settings->getRawOriginal('api_key'));

        $this->withCookie(AuthenticateHubWebSession::COOKIE, $plain)->get('/operator/integrations')
            ->assertOk()->assertSee('ALOC')->assertSee('Flutterwave')->assertDontSee('aloc-example-secret-key');
    }

    public function test_tenant_signed_launch_cannot_create_an_auracle_operator(): void
    {
        $tenant = Tenant::query()->create([
            'uuid' => (string) Str::uuid(), 'code' => 'school-a', 'name' => 'School A',
            'status' => 'active', 'past_questions_enabled' => true,
        ]);
        $client = TenantClient::query()->create([
            'tenant_id' => $tenant->id, 'key_id' => 'school-a-key', 'signing_secret' => 'a-very-long-school-signing-secret',
        ]);
        $header = $this->base64Url(json_encode(['alg' => 'HS256', 'kid' => $client->key_id], JSON_THROW_ON_ERROR));
        $payload = $this->base64Url(json_encode([
            'iss' => 'school-a', 'aud' => 'auracle-tutorial-hub', 'tenant' => 'school-a', 'sub' => 'malicious',
            'role' => 'auracle_admin', 'iat' => now()->timestamp, 'exp' => now()->addMinute()->timestamp, 'nonce' => (string) Str::uuid(),
        ], JSON_THROW_ON_ERROR));
        $signature = $this->base64Url(hash_hmac('sha256', $header.'.'.$payload, 'a-very-long-school-signing-secret', true));

        $this->postJson('/api/v1/launch/exchange', ['token' => $header.'.'.$payload.'.'.$signature])->assertForbidden();
        $this->assertDatabaseMissing('external_identities', ['role' => 'auracle_admin']);
    }

    public function test_independent_learner_can_register_and_open_flutterwave_checkout_from_the_web(): void
    {
        config(['assessment.public_registration_enabled' => true]);
        $this->seed();
        PaymentProviderSetting::query()->create([
            'provider' => 'flutterwave', 'mode' => 'test', 'secret_key' => 'flutterwave-secret-test',
            'webhook_secret' => 'a-long-random-webhook-secret',
        ]);
        Http::fake(['https://api.flutterwave.com/v3/payments' => Http::response([
            'status' => 'success', 'data' => ['link' => 'https://checkout.flutterwave.test/session-1'],
        ])]);

        $registration = $this->post('/register', [
            'first_name' => 'Adult', 'last_name' => 'Learner', 'email' => 'adult-web@example.test',
            'date_of_birth' => now()->subYears(20)->toDateString(), 'password' => 'StrongPassword1!',
            'password_confirmation' => 'StrongPassword1!', 'privacy_notice_acknowledged' => '1',
        ])->assertRedirect('/student/dashboard');
        $cookie = $registration->getCookie(AuthenticateHubWebSession::COOKIE);
        $this->assertNotNull($cookie);

        $this->withCookie(AuthenticateHubWebSession::COOKIE, $cookie->getValue())
            ->post('/student/subscribe')->assertRedirect('https://checkout.flutterwave.test/session-1');
    }

    private function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
