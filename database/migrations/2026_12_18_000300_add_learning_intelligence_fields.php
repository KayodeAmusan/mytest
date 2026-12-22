<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('practice_sessions', function (Blueprint $table) {
            $table->json('provider_sections')->nullable()->after('topic_summary');
            $table->json('difficulty_breakdown')->nullable()->after('provider_sections');
            $table->json('topics_covered')->nullable()->after('difficulty_breakdown');
        });

        Schema::table('attempt_responses', function (Blueprint $table) {
            $table->unsignedInteger('estimated_time_seconds')->nullable()->after('duration_seconds');
            $table->json('tags')->nullable()->after('estimated_time_seconds');
            $table->json('curriculum_alignment')->nullable()->after('tags');
            $table->decimal('classification_confidence', 5, 4)->nullable()->after('curriculum_alignment');
            $table->unsignedSmallInteger('exam_year')->nullable()->after('classification_confidence');
            $table->json('provenance')->nullable()->after('exam_year');
        });
    }

    public function down(): void
    {
        Schema::table('attempt_responses', function (Blueprint $table) {
            $table->dropColumn(['estimated_time_seconds', 'tags', 'curriculum_alignment', 'classification_confidence', 'exam_year', 'provenance']);
        });
        Schema::table('practice_sessions', function (Blueprint $table) {
            $table->dropColumn(['provider_sections', 'difficulty_breakdown', 'topics_covered']);
        });
    }
};
