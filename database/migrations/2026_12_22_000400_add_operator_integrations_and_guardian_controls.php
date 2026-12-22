<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_provider_settings', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 32)->unique();
            $table->string('base_url', 500);
            $table->text('api_key')->nullable();
            $table->boolean('enabled')->default(false);
            $table->foreignId('updated_by_identity_id')->nullable()->constrained('external_identities')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('public_learner_profiles', function (Blueprint $table) {
            $table->timestamp('guardian_notified_at')->nullable()->after('guardian_email');
            $table->string('guardian_action_status', 32)->nullable()->after('consent_verified_at');
            $table->timestamp('guardian_action_requested_at')->nullable()->after('guardian_action_status');
        });

        Schema::create('notification_deliveries', function (Blueprint $table) {
            $table->id();
            $table->string('event_key', 191)->unique();
            $table->string('recipient', 255);
            $table->string('notification_type', 100);
            $table->string('status', 24)->default('queued');
            $table->timestamp('queued_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_deliveries');
        Schema::table('public_learner_profiles', function (Blueprint $table) {
            $table->dropColumn(['guardian_notified_at', 'guardian_action_status', 'guardian_action_requested_at']);
        });
        Schema::dropIfExists('assessment_provider_settings');
    }
};
