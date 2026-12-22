<?php

namespace App\Services;

use App\Models\Entitlement;
use App\Models\ExternalIdentity;
use App\Models\PaymentProviderSetting;
use App\Models\PriceVersion;
use App\Models\PublicPayment;
use App\Models\PublicPaymentIntent;
use App\Models\WebhookEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class PublicSubscriptionService
{
    public function initialize(ExternalIdentity $learner, ?string $idempotencyKey): PublicPaymentIntent
    {
        abort_unless($learner->tenant_id === null && $learner->user, 403);
        abort_unless($learner->status === 'active', 403, 'This learner account is not active.');
        $requestKey = $idempotencyKey ? hash('sha256', $learner->id.'|'.$idempotencyKey) : null;
        if ($requestKey && $existing = PublicPaymentIntent::query()->where('request_key', $requestKey)->first()) {
            return $existing;
        }
        $price = PriceVersion::query()->with('plan')
            ->where('audience', 'public')->where('active', true)
            ->where('effective_from', '<=', now())
            ->where(fn ($query) => $query->whereNull('effective_to')->orWhere('effective_to', '>', now()))
            ->latest('effective_from')->firstOrFail();

        $settings = $this->settings();
        $secret = (string) $settings->secret_key;
        $reference = 'auracle_'.Str::lower(Str::random(24));
        $response = Http::baseUrl(rtrim((string) config('assessment.flutterwave.base_url'), '/'))
            ->withToken($secret)->acceptJson()->asJson()->timeout(10)
            ->post('/v3/payments', [
                'tx_ref' => $reference,
                'amount' => number_format($price->amount_minor / 100, 2, '.', ''),
                'currency' => $price->currency,
                'redirect_url' => config('assessment.flutterwave.redirect_url'),
                'customer' => ['email' => $learner->user->email, 'name' => $learner->user->name],
                'customizations' => ['title' => 'Auracle Past Questions'],
                'meta' => ['learner_public_id' => $learner->public_id, 'price_version_id' => $price->id],
            ]);
        if (! $response->successful() || $response->json('status') !== 'success' || ! is_string($response->json('data.link'))) {
            throw new RuntimeException('Payment initialization failed.');
        }

        return PublicPaymentIntent::query()->create([
            'learner_identity_id' => $learner->id,
            'price_version_id' => $price->id,
            'reference' => $reference,
            'request_key' => $requestKey,
            'currency' => $price->currency,
            'amount_minor' => $price->amount_minor,
            'access_code' => null,
            'authorization_url' => $response->json('data.link'),
        ]);
    }

    public function processWebhook(string $signature, string $rawBody): void
    {
        $settings = $this->settings();
        if ($signature === '' || ! hash_equals((string) $settings->webhook_secret, $signature)) {
            abort(401, 'Invalid webhook signature.');
        }
        $payload = json_decode($rawBody, true, 512, JSON_THROW_ON_ERROR);
        if (($payload['event'] ?? null) !== 'charge.completed') {
            return;
        }
        $transactionId = (string) data_get($payload, 'data.id', '');
        if ($transactionId === '') {
            throw new RuntimeException('Flutterwave webhook has no transaction ID.');
        }
        $verification = Http::baseUrl(rtrim((string) config('assessment.flutterwave.base_url'), '/'))
            ->withToken((string) $settings->secret_key)->acceptJson()->timeout(10)
            ->get('/v3/transactions/'.$transactionId.'/verify');
        if (! $verification->successful() || $verification->json('status') !== 'success') {
            throw new RuntimeException('Flutterwave transaction verification failed.');
        }
        $verified = $verification->json('data');
        $reference = (string) data_get($verified, 'tx_ref', '');
        $eventId = $transactionId;

        DB::transaction(function () use ($verified, $reference, $eventId, $rawBody) {
            $event = WebhookEvent::query()->firstOrCreate(
                ['provider' => 'flutterwave', 'event_id' => $eventId],
                ['event_type' => 'charge.completed', 'payload_hash' => hash('sha256', $rawBody)]
            );
            if ($event->status === 'processed') {
                return;
            }

            $intent = PublicPaymentIntent::query()->with(['priceVersion.plan'])->where('reference', $reference)->lockForUpdate()->firstOrFail();
            $verifiedMinor = (int) round(((float) data_get($verified, 'amount', 0)) * 100);
            if (data_get($verified, 'status') !== 'successful'
                || $verifiedMinor < $intent->amount_minor
                || strtoupper((string) data_get($verified, 'currency')) !== $intent->currency
                || (string) data_get($verified, 'tx_ref') !== $intent->reference) {
                throw new RuntimeException('Webhook amount did not match the initialized payment.');
            }
            $paidAt = now();
            $intent->update(['status' => 'paid', 'paid_at' => $paidAt]);
            PublicPayment::query()->firstOrCreate(
                ['provider' => 'flutterwave', 'provider_transaction_id' => $eventId],
                [
                    'public_payment_intent_id' => $intent->id,
                    'reference' => $reference,
                    'currency' => $intent->currency,
                    'amount_minor' => $intent->amount_minor,
                    'status' => 'paid',
                    'payload_hash' => hash('sha256', $rawBody),
                    'paid_at' => $paidAt,
                ]
            );
            Entitlement::query()->firstOrCreate(
                ['learner_identity_id' => $intent->learner_identity_id, 'price_version_id' => $intent->price_version_id, 'starts_at' => $paidAt],
                [
                    'public_id' => (string) Str::uuid(),
                    'status' => 'active',
                    'ends_at' => now()->addDays(30),
                    'provider_credit_limit' => $intent->priceVersion->plan->monthly_credit_limit,
                    'approval_snapshot' => ['payment_reference' => $reference, 'audience' => 'public', 'exam_bodies' => ['jamb', 'waec', 'neco'], 'price' => ['currency' => $intent->currency, 'amount_minor' => $intent->amount_minor]],
                ]
            );
            $event->update(['status' => 'processed', 'processed_at' => now()]);
        });
    }

    private function settings(): PaymentProviderSetting
    {
        $settings = PaymentProviderSetting::query()->where('provider', 'flutterwave')->first();
        if (! $settings?->isConfigured()) {
            throw new RuntimeException('Flutterwave is not configured by an Auracle operator.');
        }

        return $settings;
    }
}
