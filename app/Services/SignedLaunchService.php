<?php

namespace App\Services;

use App\Models\TenantClient;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class SignedLaunchService
{
    /** @return array<string, mixed> */
    public function verify(string $token): array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            throw ValidationException::withMessages(['token' => 'Malformed launch token.']);
        }

        [$encodedHeader, $encodedPayload, $providedSignature] = $parts;
        $header = $this->decodeJson($encodedHeader);
        $payload = $this->decodeJson($encodedPayload);

        if (($header['alg'] ?? null) !== 'HS256' || ! is_string($header['kid'] ?? null)) {
            throw ValidationException::withMessages(['token' => 'Unsupported launch token.']);
        }

        $client = TenantClient::query()
            ->with('tenant')
            ->where('key_id', $header['kid'])
            ->whereNull('revoked_at')
            ->first();

        if (! $client || ! $client->tenant || ! $client->tenant->past_questions_enabled || $client->tenant->status !== 'active') {
            throw ValidationException::withMessages(['token' => 'Launch client is disabled.']);
        }

        $expected = $this->encode(hash_hmac('sha256', $encodedHeader.'.'.$encodedPayload, $client->signing_secret, true));
        if (! hash_equals($expected, $providedSignature)) {
            throw ValidationException::withMessages(['token' => 'Invalid launch signature.']);
        }

        $now = now()->timestamp;
        $ttl = (int) config('assessment.launch_ttl_seconds', 60);
        foreach (['iss', 'aud', 'sub', 'role', 'nonce', 'iat', 'exp'] as $required) {
            if (! array_key_exists($required, $payload)) {
                throw ValidationException::withMessages(['token' => "Missing {$required} claim."]);
            }
        }

        if (($payload['tenant'] ?? null) !== $client->tenant->code
            || $payload['iss'] !== $client->tenant->code
            || $payload['aud'] !== config('assessment.launch_audience')
            || (int) $payload['iat'] > $now + 15
            || (int) $payload['iat'] < $now - $ttl
            || (int) $payload['exp'] < $now
            || (int) $payload['exp'] > (int) $payload['iat'] + $ttl) {
            throw ValidationException::withMessages(['token' => 'Launch token is expired or outside its allowed lifetime.']);
        }

        $nonceKey = 'assessment:launch-nonce:'.hash('sha256', $client->id.'|'.$payload['nonce']);
        if (! Cache::add($nonceKey, true, now()->addSeconds($ttl + 30))) {
            throw ValidationException::withMessages(['token' => 'Launch token has already been used.']);
        }

        $client->forceFill(['last_used_at' => now()])->save();
        $payload['_tenant_id'] = $client->tenant_id;

        return $payload;
    }

    /** @return array<string, mixed> */
    private function decodeJson(string $value): array
    {
        $decoded = base64_decode(strtr($value, '-_', '+/'), true);
        $json = $decoded === false ? null : json_decode($decoded, true);
        if (! is_array($json)) {
            throw ValidationException::withMessages(['token' => 'Malformed launch token payload.']);
        }

        return $json;
    }

    private function encode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
