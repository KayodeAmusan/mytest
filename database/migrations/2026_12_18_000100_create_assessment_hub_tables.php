<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('code', 64)->unique();
            $table->string('name');
            $table->string('status', 24)->default('active')->index();
            $table->boolean('past_questions_enabled')->default(false);
            $table->unsignedInteger('monthly_seat_cap')->nullable();
            $table->json('settings')->nullable();
            $table->timestamps();
        });

        Schema::create('tenant_clients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('key_id', 64)->unique();
            $table->text('signing_secret');
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });

        Schema::create('external_identities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->uuid('public_id')->unique();
            $table->string('opaque_id', 128);
            $table->string('role', 32)->index();
            $table->string('status', 24)->default('active')->index();
            $table->json('attributes')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'opaque_id']);
        });

        Schema::create('public_learner_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->date('birth_date');
            $table->string('guardian_name')->nullable();
            $table->string('guardian_email')->nullable();
            $table->timestamp('consent_recorded_at')->nullable();
            $table->string('consent_version', 32)->nullable();
            $table->timestamp('consent_verified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('guardian_consent_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('public_learner_profile_id')->constrained()->cascadeOnDelete();
            $table->string('token_hash', 64)->unique();
            $table->timestamp('expires_at')->index();
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
        });

        Schema::create('hub_access_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('external_identity_id')->constrained()->cascadeOnDelete();
            $table->string('token_hash', 64)->unique();
            $table->timestamp('expires_at')->index();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });

        Schema::create('guardian_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('guardian_identity_id')->constrained('external_identities')->cascadeOnDelete();
            $table->foreignId('learner_identity_id')->constrained('external_identities')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['guardian_identity_id', 'learner_identity_id']);
        });

        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('code', 64)->unique();
            $table->string('name');
            $table->unsignedInteger('monthly_credit_limit')->default(100);
            $table->boolean('active')->default(true)->index();
            $table->json('features')->nullable();
            $table->timestamps();
        });

        Schema::create('price_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained()->cascadeOnDelete();
            $table->string('audience', 24)->index();
            $table->char('currency', 3)->default('NGN');
            $table->unsignedBigInteger('amount_minor');
            $table->timestamp('effective_from')->index();
            $table->timestamp('effective_to')->nullable()->index();
            $table->boolean('active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('access_requests', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('tenant_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('learner_identity_id')->constrained('external_identities')->cascadeOnDelete();
            $table->json('exam_bodies');
            $table->json('subjects')->nullable();
            $table->string('status', 24)->default('pending')->index();
            $table->text('request_note')->nullable();
            $table->timestamp('requested_at');
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
        });

        Schema::create('approval_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('access_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_identity_id')->constrained('external_identities')->cascadeOnDelete();
            $table->foreignId('price_version_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 24);
            $table->text('reason')->nullable();
            $table->json('snapshot')->nullable();
            $table->timestamps();
        });

        Schema::create('entitlements', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('tenant_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('learner_identity_id')->constrained('external_identities')->cascadeOnDelete();
            $table->foreignId('access_request_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('price_version_id')->constrained()->restrictOnDelete();
            $table->string('status', 24)->default('active')->index();
            $table->timestamp('starts_at')->index();
            $table->timestamp('ends_at')->index();
            $table->unsignedInteger('provider_credit_limit')->default(100);
            $table->unsignedInteger('provider_credits_used')->default(0);
            $table->json('approval_snapshot')->nullable();
            $table->timestamps();
            $table->index(['learner_identity_id', 'status', 'ends_at']);
        });

        Schema::create('practice_sessions', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('learner_identity_id')->constrained('external_identities')->cascadeOnDelete();
            $table->foreignId('entitlement_id')->constrained()->cascadeOnDelete();
            $table->string('request_key', 64)->nullable()->unique();
            $table->string('exam_type', 24)->index();
            $table->string('subject', 96)->index();
            $table->string('preset', 64);
            $table->string('provider_session_id')->nullable()->unique();
            $table->string('status', 24)->default('created')->index();
            $table->unsignedSmallInteger('question_count')->default(0);
            $table->unsignedSmallInteger('correct_count')->nullable();
            $table->decimal('score_percent', 5, 2)->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->json('topic_summary')->nullable();
            $table->timestamps();
        });

        Schema::create('attempt_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('practice_session_id')->constrained()->cascadeOnDelete();
            $table->string('provider_question_id', 128);
            $table->string('selected_answer', 32)->nullable();
            $table->boolean('is_correct');
            $table->string('topic', 128)->nullable()->index();
            $table->string('subtopic', 128)->nullable()->index();
            $table->unsignedTinyInteger('difficulty')->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->timestamps();
            $table->unique(['practice_session_id', 'provider_question_id']);
        });

        Schema::create('topic_mastery_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learner_identity_id')->constrained('external_identities')->cascadeOnDelete();
            $table->string('exam_type', 24);
            $table->string('subject', 96);
            $table->string('topic', 128);
            $table->unsignedInteger('attempted')->default(0);
            $table->unsignedInteger('correct')->default(0);
            $table->decimal('accuracy_percent', 5, 2)->default(0);
            $table->timestamp('calculated_at');
            $table->timestamps();
            $table->unique(['learner_identity_id', 'exam_type', 'subject', 'topic'], 'topic_mastery_unique');
        });

        Schema::create('provider_api_calls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('learner_identity_id')->nullable()->constrained('external_identities')->nullOnDelete();
            $table->foreignId('practice_session_id')->nullable()->constrained()->nullOnDelete();
            $table->string('provider', 32)->default('aloc');
            $table->string('method', 12);
            $table->string('endpoint', 160);
            $table->unsignedSmallInteger('status_code')->nullable();
            $table->unsignedInteger('latency_ms')->nullable();
            $table->unsignedInteger('credits_used')->default(0);
            $table->unsignedInteger('credits_remaining')->nullable();
            $table->string('provider_request_id', 128)->nullable();
            $table->string('error_code', 64)->nullable();
            $table->timestamp('occurred_at')->index();
            $table->timestamps();
        });

        Schema::create('public_payment_intents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learner_identity_id')->constrained('external_identities')->cascadeOnDelete();
            $table->foreignId('price_version_id')->constrained()->restrictOnDelete();
            $table->string('reference', 128)->unique();
            $table->string('request_key', 64)->nullable()->unique();
            $table->char('currency', 3)->default('NGN');
            $table->unsignedBigInteger('amount_minor');
            $table->string('status', 24)->default('initialized')->index();
            $table->string('access_code', 160)->nullable();
            $table->text('authorization_url')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('public_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('public_payment_intent_id')->constrained()->restrictOnDelete();
            $table->string('provider', 32)->default('flutterwave');
            $table->string('provider_transaction_id', 128);
            $table->string('reference', 128)->unique();
            $table->char('currency', 3);
            $table->unsignedBigInteger('amount_minor');
            $table->string('status', 24)->default('paid')->index();
            $table->string('payload_hash', 64);
            $table->timestamp('paid_at');
            $table->timestamps();
            $table->unique(['provider', 'provider_transaction_id']);
        });

        Schema::create('billing_cycles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('status', 24)->default('open')->index();
            $table->timestamps();
            $table->unique(['tenant_id', 'starts_on', 'ends_on']);
        });

        Schema::create('tenant_invoices', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->foreignId('billing_cycle_id')->constrained()->restrictOnDelete();
            $table->string('status', 24)->default('draft')->index();
            $table->char('currency', 3)->default('NGN');
            $table->unsignedBigInteger('total_minor')->default(0);
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'billing_cycle_id']);
        });

        Schema::create('invoice_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('entitlement_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('learner_identity_id')->nullable()->constrained('external_identities')->nullOnDelete();
            $table->string('description');
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedBigInteger('unit_amount_minor');
            $table->unsignedBigInteger('total_minor');
            $table->json('price_snapshot');
            $table->timestamps();
            $table->unique(['tenant_invoice_id', 'entitlement_id']);
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('actor_identity_id')->nullable()->constrained('external_identities')->nullOnDelete();
            $table->string('action', 96)->index();
            $table->string('entity_type', 96);
            $table->string('entity_id', 128)->nullable();
            $table->json('before')->nullable();
            $table->json('after')->nullable();
            $table->string('request_id', 128)->nullable()->index();
            $table->string('ip_hash', 64)->nullable();
            $table->timestamps();
        });

        Schema::create('webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 32);
            $table->string('event_id', 128);
            $table->string('event_type', 96)->nullable();
            $table->string('payload_hash', 64);
            $table->string('status', 24)->default('pending')->index();
            $table->timestamp('processed_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();
            $table->unique(['provider', 'event_id']);
        });
    }

    public function down(): void
    {
        foreach (['webhook_events', 'audit_logs', 'invoice_lines', 'tenant_invoices', 'billing_cycles',
            'public_payments', 'public_payment_intents', 'provider_api_calls', 'topic_mastery_snapshots', 'attempt_responses', 'practice_sessions',
            'entitlements', 'approval_actions', 'access_requests', 'price_versions', 'plans',
            'guardian_links', 'hub_access_tokens', 'guardian_consent_tokens', 'public_learner_profiles', 'external_identities', 'tenant_clients', 'tenants'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
